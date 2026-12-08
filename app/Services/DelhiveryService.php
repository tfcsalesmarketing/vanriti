<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\Shipment;
use App\Models\ShipmentTrackingEvent;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DelhiveryService
{
    protected string $productionBaseUrl = 'https://track.delhivery.com';

    protected string $stagingBaseUrl = 'https://staging-express.delhivery.com';

    public function baseUrl(?string $environment = null): string
    {
        $env = strtolower(trim((string) ($environment ?: setting('delhivery_environment', 'production'))));

        return $env === 'staging' ? $this->stagingBaseUrl : $this->productionBaseUrl;
    }

    protected function resolveToken(?string $apiToken = null): string
    {
        if ($apiToken !== null && trim($apiToken) !== '') {
            return trim($apiToken);
        }

        return trim((string) secret_setting('delhivery_api_token', ''));
    }

    protected function headers(?string $apiToken = null): array
    {
        return [
            'Authorization' => 'Token '.$this->resolveToken($apiToken),
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }

    public function isEnabled(): bool
    {
        return (bool) setting('delhivery_enabled', false)
            && $this->resolveToken() !== '';
    }

    /**
     * Allowed shipment status transitions. A shipment only ever moves forward:
     * a late or duplicated carrier callback (e.g. an `rto` that arrives after
     * the parcel was already delivered) must never walk a delivered shipment
     * back to returning/cancelled. `delivered` and `cancelled` are terminal.
     *
     * @var array<string, list<string>>
     */
    protected const SHIPMENT_TRANSITIONS = [
        'pending' => ['pending', 'packed', 'shipped', 'out_for_delivery', 'delivered', 'returning', 'returned', 'failed', 'cancelled'],
        'packed' => ['packed', 'shipped', 'out_for_delivery', 'delivered', 'returning', 'returned', 'failed', 'cancelled'],
        'shipped' => ['shipped', 'out_for_delivery', 'delivered', 'returning', 'returned', 'failed', 'cancelled'],
        'out_for_delivery' => ['out_for_delivery', 'delivered', 'returning', 'returned', 'failed', 'cancelled'],
        'delivered' => ['delivered'],
        'returning' => ['returning', 'returned', 'delivered', 'failed', 'cancelled'],
        'returned' => ['returned', 'returning', 'delivered'],
        'failed' => ['failed', 'returning', 'returned', 'cancelled'],
        'cancelled' => ['cancelled'],
    ];

    protected function shipmentStatusFor(string $mappedStatus): string
    {
        $allowed = ['pending', 'packed', 'shipped', 'out_for_delivery', 'delivered', 'returning', 'returned', 'failed'];

        if (in_array($mappedStatus, $allowed, true)) {
            return $mappedStatus;
        }

        return $mappedStatus === 'cancelled' ? 'failed' : 'pending';
    }

    protected function canTransitionShipment(string $from, string $to): bool
    {
        if ($from === $to) {
            return true;
        }

        $allowed = self::SHIPMENT_TRANSITIONS[$from] ?? null;

        return $allowed === null || in_array($to, $allowed, true);
    }

    /**
     * Best human-readable error from a Delhivery API response.
     *
     * @param  array<string, mixed>  $response
     */
    public function errorMessage(array $response): string
    {
        if (! empty($response['packages'][0]['remarks'])) {
            $remarks = $response['packages'][0]['remarks'];

            return is_array($remarks) ? implode('; ', array_map('strval', $remarks)) : trim(strip_tags((string) $remarks));
        }

        if (! empty($response['rmk']) && is_string($response['rmk'])) {
            return trim(strip_tags($response['rmk']));
        }

        if (! empty($response['rmsg']) && is_string($response['rmsg'])) {
            return trim(strip_tags($response['rmsg']));
        }

        if (! empty($response['error']) && is_string($response['error'])) {
            return trim(strip_tags($response['error']));
        }

        foreach (['message', 'detail', 'error_message'] as $key) {
            if (! empty($response[$key]) && is_string($response[$key])) {
                return trim(strip_tags($response[$key]));
            }
        }

        if (! empty($response['http_status'])) {
            return 'Delhivery One error (HTTP '.$response['http_status'].')';
        }

        return 'Unknown Delhivery One error';
    }

    protected function get(string $endpoint, array $query = [], ?string $apiToken = null, ?string $environment = null): array
    {
        try {
            $response = Http::withHeaders($this->headers($apiToken))
                ->timeout(20)
                ->get($this->baseUrl($environment).$endpoint, $query);

            return $this->hydrate($response->json(), $response->status());
        } catch (\Throwable $e) {
            return ['result' => '0', 'success' => false, 'message' => 'Delhivery request failed: '.$e->getMessage()];
        }
    }

    protected function postJson(string $endpoint, array $body, ?string $apiToken = null, ?string $environment = null): array
    {
        try {
            $response = Http::withHeaders($this->headers($apiToken))
                ->timeout(20)
                ->post($this->baseUrl($environment).$endpoint, $body);

            return $this->hydrate($response->json(), $response->status());
        } catch (\Throwable $e) {
            return ['result' => '0', 'success' => false, 'message' => 'Delhivery request failed: '.$e->getMessage()];
        }
    }

    protected function postCmu(array $payload, ?string $apiToken = null, ?string $environment = null): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Token '.$this->resolveToken($apiToken),
                'Accept' => 'application/json',
            ])
                ->asForm()
                ->timeout(25)
                ->post($this->baseUrl($environment).'/api/cmu/create.json', [
                    'format' => 'json',
                    'data' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);

            return $this->hydrate($response->json(), $response->status());
        } catch (\Throwable $e) {
            return ['result' => '0', 'success' => false, 'message' => 'Delhivery manifest request failed: '.$e->getMessage()];
        }
    }

    protected function hydrate(mixed $json, int $status): array
    {
        $body = is_array($json) ? $json : ['result' => '0', 'success' => false, 'message' => 'Empty or invalid response'];

        $isOk = ($body['success'] ?? null) === true
            || ($body['result'] ?? null) === '1'
            || ($status >= 200 && $status < 300 && isset($body['delivery_codes']))
            || ($status >= 200 && $status < 300 && isset($body['ShipmentData']));

        if (! isset($body['result'])) {
            $body['result'] = $isOk ? '1' : '0';
        }

        return array_merge($body, ['http_status' => $status]);
    }

    // ── Health Check / Test Connection ────────────────────────────────────────
    public function ping(?string $apiToken = null, ?string $environment = null): array
    {
        $token = $this->resolveToken($apiToken);

        if ($token === '') {
            return [
                'result' => '0',
                'message' => 'Please enter and save your Delhivery One API Token first.',
            ];
        }

        $testPin = trim((string) setting('delhivery_warehouse_pincode', '')) ?: '110001';
        $res = $this->get('/c/api/pin-codes/json/', ['filter_codes' => $testPin], $token, $environment);

        $status = (int) ($res['http_status'] ?? 0);

        if ($status === 401 || $status === 403) {
            return [
                'result' => '0',
                'message' => 'Authentication failed (HTTP '.$status.'). Please verify your Delhivery One API Token and environment.',
            ];
        }

        if ($status >= 200 && $status < 300 && isset($res['delivery_codes'])) {
            return [
                'result' => '1',
                'message' => 'Connected to Delhivery One ('.($environment ?: setting('delhivery_environment', 'production')).') successfully!',
                'data' => $res['delivery_codes'],
            ];
        }

        return [
            'result' => '0',
            'message' => $this->errorMessage($res),
        ];
    }

    // ── Pincode Serviceability ────────────────────────────────────────────────
    public function checkServiceability(string $deliveryPincode, ?string $pickupPincode = null): array
    {
        $cleanPin = preg_replace('/\D/', '', $deliveryPincode);
        if (strlen($cleanPin) !== 6) {
            return ['result' => '0', 'serviceable' => false, 'message' => 'Invalid pincode format.'];
        }

        $res = $this->get('/c/api/pin-codes/json/', ['filter_codes' => $cleanPin]);

        if (empty($res['delivery_codes']) || ! is_array($res['delivery_codes'])) {
            return [
                'result' => $res['result'] ?? '0',
                'serviceable' => false,
                'cod' => false,
                'prepaid' => false,
                'pickup' => false,
                'is_oda' => false,
                'message' => 'Pincode '.$cleanPin.' is not serviceable by Delhivery.',
            ];
        }

        $postal = $res['delivery_codes'][0]['postal_code'] ?? $res['delivery_codes'][0] ?? [];
        $prepaid = strtoupper((string) ($postal['pre_paid'] ?? 'N')) === 'Y';
        $cod = strtoupper((string) ($postal['cash_on_delivery'] ?? 'N')) === 'Y';
        $pickup = strtoupper((string) ($postal['pickup'] ?? 'N')) === 'Y';
        $oda = strtoupper((string) ($postal['is_oda'] ?? 'N')) === 'Y';

        return [
            'result' => '1',
            'serviceable' => $prepaid || $cod,
            'cod' => $cod,
            'prepaid' => $prepaid,
            'pickup' => $pickup,
            'is_oda' => $oda,
            'postal_code' => $postal,
        ];
    }

    // ── Freight / Rate Calculator ─────────────────────────────────────────────
    public function getRates(array $params): array
    {
        $query = array_filter([
            'md' => $params['md'] ?? 'S',
            'ss' => $params['ss'] ?? 'Delivered',
            'cgm' => $params['cgm'] ?? ($params['weight'] ?? 500),
            'o_pin' => $params['o_pin'] ?? ($params['pickup_pincode'] ?? setting('delhivery_warehouse_pincode', '110001')),
            'd_pin' => $params['d_pin'] ?? ($params['delivery_pincode'] ?? ''),
            'pt' => $params['pt'] ?? 'Pre-paid',
            'cl' => $params['cl'] ?? setting('delhivery_client_name', ''),
        ], fn ($v) => $v !== '' && $v !== null);

        return $this->get('/api/kinko/v1/invoice/charges/.json', $query);
    }

    // ── Client Warehouse Creation ─────────────────────────────────────────────
    public function createWarehouse(array $data): array
    {
        return $this->postJson('/api/backend/clientwarehouse/create/', $data);
    }

    /**
     * Calculate total order weight in grams from actual products in database.
     */
    public function calculateOrderWeight(Order $order): int
    {
        $order->loadMissing(['items.product', 'items.variant']);

        $totalWeight = 0.0;

        foreach ($order->items as $item) {
            $itemQty = max(1, (int) $item->quantity);
            $itemWeight = null;

            if ($item->variant && $item->variant->weight !== null && (float) $item->variant->weight > 0) {
                $itemWeight = (float) $item->variant->weight;
            }

            if ($itemWeight === null && $item->product && $item->product->weight !== null && (float) $item->product->weight > 0) {
                $itemWeight = (float) $item->product->weight;
            }

            if ($itemWeight === null && $item->product && ! empty($item->product->net_quantity)) {
                if (preg_match('/([0-9]+(?:\.[0-9]+)?)/', (string) $item->product->net_quantity, $matches)) {
                    $val = (float) $matches[1];
                    if (strtolower(trim((string) $item->product->unit)) === 'kg') {
                        $val *= 1000;
                    }
                    $itemWeight = $val;
                }
            }

            if ($itemWeight === null || $itemWeight <= 0) {
                $defaultWeight = (float) setting('delhivery_default_weight_grams', 100);
                $itemWeight = $defaultWeight > 0 ? min($defaultWeight, 100.0) : 100.0;
            }

            $totalWeight += ($itemWeight * $itemQty);
        }

        return max(50, (int) round($totalWeight));
    }

    /**
     * Calculate compact package dimensions (L, W, H in cm) so volumetric weight
     * does not needlessly inflate shipping charges.
     *
     * @return array{length: int, width: int, height: int}
     */
    public function calculatePackageDimensions(int $weightGrams): array
    {
        if ($weightGrams <= 300) {
            return ['length' => 10, 'width' => 10, 'height' => 4];
        }
        if ($weightGrams <= 600) {
            return ['length' => 12, 'width' => 10, 'height' => 5];
        }
        if ($weightGrams <= 1000) {
            return ['length' => 15, 'width' => 12, 'height' => 6];
        }

        return [
            'length' => (int) setting('delhivery_default_length', 18),
            'width' => (int) setting('delhivery_default_width', 14),
            'height' => (int) setting('delhivery_default_height', 8),
        ];
    }

    // ── Manifest / Push Forward Order (CMU Create) ────────────────────────────
    public function pushOrder(Order $order): array
    {
        if (! $this->isEnabled()) {
            throw new \RuntimeException('Delhivery One is not enabled or configured.');
        }

        $pickupLocation = trim((string) setting('delhivery_pickup_location', ''));
        if ($pickupLocation === '') {
            throw new \RuntimeException('Delhivery Pickup Warehouse Name is not configured in Settings.');
        }

        $order->loadMissing(['items', 'user']);

        // Idempotency: do not manifest a duplicate shipment if already manifested
        $pushed = $order->shipments()
            ->whereNotNull('delhivery_pushed_at')
            ->whereNotNull('awb_number')
            ->latest('id')
            ->first();

        if ($pushed) {
            Log::info('Delhivery: Push skipped, order already manifested', [
                'order' => $order->order_number,
                'awb' => $pushed->awb_number,
            ]);

            return [
                'result' => '1',
                'success' => true,
                'message' => 'Order was already manifested in Delhivery One.',
                'idempotent' => true,
                'data' => [
                    'waybill' => $pushed->awb_number,
                    'ref' => $pushed->delhivery_ref_id ?? $order->order_number,
                ],
            ];
        }

        $weight = $this->calculateOrderWeight($order);
        $dimensions = $this->calculatePackageDimensions($weight);
        $length = $dimensions['length'];
        $width = $dimensions['width'];
        $height = $dimensions['height'];

        $totalQty = max(1, (int) $order->items->sum('quantity'));
        $productsDesc = $order->items
            ->map(fn ($item) => trim($item->product_name.($item->quantity > 1 ? " x{$item->quantity}" : '')))
            ->filter()
            ->implode(', ');
        $productsDesc = mb_substr($productsDesc ?: 'Wellness Products', 0, 240);

        $address = trim(implode(', ', array_filter([
            $order->shipping_address_line1,
            $order->shipping_address_line2,
            $order->shipping_landmark,
        ])));

        $shippingMode = $order->shipping_method === 'express'
            ? 'Express'
            : (string) setting('delhivery_shipping_mode', 'Surface');

        $isCod = strtolower((string) $order->payment_method) === 'cod';
        $phone = preg_replace('/\D/', '', (string) $order->shipping_mobile);
        if (strlen($phone) > 10 && str_starts_with($phone, '91')) {
            $phone = substr($phone, 2);
        }

        $shipmentItem = [
            'name' => $order->shipping_name,
            'add' => $address,
            'pin' => (string) $order->shipping_pincode,
            'city' => $order->shipping_city,
            'state' => $order->shipping_state,
            'country' => $order->shipping_country ?: 'India',
            'phone' => $phone,
            'order' => $order->order_number,
            'payment_mode' => $isCod ? 'COD' : 'Prepaid',
            'products_desc' => $productsDesc,
            'cod_amount' => $isCod ? (string) $order->grand_total : '0',
            'order_date' => $order->created_at?->format('Y-m-d H:i:s') ?? now()->format('Y-m-d H:i:s'),
            'total_amount' => (string) $order->grand_total,
            'seller_name' => (string) setting('store_name', 'VANRITI'),
            'seller_add' => (string) (setting('delhivery_warehouse_address') ?: setting('store_address', '')),
            'seller_inv' => $order->invoice_number ?? $order->order_number,
            'quantity' => (string) $totalQty,
            'waybill' => '',
            'shipment_width' => (string) $width,
            'shipment_height' => (string) $height,
            'shipment_length' => (string) $length,
            'weight' => (string) $weight,
            'shipping_mode' => $shippingMode,
            'address_type' => 'home',
        ];

        $returnPin = trim((string) setting('delhivery_warehouse_pincode', ''));
        if ($returnPin !== '') {
            $shipmentItem['return_pin'] = $returnPin;
            $shipmentItem['return_add'] = (string) (setting('delhivery_warehouse_address') ?: setting('store_address', ''));
            $shipmentItem['return_city'] = (string) setting('delhivery_warehouse_city', '');
            $shipmentItem['return_state'] = (string) setting('delhivery_warehouse_state', '');
            $shipmentItem['return_country'] = 'India';
            $shipmentItem['return_phone'] = (string) (setting('delhivery_warehouse_phone') ?: preg_replace('/\D/', '', (string) setting('store_phone', '')));
        }

        $payload = [
            'pickup_location' => ['name' => $pickupLocation],
            'shipments' => [$shipmentItem],
        ];

        $response = $this->postCmu($payload);

        $pkg = $response['packages'][0] ?? [];
        $pkgStatus = strtolower((string) ($pkg['status'] ?? ''));
        $waybill = $pkg['waybill'] ?? $pkg['upload_wbn'] ?? null;
        $manifested = (($response['success'] ?? false) === true && $pkgStatus !== 'fail' && ! empty($waybill));

        if ($manifested) {
            $response['result'] = '1';
            $refId = $pkg['ref'] ?? $order->order_number;
            $carrierUrl = self::resolveCarrierTrackingUrl('Delhivery', (string) $waybill);

            $shipment = $order->shipments()->latest('id')->first() ?? $order->shipments()->make();

            $shipment->fill([
                'order_id' => $order->id,
                'courier' => 'Delhivery',
                'courier_service' => $shippingMode,
                'awb_number' => (string) $waybill,
                'tracking_number' => (string) $waybill,
                'tracking_url' => $carrierUrl,
                'shipping_method' => $order->shipping_method ?? 'standard',
                'status' => 'packed',
                'weight' => $weight,
                'dimensions' => "{$length}x{$width}x{$height}",
                'delhivery_ref_id' => (string) $refId,
                'delhivery_pushed_at' => now(),
            ])->save();

            $order->update(['tracking_url' => $order->trackingUrl()]);

            if ($this->syncOrderStatus($order, 'packed')) {
                $this->notifyOrderStatus($order, 'packed');
            }

            Log::info('Delhivery: Order manifested', [
                'order' => $order->order_number,
                'waybill' => $waybill,
                'mode' => $shippingMode,
            ]);
        } else {
            $response['result'] = '0';
            Log::warning('Delhivery: Order manifest failed', [
                'order' => $order->order_number,
                'http_status' => $response['http_status'] ?? null,
                'response' => $response,
            ]);
        }

        return $response;
    }

    // ── Schedule Pickup (/fm/request/new/) ────────────────────────────────────
    public function schedulePickup(Order $order, ?string $pickupDate = null, ?string $pickupTime = null, int $packageCount = 1): array
    {
        if (! $this->isEnabled()) {
            throw new \RuntimeException('Delhivery One is not enabled or configured.');
        }

        $pickupLocation = trim((string) setting('delhivery_pickup_location', ''));
        if ($pickupLocation === '') {
            throw new \RuntimeException('Delhivery Pickup Warehouse Name is not configured in Settings.');
        }

        $shipment = $order->shipments()->latest('id')->first();
        if (! $shipment || empty($shipment->awb_number)) {
            throw new \RuntimeException('No Waybill / AWB assigned yet. Please manifest order in Delhivery first.');
        }

        $nowIst = now('Asia/Kolkata');
        $date = $pickupDate ?: ($nowIst->hour < 14 ? $nowIst->toDateString() : $nowIst->copy()->addDay()->toDateString());
        $time = $pickupTime ?: ($nowIst->hour < 11 ? '11:00:00' : '15:00:00');

        $response = $this->postJson('/fm/request/new/', [
            'pickup_time' => $time,
            'pickup_date' => $date,
            'pickup_location' => $pickupLocation,
            'expected_package_count' => max(1, $packageCount),
        ]);

        $pickupId = $response['pickup_id'] ?? $response['data']['pickup_id'] ?? null;
        $ok = (($response['success'] ?? false) === true) || ! empty($pickupId) || ($response['result'] ?? '0') === '1';

        if ($ok) {
            $response['result'] = '1';
            $shipment->update([
                'delhivery_pickup_id' => $pickupId ? (string) $pickupId : ($shipment->delhivery_pickup_id ?: 'REQ-'.now()->format('YmdHis')),
                'delhivery_pickup_scheduled_at' => now(),
                'status' => 'shipped',
                'shipped_at' => $shipment->shipped_at ?? now(),
            ]);

            if ($this->syncOrderStatus($order, 'shipped')) {
                $this->notifyOrderStatus($order, 'shipped');
            }

            Log::info('Delhivery: Pickup scheduled', [
                'order' => $order->order_number,
                'awb' => $shipment->awb_number,
                'pickup_id' => $pickupId,
                'date' => $date,
                'time' => $time,
            ]);
        } else {
            $response['result'] = '0';
            Log::warning('Delhivery: Pickup scheduling failed', [
                'order' => $order->order_number,
                'response' => $response,
            ]);
        }

        return $response;
    }

    // ── Cancel Shipment (/api/p/edit) ─────────────────────────────────────────
    public function cancelOrder(Order $order): array
    {
        if (! $this->isEnabled()) {
            throw new \RuntimeException('Delhivery One is not enabled or configured.');
        }

        $shipment = $order->shipments()->latest('id')->first();

        if (! $shipment || ! $shipment->isPushedToDelhivery() || empty($shipment->awb_number)) {
            return ['result' => '1', 'message' => 'Shipment was not manifested in Delhivery One.'];
        }

        $response = $this->postJson('/api/p/edit', [
            'waybill' => (string) $shipment->awb_number,
            'cancellation' => 'true',
        ]);

        $statusFlag = $response['status'] ?? null;
        $ok = $statusFlag === true
            || strtolower((string) $statusFlag) === 'true'
            || strtolower((string) $statusFlag) === 'success'
            || (($response['success'] ?? false) === true)
            || ((int) ($response['http_status'] ?? 0) >= 200 && (int) ($response['http_status'] ?? 0) < 300 && empty($response['error']));

        if ($ok) {
            $response['result'] = '1';
            $shipment->update(['status' => 'failed']);

            if ($this->syncOrderStatus($order, 'cancelled')) {
                $this->notifyOrderStatus($order, 'cancelled');
            }

            Log::info('Delhivery: Shipment cancelled', [
                'order' => $order->order_number,
                'awb' => $shipment->awb_number,
            ]);
        } else {
            $response['result'] = '0';
        }

        return $response;
    }

    // ── Get Label PDF (/api/p/packing_slip) ───────────────────────────────────
    public function getLabel(string $awbNumber, string $pdfSize = '4R', ?Order $order = null): array
    {
        try {
            $url = $this->baseUrl().'/api/p/packing_slip';
            $response = Http::withHeaders([
                'Authorization' => 'Token '.$this->resolveToken(),
            ])
                ->timeout(25)
                ->get($url, [
                    'wbns' => $awbNumber,
                    'pdf' => 'true',
                    'pdf_size' => $pdfSize,
                ]);

            $contentType = strtolower((string) $response->header('Content-Type'));
            $body = $response->body();

            // 1. Direct PDF stream
            if ($response->successful() && (str_contains($contentType, 'application/pdf') || str_starts_with($body, '%PDF-'))) {
                return [
                    'result' => '1',
                    'pdf_binary' => $body,
                    'content_type' => 'application/pdf',
                ];
            }

            $json = $response->json();

            if (is_array($json) && ! empty($json['packages'][0])) {
                $pkg = $json['packages'][0];

                // 2. S3 / pre-signed PDF download link
                $pdfLink = $pkg['pdf_download_link'] ?? $json['pdf_download_link'] ?? null;
                if (is_string($pdfLink) && filter_var($pdfLink, FILTER_VALIDATE_URL)) {
                    $pdfRes = Http::timeout(25)->get($pdfLink);
                    if ($pdfRes->successful() && $pdfRes->body() !== '') {
                        return [
                            'result' => '1',
                            'pdf_binary' => $pdfRes->body(),
                            'content_type' => 'application/pdf',
                        ];
                    }
                }

                // 3. Render structured Delhivery packing_slip JSON as crisp 4x6 PDF
                $pdfBinary = $this->renderLabelPdf($pkg, $awbNumber, $order);

                return [
                    'result' => '1',
                    'pdf_binary' => $pdfBinary,
                    'content_type' => 'application/pdf',
                ];
            }

            if (is_array($json)) {
                return array_merge($json, ['result' => '0', 'http_status' => $response->status()]);
            }

            return [
                'result' => '0',
                'http_status' => $response->status(),
                'message' => 'Could not fetch label from Delhivery One (HTTP '.$response->status().').',
            ];
        } catch (\Throwable $e) {
            return [
                'result' => '0',
                'message' => 'Delhivery label download failed: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Render a 4x6 thermal shipping label PDF from Delhivery packing_slip JSON data.
     *
     * @param  array<string, mixed>  $pkg
     */
    protected function renderLabelPdf(array $pkg, string $awbNumber, ?Order $order = null): string
    {
        $html = view('admin.orders.delhivery-label', [
            'pkg' => $pkg,
            'awb' => $awbNumber,
            'order' => $order,
            'barcodeBars' => $this->code128SvgDataUri($awbNumber),
        ])->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        // 4 x 6 inches thermal label (288 x 432 pt)
        $dompdf->setPaper([0, 0, 288, 432], 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Minimal dependency-free Code128B SVG data URI for waybill barcodes.
     */
    protected function code128SvgDataUri(string $text): string
    {
        $patterns = [
            '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
            '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
            '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
            '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
            '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
            '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
            '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
            '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
            '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
            '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
            '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
        ];

        $codes = [104]; // Start Code B
        $checksum = 104;
        $clean = preg_replace('/[^\x20-\x7E]/', '', $text) ?: '0000000000';

        $len = strlen($clean);
        for ($i = 0; $i < $len; $i++) {
            $code = ord($clean[$i]) - 32;
            $codes[] = $code;
            $checksum += $code * ($i + 1);
        }

        $codes[] = $checksum % 103;
        $codes[] = 106; // Stop

        $x = 0;
        $rects = '';
        foreach ($codes as $code) {
            $pattern = $patterns[$code] ?? $patterns[0];
            $pLen = strlen($pattern);
            for ($j = 0; $j < $pLen; $j++) {
                $w = (int) $pattern[$j] * 2;
                if ($j % 2 === 0) {
                    $rects .= '<rect x="'.$x.'" y="0" width="'.$w.'" height="48" fill="#000"/>';
                }
                $x += $w;
            }
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$x.' 48" width="100%" height="44" preserveAspectRatio="none">'.$rects.'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    // ── Track Shipment (/api/v1/packages/json/) ───────────────────────────────
    public function trackOrder(string $awbNumber, ?string $refId = null): array
    {
        $query = $awbNumber !== '' ? ['waybill' => $awbNumber] : ['ref_ids' => (string) $refId];

        return $this->get('/api/v1/packages/json/', $query);
    }

    // ── Sync Tracking to DB ───────────────────────────────────────────────────
    public function syncTracking(Order $order): array
    {
        $shipment = $order->shipments()->latest('id')->first();

        if (! $shipment) {
            throw new \RuntimeException('No shipment found for order.');
        }

        if (empty($shipment->awb_number) && empty($shipment->delhivery_ref_id)) {
            throw new \RuntimeException('No AWB / Waybill assigned yet in Delhivery One. Please manifest the order first.');
        }

        $response = $this->trackOrder((string) $shipment->awb_number, $shipment->delhivery_ref_id);
        $shipmentData = $response['ShipmentData'][0]['Shipment'] ?? null;

        if (! is_array($shipmentData)) {
            $response['result'] = '0';

            return $response;
        }

        $response['result'] = '1';

        $awb = $shipmentData['AWB'] ?? $shipment->awb_number;
        $statusObj = is_array($shipmentData['Status'] ?? null) ? $shipmentData['Status'] : [];
        $currentStatus = $statusObj['Status'] ?? ($statusObj['SubStatus'] ?? null);
        $statusType = $statusObj['StatusType'] ?? null;

        $response['data'] = [
            'current_status' => $currentStatus ?? 'Updated',
            'status_type' => $statusType,
        ];

        if ($currentStatus) {
            $mappedStatus = $this->shipmentStatusFor($this->mapTrackingStatus((string) $currentStatus, $statusType ? (string) $statusType : null));
            $forward = $this->canTransitionShipment((string) $shipment->status, $mappedStatus);

            if (! $forward) {
                Log::info('Delhivery: Ignored non-forward tracking status', [
                    'order' => $order->order_number,
                    'shipment_status' => $shipment->status,
                    'incoming' => $mappedStatus,
                ]);
                $mappedStatus = null;
            }

            $updates = [];

            if (! empty($awb) && empty($shipment->awb_number)) {
                $updates['awb_number'] = (string) $awb;
                $updates['tracking_number'] = (string) $awb;
                $updates['courier'] = $shipment->courier ?: 'Delhivery';
            }

            if ($mappedStatus !== null) {
                $updates['status'] = $mappedStatus;

                if ($mappedStatus === 'delivered') {
                    $updates['delivered_at'] = $shipment->delivered_at ?? now();
                }
                if ($mappedStatus === 'shipped') {
                    $updates['shipped_at'] = $shipment->shipped_at ?? now();
                }
            }

            $expected = $shipmentData['ExpectedDeliveryDate'] ?? $shipmentData['PromisedDeliveryDate'] ?? null;
            if (! empty($expected)) {
                $updates['estimated_delivery'] = $this->parseEventDate($expected);
            }

            $carrierUrl = self::resolveCarrierTrackingUrl($shipment->courier ?: 'Delhivery', (string) $awb);
            if ($carrierUrl && empty($shipment->tracking_url)) {
                $updates['tracking_url'] = $carrierUrl;
            }

            if ($updates !== []) {
                $shipment->update($updates);
            }

            $order->update(['tracking_url' => $order->trackingUrl()]);

            $orderStatus = $mappedStatus !== null ? $this->orderStatusForMapped($mappedStatus) : null;
            if ($orderStatus !== null && $this->syncOrderStatus($order, $orderStatus)) {
                $this->notifyOrderStatus($order, $orderStatus);
            }
        }

        // Persist Scan History
        $scans = $shipmentData['Scans'] ?? [];
        if (is_array($scans) && count($scans) > 0) {
            foreach ($scans as $entry) {
                $detail = is_array($entry['ScanDetail'] ?? null) ? $entry['ScanDetail'] : $entry;
                if (! is_array($detail) || $detail === []) {
                    continue;
                }

                $scanStatus = $this->extractFirst($detail, ['Scan', 'Status', 'ScanType']);
                $eventDate = $this->parseEventDate($this->extractFirst($detail, ['ScanDateTime', 'StatusDateTime', 'date']));
                $location = $this->extractFirst($detail, ['ScannedLocation', 'StatusLocation', 'location']);
                $description = $this->extractFirst($detail, ['Instructions', 'Scan', 'Remarks']) ?: $scanStatus;

                ShipmentTrackingEvent::updateOrCreate(
                    [
                        'shipment_id' => $shipment->id,
                        'status' => $scanStatus !== null ? strtolower((string) $scanStatus) : 'update',
                        'event_date' => $eventDate,
                        'location' => $location,
                    ],
                    [
                        'description' => $description,
                        'event_date' => $eventDate,
                    ]
                );
            }
        }

        Log::info('Delhivery: Tracking synced', ['order' => $order->order_number, 'status' => $currentStatus]);

        return $response;
    }

    // ── Push Reverse Pickup (RVP via CMU Create with payment_mode=Pickup) ──────
    public function pushReturnOrder(ReturnRequest $returnRequest, string $returnReason = 'Customer Return'): array
    {
        if (! $this->isEnabled()) {
            throw new \RuntimeException('Delhivery One is not enabled or configured.');
        }

        $pickupLocation = trim((string) setting('delhivery_pickup_location', ''));
        if ($pickupLocation === '') {
            throw new \RuntimeException('Delhivery Pickup Warehouse Name is not configured in Settings.');
        }

        $order = $returnRequest->order()->with(['items', 'user'])->first();
        if (! $order) {
            throw new \RuntimeException('Return request has no associated order.');
        }

        $returnRequest->loadMissing('items');

        $weight = $this->calculateOrderWeight($order);
        $dimensions = $this->calculatePackageDimensions($weight);

        $totalQty = max(1, (int) $returnRequest->items->sum('quantity'));
        $productsDesc = $returnRequest->items
            ->map(fn ($item) => trim(($item->product_name ?? $item->product?->name ?? 'Product').($item->quantity > 1 ? " x{$item->quantity}" : '')))
            ->filter()
            ->implode(', ');
        $productsDesc = mb_substr($productsDesc ?: 'Return Item', 0, 240);

        $customerAddress = trim(implode(', ', array_filter([
            $order->shipping_address_line1,
            $order->shipping_address_line2,
            $order->shipping_landmark,
        ])));

        $phone = preg_replace('/\D/', '', (string) $order->shipping_mobile);
        if (strlen($phone) > 10 && str_starts_with($phone, '91')) {
            $phone = substr($phone, 2);
        }

        $returnPin = trim((string) setting('delhivery_warehouse_pincode', ''));
        $returnAddress = (string) (setting('delhivery_warehouse_address') ?: setting('store_address', ''));

        $payload = [
            'pickup_location' => ['name' => $pickupLocation],
            'shipments' => [
                [
                    'name' => $order->shipping_name,
                    'add' => $customerAddress,
                    'pin' => (string) $order->shipping_pincode,
                    'city' => $order->shipping_city,
                    'state' => $order->shipping_state,
                    'country' => $order->shipping_country ?: 'India',
                    'phone' => $phone,
                    'order' => $returnRequest->return_number,
                    'payment_mode' => 'Pickup',
                    'return_type' => 'RVP',
                    'products_desc' => $productsDesc.' (Reason: '.$returnReason.')',
                    'cod_amount' => '0',
                    'order_date' => $returnRequest->created_at?->format('Y-m-d H:i:s') ?? now()->format('Y-m-d H:i:s'),
                    'total_amount' => (string) ($returnRequest->refund_amount ?? $order->grand_total),
                    'quantity' => (string) $totalQty,
                    'waybill' => '',
                    'weight' => (string) $weight,
                    'shipment_length' => (string) $dimensions['length'],
                    'shipment_width' => (string) $dimensions['width'],
                    'shipment_height' => (string) $dimensions['height'],
                    'shipping_mode' => 'Surface',
                    'return_pin' => $returnPin,
                    'return_add' => $returnAddress,
                    'return_city' => (string) setting('delhivery_warehouse_city', ''),
                    'return_state' => (string) setting('delhivery_warehouse_state', ''),
                    'return_country' => 'India',
                    'return_phone' => (string) (setting('delhivery_warehouse_phone') ?: preg_replace('/\D/', '', (string) setting('store_phone', ''))),
                ],
            ],
        ];

        $response = $this->postCmu($payload);

        $pkg = $response['packages'][0] ?? [];
        $pkgStatus = strtolower((string) ($pkg['status'] ?? ''));
        $waybill = $pkg['waybill'] ?? $pkg['upload_wbn'] ?? null;
        $ok = (($response['success'] ?? false) === true && $pkgStatus !== 'fail' && ! empty($waybill));

        if ($ok) {
            $response['result'] = '1';
            $response['data'] = ['waybill' => $waybill, 'ref' => $returnRequest->return_number];

            $note = trim(($returnRequest->admin_notes ? $returnRequest->admin_notes."\n" : '').'['.now()->format('d M Y H:i')."] Delhivery RVP Waybill: {$waybill}");
            $returnRequest->update([
                'status' => 'approved',
                'processed_at' => now(),
                'admin_notes' => $note,
            ]);

            Log::info('Delhivery: Return RVP manifested', [
                'return' => $returnRequest->return_number,
                'waybill' => $waybill,
            ]);
        } else {
            $response['result'] = '0';
            Log::warning('Delhivery: Return RVP failed', [
                'return' => $returnRequest->return_number,
                'response' => $response,
            ]);
        }

        return $response;
    }

    // ── Status Mapping ────────────────────────────────────────────────────────
    public function mapTrackingStatus(string $delhiveryStatus, ?string $statusType = null): string
    {
        $raw = strtolower(trim($delhiveryStatus));
        $type = strtoupper(trim((string) $statusType));

        // In Delhivery, StatusType = RT means Return/RTO even when Status = "Delivered" or "In Transit"
        if ($type === 'RT' || str_contains($raw, 'rto') || str_contains($raw, 'dto')) {
            if (str_contains($raw, 'delivered') || str_contains($raw, 'returned') || str_contains($raw, 'dto delivered')) {
                return 'returned';
            }

            return 'returning';
        }

        $map = [
            'manifested' => 'packed',
            'not picked' => 'packed',
            'ready to ship' => 'packed',
            'ready_to_ship' => 'packed',
            'packed' => 'packed',
            'pickup scheduled' => 'packed',
            'pickup pending' => 'packed',
            'picked up' => 'shipped',
            'pickedup' => 'shipped',
            'in transit' => 'shipped',
            'in_transit' => 'shipped',
            'dispatched' => 'shipped',
            'pending' => 'shipped',
            're-routed' => 'shipped',
            'out for delivery' => 'out_for_delivery',
            'out_for_delivery' => 'out_for_delivery',
            'ofd' => 'out_for_delivery',
            'delivered' => 'delivered',
            'undelivered' => 'failed',
            'delivery failed' => 'failed',
            'delivery_failed' => 'failed',
            'unable to deliver' => 'failed',
            'ndr' => 'failed',
            'failed' => 'failed',
            'lost' => 'failed',
            'returning' => 'returning',
            'returned' => 'returned',
            'return initiated' => 'returning',
            'cancelled' => 'cancelled',
            'canceled' => 'cancelled',
            'cancel' => 'cancelled',
            'closed' => 'cancelled',
        ];

        if (isset($map[$raw])) {
            return $map[$raw];
        }

        if ($type === 'DL') {
            return 'delivered';
        }
        if ($type === 'CN') {
            return 'cancelled';
        }
        if ($type === 'UD') {
            if (str_contains($raw, 'manifest') || str_contains($raw, 'not picked')) {
                return 'packed';
            }
            if (str_contains($raw, 'undelivered') || str_contains($raw, 'fail') || str_contains($raw, 'ndr')) {
                return 'failed';
            }
        }

        Log::warning('Delhivery: Unknown tracking status, defaulting to shipped.', [
            'status' => $delhiveryStatus,
            'status_type' => $statusType,
        ]);

        return 'shipped';
    }

    protected function orderStatusForMapped(string $mappedStatus): ?string
    {
        return match ($mappedStatus) {
            'packed' => 'packed',
            'shipped' => 'shipped',
            'out_for_delivery' => 'out_for_delivery',
            'delivered' => 'delivered',
            'cancelled', 'returning', 'returned', 'failed' => 'cancelled',
            default => null,
        };
    }

    /**
     * Apply an inbound Delhivery Push Webhook payload.
     * Supports standard Delhivery Push structure (`Shipment.Status`, `Shipment.AWB`, `Shipment.ReferenceNo`)
     * as well as flat Delhivery One variants (`Awb`, `OrderId`, `CurrentStatus`).
     *
     * @param  array<string, mixed>  $payload
     */
    public function applyWebhook(array $payload): array
    {
        if (! $this->isEnabled()) {
            throw new \RuntimeException('Delhivery One is not enabled or configured.');
        }

        $order = $this->resolveOrderFromWebhook($payload);

        if (! $order) {
            return ['result' => '0', 'message' => 'Order not found', 'matched' => false];
        }

        $shipment = $order->shipments()->latest('id')->first();

        if (! $shipment) {
            return ['result' => '0', 'message' => 'No shipment found for order.', 'matched' => true];
        }

        [$rawStatus, $statusType, $statusObj] = $this->extractWebhookStatus($payload);
        $carrierStatus = $rawStatus !== null
            ? $this->mapTrackingStatus((string) $rawStatus, $statusType ? (string) $statusType : null)
            : null;

        $mappedStatus = null;
        if ($carrierStatus !== null) {
            $target = $this->shipmentStatusFor($carrierStatus);
            if ($this->canTransitionShipment((string) $shipment->status, $target)) {
                $mappedStatus = $carrierStatus;
            } else {
                Log::info('Delhivery: Webhook status ignored (not a forward transition)', [
                    'order' => $order->order_number,
                    'shipment_status' => $shipment->status,
                    'incoming' => $carrierStatus,
                ]);
            }
        }

        $updates = [];

        $awb = $this->extractFirst($payload, ['AWB', 'Awb', 'awb', 'awb_number', 'waybill', 'Waybill', 'tracking_number']);
        if ($awb !== null) {
            $updates['awb_number'] = (string) $awb;
            $updates['tracking_number'] = (string) $awb;
            $updates['courier'] = $shipment->courier ?: 'Delhivery';
        }

        $trackingUrl = self::resolveCarrierTrackingUrl('Delhivery', (string) ($awb ?? $shipment->awb_number));
        if ($trackingUrl && empty($shipment->tracking_url)) {
            $updates['tracking_url'] = $trackingUrl;
        }

        $expected = $this->extractFirst($payload, ['ExpectedDeliveryDate', 'expected_delivery_date', 'estimated_delivery']);
        if ($expected !== null) {
            $updates['estimated_delivery'] = $this->parseEventDate($expected);
        }

        if ($mappedStatus !== null) {
            $updates['status'] = $this->shipmentStatusFor($mappedStatus);

            if ($mappedStatus === 'delivered') {
                $updates['delivered_at'] = $shipment->delivered_at ?? now();
            }
            if ($mappedStatus === 'shipped') {
                $updates['shipped_at'] = $shipment->shipped_at ?? now();
            }
        }

        if ($updates !== []) {
            $shipment->update($updates);
        }
        $order->update(['tracking_url' => $order->trackingUrl()]);

        // Record current push status event if details are available
        if ($rawStatus !== null) {
            $eventDate = $this->parseEventDate(
                $statusObj['StatusDateTime']
                ?? $this->extractFirst($payload, ['StatusDateTime', 'ScanDateTime', 'date', 'timestamp'])
            );
            $location = $statusObj['StatusLocation']
                ?? $this->extractFirst($payload, ['StatusLocation', 'ScannedLocation', 'location']);
            $instructions = $statusObj['Instructions']
                ?? $this->extractFirst($payload, ['Instructions', 'Remarks', 'remarks', 'description'])
                ?? $rawStatus;

            ShipmentTrackingEvent::updateOrCreate(
                [
                    'shipment_id' => $shipment->id,
                    'status' => strtolower((string) $rawStatus),
                    'event_date' => $eventDate,
                    'location' => $location,
                ],
                [
                    'description' => $instructions,
                    'event_date' => $eventDate,
                ]
            );
        }

        // Also persist any nested Scans list if sent
        $scans = $this->extractScans($payload);
        foreach ($scans as $scan) {
            $detail = is_array($scan['ScanDetail'] ?? null) ? $scan['ScanDetail'] : $scan;
            if (! is_array($detail)) {
                continue;
            }
            $scanStatus = $this->extractFirst($detail, ['Scan', 'Status', 'status', 'activity']);
            $eventDate = $this->parseEventDate($this->extractFirst($detail, ['ScanDateTime', 'StatusDateTime', 'date', 'created_at']));

            ShipmentTrackingEvent::updateOrCreate(
                [
                    'shipment_id' => $shipment->id,
                    'status' => $scanStatus !== null ? strtolower((string) $scanStatus) : 'update',
                    'event_date' => $eventDate,
                    'location' => $this->extractFirst($detail, ['ScannedLocation', 'StatusLocation', 'location']),
                ],
                [
                    'description' => $this->extractFirst($detail, ['Instructions', 'Scan', 'activity', 'description', 'remarks']),
                    'event_date' => $eventDate,
                ]
            );
        }

        $orderStatus = $mappedStatus !== null ? $this->orderStatusForMapped($mappedStatus) : null;
        $statusChanged = $orderStatus !== null && $this->syncOrderStatus($order, $orderStatus);

        if ($statusChanged) {
            $this->notifyOrderStatus($order, $orderStatus);
        }

        if ($mappedStatus === 'failed' || str_contains(strtolower((string) $rawStatus), 'ndr') || str_contains(strtolower((string) $rawStatus), 'undelivered')) {
            try {
                $reason = $statusObj['Instructions']
                    ?? $this->extractFirst($payload, ['Instructions', 'Remarks', 'reason', 'remarks', 'ndr_reason']);
                app(\App\Services\NdrService::class)->handleNdrAlert($order, $reason ? (string) $reason : null);
            } catch (\Throwable $e) {
                Log::warning('Delhivery: NDR alert trigger error', ['error' => $e->getMessage()]);
            }
        }

        Log::info('Delhivery: Webhook applied', [
            'order' => $order->order_number,
            'shipment_status' => $mappedStatus,
            'order_status_changed' => $statusChanged,
            'awb' => $awb,
        ]);

        return [
            'result' => '1',
            'matched' => true,
            'order' => $order->order_number,
            'status' => $mappedStatus,
            'order_status_changed' => $statusChanged,
        ];
    }

    // ── Webhook Helpers ───────────────────────────────────────────────────────
    protected function resolveOrderFromWebhook(array $payload): ?Order
    {
        $orderId = $this->extractFirst($payload, [
            'ReferenceNo', 'OrderId', 'order_id', 'orderId', 'order_number', 'order_no', 'reference_id', 'RefNo', 'order',
        ]);

        if ($orderId !== null && (string) $orderId !== '') {
            $order = Order::where('order_number', (string) $orderId)->first();
            if ($order) {
                return $order;
            }

            $shipment = Shipment::query()
                ->where('delhivery_ref_id', (string) $orderId)
                ->latest('id')
                ->first();

            if ($shipment) {
                return $shipment->order;
            }
        }

        $awb = $this->extractFirst($payload, ['AWB', 'Awb', 'awb', 'awb_number', 'waybill', 'Waybill', 'tracking_number']);
        if ($awb !== null && (string) $awb !== '') {
            $shipment = Shipment::query()
                ->where('awb_number', (string) $awb)
                ->orWhere('tracking_number', (string) $awb)
                ->latest('id')
                ->first();

            if ($shipment) {
                return $shipment->order;
            }
        }

        return null;
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: array<string, mixed>}
     */
    protected function extractWebhookStatus(array $payload): array
    {
        $shipmentNode = is_array($payload['Shipment'] ?? null) ? $payload['Shipment'] : $payload;
        $statusNode = is_array($shipmentNode['Status'] ?? null) ? $shipmentNode['Status'] : [];

        if ($statusNode !== []) {
            $status = $statusNode['Status'] ?? $statusNode['SubStatus'] ?? null;
            $statusType = $statusNode['StatusType'] ?? null;

            return [$status ? (string) $status : null, $statusType ? (string) $statusType : null, $statusNode];
        }

        $status = $this->extractFirst($payload, [
            'CurrentStatus', 'current_status', 'Status', 'status', 'delivery_status', 'shipment_status',
        ]);
        $statusType = $this->extractFirst($payload, ['StatusType', 'status_type', 'CurrentSubStatus']);

        return [$status ? (string) $status : null, $statusType ? (string) $statusType : null, []];
    }

    protected function extractScans(array $payload): array
    {
        $shipmentNode = is_array($payload['Shipment'] ?? null) ? $payload['Shipment'] : $payload;

        foreach (['Scans', 'scans', 'scan_detail', 'scanDetail', 'history', 'events'] as $key) {
            $value = $shipmentNode[$key] ?? ($payload[$key] ?? null);
            if (is_array($value) && $value !== []) {
                return $value;
            }
        }

        return [];
    }

    protected function extractFirst(array $payload, array $keys): mixed
    {
        $candidates = [$payload];

        foreach (['Shipment', 'Status', 'data', 'shipment', 'order'] as $nestedKey) {
            if (is_array($payload[$nestedKey] ?? null)) {
                $candidates[] = $payload[$nestedKey];
                if ($nestedKey === 'Shipment' && is_array($payload['Shipment']['Status'] ?? null)) {
                    $candidates[] = $payload['Shipment']['Status'];
                }
            }
        }

        foreach ($candidates as $candidate) {
            foreach ($keys as $key) {
                $value = $candidate[$key] ?? null;

                if ($value !== null && $value !== '') {
                    return $value;
                }
            }
        }

        return null;
    }

    protected function parseEventDate(mixed $value): string
    {
        if ($value === null || $value === '') {
            return now()->toDateTimeString();
        }

        if (is_numeric($value) && (int) $value > 1000000000) {
            return Carbon::createFromTimestamp((int) $value)->toDateTimeString();
        }

        try {
            return Carbon::parse((string) $value)->toDateTimeString();
        } catch (\Throwable) {
            return now()->toDateTimeString();
        }
    }

    protected function syncOrderStatus(Order $order, string $status): bool
    {
        if ($order->order_status === $status) {
            return false;
        }

        if ($order->order_status === 'delivered' && $status === 'cancelled') {
            Log::warning('Delhivery: Refusing to cancel an already delivered order.', [
                'order' => $order->order_number,
                'incoming' => $status,
            ]);

            return false;
        }

        try {
            app(OrderService::class)->updateOrderStatus($order, $status, 'Updated via Delhivery One.');

            return true;
        } catch (\Throwable $e) {
            Log::warning('Delhivery: Could not sync order status.', [
                'order' => $order->order_number,
                'status' => $status,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    protected function notifyOrderStatus(Order $order, string $status): void
    {
        try {
            app(NotificationService::class)->orderStatusChanged($order, $status);
        } catch (\Throwable $e) {
            Log::warning('Delhivery: Order status notification failed.', [
                'order' => $order->order_number,
                'status' => $status,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public static function resolveCarrierTrackingUrl(?string $courier, ?string $awb): ?string
    {
        if (empty($awb)) {
            return null;
        }

        $c = strtolower(trim((string) $courier));
        $awbEncoded = rawurlencode(trim((string) $awb));

        if ($c === '' || str_contains($c, 'delhivery')) {
            return "https://www.delhivery.com/track/package/{$awbEncoded}";
        }
        if (str_contains($c, 'ekart')) {
            return "https://ekartlogistics.com/shipmenttrack/{$awbEncoded}";
        }
        if (str_contains($c, 'blue dart') || str_contains($c, 'bluedart')) {
            return 'https://www.bluedart.com/tracking';
        }
        if (str_contains($c, 'xpressbees') || str_contains($c, 'xpress bees')) {
            return "https://www.xpressbees.com/shipment/tracking/{$awbEncoded}";
        }
        if (str_contains($c, 'smartr')) {
            return "https://smartr.in/tracking/{$awbEncoded}";
        }
        if (str_contains($c, 'shadowfax')) {
            return "https://tracker.shadowfax.in/#/track/{$awbEncoded}";
        }
        if (str_contains($c, 'dtdc')) {
            return 'https://www.dtdc.in/tracking/shipment-tracking.asp';
        }

        return "https://www.delhivery.com/track/package/{$awbEncoded}";
    }
}
