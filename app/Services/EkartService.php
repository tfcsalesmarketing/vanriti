<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\Shipment;
use App\Models\ShipmentTrackingEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Ekart Elite Logistics API integration (https://app.elite.ekartlogistics.in/api/docs).
 *
 * Authentication:
 *   POST /integrations/v2/auth/token/{client_id}  -> 24h Bearer access_token (cached)
 *
 * Shipments & Operations:
 *   PUT    /api/v1/package/create                 -> Book forward / reverse shipment
 *   DELETE /api/v1/package/cancel?tracking_id=..  -> Cancel shipment
 *   POST   /api/v1/package/label                  -> Download shipping labels (PDF or JSON)
 *   POST   /data/v2/generate/manifest             -> Download dispatch manifest (PDF, max 100)
 *   GET    /api/v1/track/{id}                     -> Fetch tracking status & scan history
 *   GET    /data/v1/elite/track/{wbn}             -> Fallback tracking by waybill
 *   GET    /api/v2/serviceability/{pincode}       -> Pincode serviceability & COD check
 *   GET    /api/v2/addresses                      -> List registered pickup/return addresses
 *   POST   /api/v2/address                        -> Register a new pickup/return address
 */
class EkartService
{
    /**
     * Allowed forward shipment transitions (prevents stale/duplicate callbacks
     * from walking a delivered or cancelled shipment backwards).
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

    public function baseUrl(?string $override = null): string
    {
        $url = trim((string) ($override ?: 'https://app.elite.ekartlogistics.in'));

        return rtrim($url !== '' ? $url : 'https://app.elite.ekartlogistics.in', '/');
    }

    public function clientId(?string $override = null): string
    {
        return trim((string) ($override !== null && $override !== '' ? $override : setting('ekart_client_id', '')));
    }

    public function username(?string $override = null): string
    {
        return trim((string) ($override !== null && $override !== '' ? $override : setting('ekart_username', '')));
    }

    public function password(?string $override = null): string
    {
        return (string) ($override !== null && $override !== '' ? $override : secret_setting('ekart_password', ''));
    }

    public function isEnabled(): bool
    {
        return (bool) setting('ekart_enabled', false)
            && $this->clientId() !== ''
            && $this->username() !== ''
            && $this->password() !== '';
    }

    /**
     * Authenticate and return a cached Bearer token (auto-refreshes before expiry).
     *
     * @param  array{base_url?:?string,client_id?:?string,username?:?string,password?:?string}  $creds
     */
    public function getAccessToken(bool $forceRefresh = false, array $creds = []): string
    {
        $baseUrl = $this->baseUrl($creds['base_url'] ?? null);
        $clientId = $this->clientId($creds['client_id'] ?? null);
        $username = $this->username($creds['username'] ?? null);
        $password = $this->password($creds['password'] ?? null);

        $missing = array_values(array_filter([
            $clientId === '' ? 'Client ID' : null,
            $username === '' ? 'Username' : null,
            $password === '' ? 'Password' : null,
        ]));

        if ($missing !== []) {
            throw new \RuntimeException('Missing Ekart credential(s): '.implode(', ', $missing).'. Please enter and click Save All Settings.');
        }

        $cacheKey = 'ekart_token_'.md5($baseUrl.'|'.$clientId.'|'.$username);

        if (! $forceRefresh && $creds === []) {
            $cached = Cache::get($cacheKey);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $endpoint = $baseUrl.'/integrations/v2/auth/token/'.rawurlencode($clientId);

        $response = Http::acceptJson()
            ->asJson()
            ->timeout(20)
            ->post($endpoint, [
                'username' => $username,
                'password' => $password,
            ]);

        $json = $response->json();
        $token = is_array($json) ? ($json['access_token'] ?? null) : null;

        if (! $response->successful() || empty($token)) {
            $err = $this->errorMessage(is_array($json) ? $json : [], $response->status());
            throw new \RuntimeException('Ekart authentication failed: '.$err);
        }

        $expiresIn = (int) ($json['expires_in'] ?? 86400);
        $ttlSeconds = max(300, $expiresIn - 300);

        if ($creds === []) {
            Cache::put($cacheKey, (string) $token, now()->addSeconds($ttlSeconds));
        }

        return (string) $token;
    }

    /**
     * Send an authenticated request to Ekart Elite API, automatically retrying
     * once with a refreshed token on HTTP 401.
     */
    protected function request(
        string $method,
        string $path,
        array $payload = [],
        array $query = [],
        bool $rawBinary = false,
        array $creds = []
    ): array {
        $baseUrl = $this->baseUrl($creds['base_url'] ?? null);
        $url = $baseUrl.'/'.ltrim($path, '/');

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $token = $this->getAccessToken($attempt === 1, $creds);

                $client = Http::withToken($token)
                    ->timeout(25)
                    ->withHeaders([
                        'Accept' => $rawBinary ? 'application/pdf, application/json' : 'application/json',
                    ]);

                $methodLower = strtolower($method);
                if ($methodLower === 'get') {
                    $response = $client->get($url, $query);
                } elseif ($methodLower === 'delete') {
                    $fullUrl = $query !== [] ? $url.'?'.http_build_query($query) : $url;
                    $response = $client->delete($fullUrl);
                } elseif ($methodLower === 'put') {
                    $fullUrl = $query !== [] ? $url.'?'.http_build_query($query) : $url;
                    $response = $client->asJson()->put($fullUrl, $payload);
                } else {
                    $fullUrl = $query !== [] ? $url.'?'.http_build_query($query) : $url;
                    $response = $client->asJson()->post($fullUrl, $payload);
                }

                // Refresh token and retry once if unauthorized
                if ($response->status() === 401 && $attempt === 0) {
                    continue;
                }

                if ($rawBinary && $response->successful()) {
                    $contentType = (string) $response->header('Content-Type', '');
                    $body = $response->body();

                    if (str_contains(strtolower($contentType), 'pdf') || str_starts_with($body, '%PDF')) {
                        return [
                            'success' => true,
                            'binary' => $body,
                            'content_type' => 'application/pdf',
                            'http_status' => $response->status(),
                        ];
                    }
                }

                $json = $response->json();
                $data = is_array($json) ? $json : [];

                if (! $response->successful()) {
                    return array_merge($data, [
                        'success' => false,
                        'http_status' => $response->status(),
                        'message' => $this->errorMessage($data, $response->status()),
                    ]);
                }

                $ok = ! (array_key_exists('status', $data) && $data['status'] === false);

                return array_merge($data, [
                    'success' => $ok,
                    'http_status' => $response->status(),
                ]);
            } catch (\Throwable $e) {
                return [
                    'success' => false,
                    'message' => 'Ekart request failed: '.$e->getMessage(),
                ];
            }
        }

        return ['success' => false, 'message' => 'Ekart authentication failed after retry.'];
    }

    /**
     * Extract a clean human-readable error message from an Ekart response.
     */
    public function errorMessage(array $response, ?int $httpStatus = null): string
    {
        $parts = [];

        if (! empty($response['description']) && is_string($response['description'])) {
            $parts[] = trim(strip_tags($response['description']));
        }

        if (! empty($response['details'])) {
            $details = is_string($response['details'])
                ? trim(strip_tags($response['details']))
                : json_encode($response['details']);
            if ($details !== '' && $details !== '[]' && $details !== '{}') {
                $parts[] = $details;
            }
        }

        if (! empty($response['errors']) && is_array($response['errors'])) {
            $errTexts = [];
            foreach ($response['errors'] as $k => $v) {
                if (is_string($v)) {
                    $errTexts[] = (is_string($k) ? "{$k}: " : '').trim(strip_tags($v));
                } elseif (is_array($v)) {
                    $errTexts[] = trim(strip_tags((string) ($v['message'] ?? $v['description'] ?? json_encode($v))));
                }
            }
            if ($errTexts !== []) {
                $parts[] = implode('; ', $errTexts);
            }
        }

        foreach (['remark', 'message', 'error', 'error_description', 'detail', 'msg'] as $key) {
            if (! empty($response[$key]) && is_string($response[$key])) {
                $val = trim(strip_tags($response[$key]));
                if ($parts !== [] && $key === 'message' && preg_match('/^[A-Z0-9_]+$/', $val)) {
                    array_unshift($parts, $val);
                } elseif ($parts === []) {
                    $parts[] = $val;
                }
                break;
            }
        }

        if ($parts !== []) {
            return implode(' — ', array_unique($parts));
        }

        $status = $httpStatus ?? ($response['http_status'] ?? null);
        if ($status) {
            return 'Ekart API error (HTTP '.$status.')';
        }

        return 'Unknown Ekart API error';
    }

    // ── Test Connection / Ping ────────────────────────────────────────────────
    public function ping(array $creds = []): array
    {
        try {
            $token = $this->getAccessToken(true, $creds);
            if ($token === '') {
                return ['success' => false, 'message' => 'Could not obtain Ekart access token.'];
            }

            $addrRes = $this->request('GET', '/api/v2/addresses', [], [], false, $creds);
            $addresses = $this->extractAddresses($addrRes);

            return [
                'success' => true,
                'message' => 'Connected to Ekart Elite successfully! Bearer token verified.'
                    .(count($addresses) > 0 ? ' Found '.count($addresses).' registered pickup address(es).' : ''),
                'addresses' => $addresses,
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    // ── Addresses / Pickup Locations ──────────────────────────────────────────
    public function listAddresses(array $creds = []): array
    {
        $res = $this->request('GET', '/api/v2/addresses', [], [], false, $creds);
        $res['addresses'] = $this->extractAddresses($res);

        return $res;
    }

    public function addAddress(array $data): array
    {
        return $this->request('POST', '/api/v2/address', $data);
    }

    protected function extractAddresses(array $response): array
    {
        if (isset($response['data']) && is_array($response['data'])) {
            return array_values($response['data']);
        }
        if (isset($response['addresses']) && is_array($response['addresses'])) {
            return array_values($response['addresses']);
        }

        $list = array_filter($response, fn ($v, $k) => is_int($k) && is_array($v), ARRAY_FILTER_USE_BOTH);

        return array_values($list);
    }

    // ── Serviceability ────────────────────────────────────────────────────────
    public function checkServiceability(string $pincode): array
    {
        $pin = preg_replace('/\D/', '', $pincode);
        if (strlen($pin) !== 6) {
            return ['success' => false, 'serviceable' => false, 'message' => 'Invalid 6-digit pincode.'];
        }

        $res = $this->request('GET', '/api/v2/serviceability/'.$pin);
        if (! ($res['success'] ?? false)) {
            return [
                'success' => false,
                'serviceable' => false,
                'message' => $this->errorMessage($res),
                'raw' => $res,
            ];
        }

        $details = isset($res['details']) && is_array($res['details']) ? $res['details'] : [];
        $payload = isset($res['data']) && is_array($res['data']) ? $res['data'] : $res;
        $serviceable = $this->boolFromResponse($payload, ['status', 'serviceable', 'is_serviceable'], true);
        if (array_key_exists('forward_drop', $details)) {
            $serviceable = $serviceable && (bool) $details['forward_drop'];
        }
        $cod = array_key_exists('cod', $details)
            ? (bool) $details['cod']
            : $this->boolFromResponse($payload, ['cod', 'cod_available', 'is_cod'], true);

        return [
            'success' => true,
            'serviceable' => $serviceable,
            'cod' => $cod,
            'max_cod_amount' => $details['max_cod_amount'] ?? null,
            'city' => $details['city'] ?? null,
            'state' => $details['state'] ?? null,
            'raw' => $res,
        ];
    }

    protected function boolFromResponse(array $data, array $keys, bool $default): bool
    {
        foreach ($keys as $k) {
            if (array_key_exists($k, $data)) {
                $val = $data[$k];
                if (is_bool($val)) {
                    return $val;
                }
                if (is_numeric($val)) {
                    return (int) $val > 0;
                }
                if (is_string($val)) {
                    $low = strtolower(trim($val));
                    if (in_array($low, ['true', 'yes', 'y', '1', 'available', 'serviceable'], true)) {
                        return true;
                    }
                    if (in_array($low, ['false', 'no', 'n', '0', 'unavailable', 'not serviceable'], true)) {
                        return false;
                    }
                }
            }
        }

        return $default;
    }

    // ── Dynamic Weight & Dimensions ───────────────────────────────────────────
    public function calculateOrderWeight(Order $order): int
    {
        $order->loadMissing(['items.product', 'items.variant']);

        $totalWeight = 0.0;
        $fallback = 100.0;

        foreach ($order->items as $item) {
            $qty = max(1, (int) $item->quantity);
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
                $itemWeight = min($fallback, 100.0);
            }

            $totalWeight += ($itemWeight * $qty);
        }

        return max(50, (int) round($totalWeight));
    }

    /**
     * @return array{length:int,width:int,height:int}
     */
    public function calculatePackageDimensions(int $weightGrams): array
    {
        $isSmall = $weightGrams <= 500;
        $prefix = $isSmall ? 'ekart_pkg_upto_500' : 'ekart_pkg_above_500';
        $defaults = $isSmall
            ? ['length' => 12, 'width' => 10, 'height' => 5]
            : ['length' => 20, 'width' => 15, 'height' => 10];

        $resolve = function (string $axis) use ($prefix, $defaults): int {
            $val = (float) setting("{$prefix}_{$axis}", 0);

            return $val > 0 ? max(1, (int) round($val)) : $defaults[$axis];
        };

        return [
            'length' => $resolve('length'),
            'width' => $resolve('width'),
            'height' => $resolve('height'),
        ];
    }

    // ── Create Forward Shipment (PUT /api/v1/package/create) ──────────────────
    public function createShipment(Order $order): array
    {
        if (! $this->isEnabled()) {
            throw new \RuntimeException('Ekart Logistics is not enabled or configured.');
        }

        $order->loadMissing(['items', 'user']);

        // Idempotent guard: never book a duplicate Ekart shipment
        $existing = $order->shipments()
            ->whereNotNull('ekart_tracking_id')
            ->whereNotNull('ekart_pushed_at')
            ->latest('id')
            ->first();

        if ($existing) {
            return [
                'success' => true,
                'idempotent' => true,
                'tracking_id' => $existing->ekart_tracking_id,
                'vendor' => $existing->ekart_vendor,
                'remark' => 'Shipment was already created in Ekart.',
            ];
        }

        $pickupAlias = trim((string) setting('ekart_pickup_alias', ''));
        $returnAlias = $pickupAlias;

        if ($pickupAlias === '') {
            throw new \RuntimeException('Please configure the Ekart Pickup Location Alias in Admin → Settings → Ekart Logistics.');
        }

        $weight = $this->calculateOrderWeight($order);
        $dims = $this->calculatePackageDimensions($weight);
        $isCod = $order->payment_method === 'cod' || ($order->isCodLike() && (float) $order->amount_due > 0);
        $codAmount = $isCod
            ? (float) ($order->isPartialCod() && (float) $order->amount_due > 0 ? $order->amount_due : $order->grand_total)
            : 0.0;

        $totalQty = max(1, (int) $order->items->sum('quantity'));
        $desc = $order->items
            ->map(fn ($item) => $item->product_name.($item->quantity > 1 ? ' x'.$item->quantity : ''))
            ->implode(', ');
        $desc = mb_substr($desc !== '' ? $desc : 'Ayurvedic Products', 0, 200);

        $phoneDigits = preg_replace('/\D/', '', (string) $order->shipping_mobile);
        $phone10 = strlen($phoneDigits) >= 10 ? substr($phoneDigits, -10) : $phoneDigits;
        $pin = (int) preg_replace('/\D/', '', (string) $order->shipping_pincode);

        $fullAddress = trim(implode(', ', array_filter([
            $order->shipping_address_line1,
            $order->shipping_address_line2,
            $order->shipping_landmark,
        ])));

        $sellerName = store_name();
        $sellerAddress = trim((string) preg_replace('/\s+/', ' ', (string) setting('store_address', $sellerName)));
        $sellerGstin = trim((string) setting('gst_number', ''));
        $serviceMode = str_contains(strtolower((string) ($order->shipping_method ?? '')), 'express')
            ? 'EXPRESS'
            : 'SURFACE';

        $invoiceDate = ($order->invoice_generated_at ?? $order->created_at ?? now())->format('Y-m-d');
        $invoiceNumber = (string) ($order->invoice_number ?: $order->order_number);

        $payload = [
            'seller_name' => mb_substr($sellerName, 0, 100),
            'seller_address' => mb_substr($sellerAddress, 0, 250),
            'seller_gst_tin' => $sellerGstin,
            'seller_gst_amount' => round((float) ($order->cgst_amount ?? 0) + (float) ($order->sgst_amount ?? 0), 2),
            'consignee_gst_amount' => 0,
            'integrated_gst_amount' => round((float) ($order->igst_amount ?? 0), 2),
            'order_number' => (string) $order->order_number,
            'invoice_number' => $invoiceNumber,
            'invoice_date' => $invoiceDate,
            'document_number' => $invoiceNumber,
            'document_date' => $invoiceDate,
            'consignee_name' => mb_substr((string) $order->shipping_name, 0, 100),
            'products_desc' => $desc,
            'payment_mode' => $isCod ? 'COD' : 'Prepaid',
            'category_of_goods' => 'Ayurvedic Skincare & Haircare',
            'hsn_code' => '3304',
            'total_amount' => round((float) $order->grand_total, 2),
            'tax_value' => round((float) ($order->tax_amount ?? 0), 2),
            'taxable_amount' => round((float) ($order->taxable_amount ?: $order->grand_total), 2),
            'commodity_value' => (string) round((float) $order->grand_total, 2),
            'cod_amount' => $isCod ? round($codAmount, 2) : 0,
            'quantity' => $totalQty,
            'weight' => $weight,
            'length' => $dims['length'],
            'width' => $dims['width'],
            'height' => $dims['height'],
            'service' => $serviceMode,
            'drop_location' => [
                'location_type' => 'Home',
                'address' => mb_substr($fullAddress, 0, 250),
                'city' => (string) $order->shipping_city,
                'state' => (string) $order->shipping_state,
                'country' => (string) ($order->shipping_country ?: 'India'),
                'name' => mb_substr((string) $order->shipping_name, 0, 100),
                'phone' => (int) $phone10,
                'pin' => $pin,
            ],
            'pickup_location' => [
                'name' => $pickupAlias,
            ],
            'return_location' => [
                'name' => $returnAlias,
            ],
        ];

        $response = $this->request('PUT', '/api/v1/package/create', $payload);

        if (($response['success'] ?? false) && ! empty($response['tracking_id'])) {
            $trackingId = (string) $response['tracking_id'];
            $vendor = (string) ($response['vendor'] ?? 'Ekart Logistics');
            $wbn = (string) ($response['barcodes']['wbn'] ?? $trackingId);
            $carrierUrl = self::resolveCarrierTrackingUrl($vendor, $trackingId);

            $shipment = $order->shipments()->latest('id')->first() ?? $order->shipments()->make();
            $shipment->fill([
                'order_id' => $order->id,
                'courier' => $vendor !== '' ? $vendor : 'Ekart Logistics',
                'courier_service' => $serviceMode,
                'tracking_number' => $trackingId,
                'awb_number' => $wbn,
                'tracking_url' => $carrierUrl,
                'shipping_method' => $order->shipping_method ?? 'standard',
                'status' => 'packed',
                'weight' => $weight,
                'dimensions' => "{$dims['length']}x{$dims['width']}x{$dims['height']}",
                'ekart_tracking_id' => $trackingId,
                'ekart_vendor' => $vendor,
                'ekart_order_ref' => (string) ($response['barcodes']['order'] ?? $order->order_number),
                'ekart_pushed_at' => now(),
            ])->save();

            $order->update(['tracking_url' => $order->trackingUrl()]);

            if ($this->syncOrderStatus($order, 'packed')) {
                $this->notifyOrderStatus($order, 'packed');
            }

            Log::info('Ekart: Shipment created', [
                'order' => $order->order_number,
                'tracking_id' => $trackingId,
                'wbn' => $wbn,
                'vendor' => $vendor,
            ]);
        } else {
            Log::warning('Ekart: Shipment creation failed', [
                'order' => $order->order_number,
                'response' => $response,
            ]);
        }

        return $response;
    }

    // ── Create Reverse Return Pickup ──────────────────────────────────────────
    public function createReverseShipment(ReturnRequest $returnRequest): array
    {
        if (! $this->isEnabled()) {
            throw new \RuntimeException('Ekart Logistics is not enabled or configured.');
        }

        $order = $returnRequest->order()->with(['items', 'user'])->first();
        if (! $order) {
            throw new \RuntimeException('Return request has no associated order.');
        }

        $pickupAlias = trim((string) setting('ekart_pickup_alias', ''));
        if ($pickupAlias === '') {
            throw new \RuntimeException('Please configure the Ekart Pickup Location Alias in Admin → Settings → Ekart Logistics.');
        }

        $returnRequest->loadMissing('items');
        $weight = $this->calculateOrderWeight($order);
        $dims = $this->calculatePackageDimensions($weight);

        $phoneDigits = preg_replace('/\D/', '', (string) $order->shipping_mobile);
        $phone10 = strlen($phoneDigits) >= 10 ? substr($phoneDigits, -10) : $phoneDigits;
        $fullAddress = trim(implode(', ', array_filter([
            $order->shipping_address_line1,
            $order->shipping_address_line2,
            $order->shipping_landmark,
        ])));

        $desc = $returnRequest->items
            ->map(fn ($item) => ($item->product_name ?? 'Item').' x'.$item->quantity)
            ->implode(', ');

        $payload = [
            'seller_name' => store_name(),
            'seller_address' => trim((string) preg_replace('/\s+/', ' ', (string) setting('store_address', store_name()))),
            'seller_gst_tin' => trim((string) setting('gst_number', '')),
            'seller_gst_amount' => 0,
            'consignee_gst_amount' => 0,
            'integrated_gst_amount' => round((float) ($order->igst_amount ?? 0), 2),
            'order_number' => (string) $returnRequest->return_number,
            'invoice_number' => (string) ($order->invoice_number ?: $order->order_number),
            'invoice_date' => now()->format('Y-m-d'),
            'document_number' => (string) ($order->invoice_number ?: $order->order_number),
            'document_date' => now()->format('Y-m-d'),
            'consignee_name' => (string) $order->shipping_name,
            'products_desc' => mb_substr($desc !== '' ? $desc : 'Return Pickup', 0, 200),
            'payment_mode' => 'Pickup',
            'category_of_goods' => 'Ayurvedic Skincare & Haircare',
            'hsn_code' => '3304',
            'total_amount' => round((float) $order->grand_total, 2),
            'tax_value' => round((float) ($order->tax_amount ?? 0), 2),
            'taxable_amount' => round((float) ($order->taxable_amount ?: $order->grand_total), 2),
            'commodity_value' => (string) round((float) $order->grand_total, 2),
            'cod_amount' => 0,
            'quantity' => max(1, (int) $returnRequest->items->sum('quantity')),
            'weight' => $weight,
            'length' => $dims['length'],
            'width' => $dims['width'],
            'height' => $dims['height'],
            'service' => 'SURFACE',
            'pickup_location' => [
                'location_type' => 'Home',
                'address' => $fullAddress,
                'city' => (string) $order->shipping_city,
                'state' => (string) $order->shipping_state,
                'country' => (string) ($order->shipping_country ?: 'India'),
                'name' => (string) $order->shipping_name,
                'phone' => (int) $phone10,
                'pin' => (int) preg_replace('/\D/', '', (string) $order->shipping_pincode),
            ],
            'drop_location' => [
                'name' => $pickupAlias,
            ],
            'return_location' => [
                'name' => $pickupAlias,
            ],
        ];

        $response = $this->request('PUT', '/api/v1/package/create', $payload);

        if (($response['success'] ?? false) && ! empty($response['tracking_id'])) {
            $returnRequest->update([
                'status' => 'approved',
                'processed_at' => now(),
                'admin_notes' => trim(($returnRequest->admin_notes ? $returnRequest->admin_notes."\n" : '').'Ekart Reverse Tracking ID: '.$response['tracking_id']),
            ]);
            Log::info('Ekart: Reverse pickup created', [
                'return' => $returnRequest->return_number,
                'tracking_id' => $response['tracking_id'],
            ]);
        }

        return $response;
    }

    // ── Cancel Shipment (DELETE /api/v1/package/cancel?tracking_id=...) ───────
    public function cancelShipment(Order $order): array
    {
        $shipment = $order->shipments()->latest('id')->first();

        if (! $shipment || ! $shipment->isPushedToEkart()) {
            return ['success' => true, 'message' => 'Shipment was not pushed to Ekart.'];
        }

        $response = $this->request('DELETE', '/api/v1/package/cancel', [], [
            'tracking_id' => (string) $shipment->ekart_tracking_id,
        ]);

        if ($response['success'] ?? false) {
            $shipment->update(['status' => 'failed']);

            if ($this->syncOrderStatus($order, 'cancelled')) {
                $this->notifyOrderStatus($order, 'cancelled');
            }
        }

        return $response;
    }

    // ── Labels & Manifest (PDF Binary) ────────────────────────────────────────
    /**
     * @param  list<string>  $trackingIds
     */
    public function downloadLabels(array $trackingIds, bool $jsonOnly = false): array
    {
        $ids = array_values(array_filter(array_slice($trackingIds, 0, 100)));
        if ($ids === []) {
            return ['success' => false, 'message' => 'No valid Ekart tracking IDs provided.'];
        }

        $query = $jsonOnly ? ['json_only' => 'true'] : [];

        return $this->request('POST', '/api/v1/package/label', ['ids' => $ids], $query, ! $jsonOnly);
    }

    /**
     * @param  list<string>  $trackingIds
     */
    public function generateManifest(array $trackingIds): array
    {
        $ids = array_values(array_filter(array_slice($trackingIds, 0, 100)));
        if ($ids === []) {
            return ['success' => false, 'message' => 'No valid Ekart tracking IDs provided.'];
        }

        return $this->request('POST', '/data/v2/generate/manifest', ['ids' => $ids], [], true);
    }

    // ── Tracking (GET /api/v1/track/{id}) ─────────────────────────────────────
    public function trackShipment(string $trackingId, ?string $wbn = null): array
    {
        $res = $this->request('GET', '/api/v1/track/'.rawurlencode($trackingId));

        if (! ($res['success'] ?? false) && ! empty($wbn)) {
            $res = $this->request('GET', '/data/v1/elite/track/'.rawurlencode($wbn));
        }

        return $res;
    }

    public function syncTracking(Order $order): array
    {
        $shipment = $order->shipments()->latest('id')->first();
        if (! $shipment) {
            throw new \RuntimeException('No shipment found for order.');
        }

        $trackingId = $shipment->ekartId();
        if (empty($trackingId)) {
            throw new \RuntimeException('No Ekart tracking ID assigned yet. Push the order to Ekart first.');
        }

        $response = $this->trackShipment((string) $trackingId, $shipment->awb_number);

        if ($response['success'] ?? false) {
            $track = isset($response['track']) && is_array($response['track']) ? $response['track'] : $response;
            $history = $track['history'] ?? $response['history'] ?? [];

            $currentStatus = $track['status']
                ?? $track['current_status']
                ?? (is_array($history) && isset($history[0]['status']) ? $history[0]['status'] : null);

            if ($currentStatus) {
                $mappedStatus = $this->shipmentStatusFor($this->mapTrackingStatus((string) $currentStatus));
                $this->applyMappedShipmentState($order, $shipment, $mappedStatus, [
                    'edd' => $track['edd'] ?? $track['expected_delivery_date'] ?? null,
                ]);
            }

            if (is_array($history) && count($history) > 0) {
                foreach ($history as $scan) {
                    if (! is_array($scan)) {
                        continue;
                    }
                    $scanStatus = strtolower((string) ($scan['status'] ?? $scan['event'] ?? 'update'));
                    $eventDate = $this->parseEventDate($scan['event_date'] ?? $scan['ctime'] ?? $scan['timestamp'] ?? null);
                    $location = $scan['city'] ?? $scan['location'] ?? null;
                    $desc = $scan['hub_notes'] ?? $scan['cs_notes'] ?? $scan['desc'] ?? $scan['description'] ?? $scanStatus;

                    ShipmentTrackingEvent::updateOrCreate(
                        [
                            'shipment_id' => $shipment->id,
                            'status' => $scanStatus,
                            'event_date' => $eventDate,
                            'location' => $location !== '' ? $location : null,
                        ],
                        [
                            'description' => is_string($desc) && trim($desc) !== '' ? trim($desc) : ucwords(str_replace('_', ' ', $scanStatus)),
                            'event_date' => $eventDate,
                        ]
                    );
                }
            }

            Log::info('Ekart: Tracking synced', [
                'order' => $order->order_number,
                'tracking_id' => $trackingId,
                'status' => $currentStatus,
            ]);
        }

        return $response;
    }

    // ── Webhook Management (/api/v2/webhook) ──────────────────────────────────
    public function listWebhooks(): array
    {
        $res = $this->request('GET', '/api/v2/webhook');
        $webhooks = array_values(array_filter($res, fn ($v, $k) => is_int($k) && is_array($v), ARRAY_FILTER_USE_BOTH));
        if ($webhooks === [] && isset($res['data']) && is_array($res['data'])) {
            $webhooks = array_values($res['data']);
        }
        $res['webhooks'] = $webhooks;

        return $res;
    }

    /**
     * @param  list<string>  $topics
     */
    public function registerWebhook(string $url, string $secret, array $topics = ['track_updated', 'shipment_created', 'shipment_recreated'], bool $active = true): array
    {
        $len = strlen($secret);
        if ($len < 6 || $len > 30) {
            return [
                'success' => false,
                'message' => 'Ekart requires the webhook secret to be between 6 and 30 characters (current length: '.$len.').',
            ];
        }

        return $this->request('POST', '/api/v2/webhook', [
            'url' => $url,
            'secret' => $secret,
            'topics' => array_values($topics),
            'active' => $active,
        ]);
    }

    // ── Webhook Receiver (track_updated) ──────────────────────────────────────
    public function applyWebhook(array $payload): array
    {
        $trackingId = trim((string) ($payload['id'] ?? $payload['tracking_id'] ?? ''));
        $wbn = trim((string) ($payload['wbn'] ?? $payload['awb'] ?? ''));
        $orderNumber = trim((string) ($payload['orderNumber'] ?? $payload['order_number'] ?? ''));

        $shipment = null;
        if ($trackingId !== '') {
            $shipment = Shipment::with('order')
                ->where('ekart_tracking_id', $trackingId)
                ->orWhere('tracking_number', $trackingId)
                ->latest('id')
                ->first();
        }
        if (! $shipment && $wbn !== '') {
            $shipment = Shipment::with('order')
                ->where('awb_number', $wbn)
                ->latest('id')
                ->first();
        }
        if (! $shipment && $orderNumber !== '') {
            $order = Order::where('order_number', $orderNumber)->first();
            if ($order) {
                $shipment = $order->shipments()->latest('id')->first();
            }
        }

        if (! $shipment || ! $shipment->order) {
            return ['success' => false, 'message' => 'Shipment not found for webhook payload.'];
        }

        $order = $shipment->order;
        $rawStatus = trim((string) ($payload['status'] ?? ''));
        $mappedStatus = $rawStatus !== ''
            ? $this->shipmentStatusFor($this->mapTrackingStatus($rawStatus))
            : null;

        if ($mappedStatus !== null) {
            $this->applyMappedShipmentState($order, $shipment, $mappedStatus, [
                'edd' => $payload['edd'] ?? null,
            ]);

            Log::info('Ekart: Webhook status processed', [
                'order' => $order->order_number,
                'tracking_id' => $trackingId !== '' ? $trackingId : $shipment->ekartId(),
                'raw_status' => $rawStatus,
                'mapped_status' => $mappedStatus,
            ]);
        }

        if ($rawStatus !== '') {
            $eventDate = $this->parseEventDate($payload['ctime'] ?? $payload['event_date'] ?? null);
            $location = trim((string) ($payload['location'] ?? ''));
            $desc = trim((string) ($payload['desc'] ?? $payload['reason'] ?? $rawStatus));

            ShipmentTrackingEvent::updateOrCreate(
                [
                    'shipment_id' => $shipment->id,
                    'status' => strtolower($rawStatus),
                    'event_date' => $eventDate,
                    'location' => $location !== '' ? $location : null,
                ],
                [
                    'description' => $desc !== '' ? $desc : ucwords(str_replace('_', ' ', $rawStatus)),
                    'event_date' => $eventDate,
                ]
            );
        }

        return ['success' => true, 'order' => $order->order_number];
    }

    // ── Status Mapping Helpers ────────────────────────────────────────────────
    public function mapTrackingStatus(string $ekartStatus): string
    {
        $raw = strtolower(trim($ekartStatus));
        $s = trim((string) preg_replace('/[\s\-]+/', '_', $raw), '_');
        $s = (string) preg_replace('/_+/', '_', $s);

        $exact = [
            // Pre-pickup / booked / ready for labels (stays in "Labels Download" tab)
            'placed' => 'packed',
            'order_placed' => 'packed',
            'order_created' => 'packed',
            'created' => 'packed',
            'new' => 'packed',
            'open' => 'packed',
            'booked' => 'packed',
            'shipment_created' => 'packed',
            'shipment_recreated' => 'packed',
            'manifested' => 'packed',
            'manifest_pending' => 'packed',
            'manifest_uploaded' => 'packed',
            'soft_data_uploaded' => 'packed',
            'data_received' => 'packed',
            'info_received' => 'packed',
            'awb_assigned' => 'packed',
            'label_generated' => 'packed',
            'ready_to_ship' => 'packed',
            'ready_for_pickup' => 'packed',
            'awaiting_pickup' => 'packed',
            'pickup_awaited' => 'packed',
            'pickup_pending' => 'packed',
            'pickup_scheduled' => 'packed',
            'pickup_assigned' => 'packed',
            'pickup_requested' => 'packed',
            'pickup_in_progress' => 'packed',
            'out_for_pickup' => 'packed',
            'pickup_failed' => 'packed',
            'pickup_not_done' => 'packed',
            'pickup_not_attempted' => 'packed',
            'pickup_reattempt' => 'packed',
            'pickup_cancelled' => 'packed',
            'not_picked' => 'packed',
            'unpicked' => 'packed',
            'pending' => 'packed',
            'confirmed' => 'packed',
            'processing' => 'packed',
            'packed' => 'packed',

            // Actual pickup / dispatch / transit (moves to "Shipped Orders" tab)
            'picked_up' => 'shipped',
            'picked' => 'shipped',
            'pickup_complete' => 'shipped',
            'pickup_completed' => 'shipped',
            'pickup_done' => 'shipped',
            'pickup_successful' => 'shipped',
            'shipment_picked_up' => 'shipped',
            'shipment_picked' => 'shipped',
            'dispatched' => 'shipped',
            'shipped' => 'shipped',
            'in_transit' => 'shipped',
            'transit' => 'shipped',
            'reached_hub' => 'shipped',
            'arrived_at_hub' => 'shipped',
            'departed_from_hub' => 'shipped',
            'hub_received' => 'shipped',
            'undelivered' => 'shipped',

            // Out for delivery
            'out_for_delivery' => 'out_for_delivery',
            'ofd' => 'out_for_delivery',
            'delivery_attempted' => 'out_for_delivery',

            // Delivered
            'delivered' => 'delivered',

            // RTO / Returns
            'rto' => 'returning',
            'rto_initiated' => 'returning',
            'rto_in_transit' => 'returning',
            'returning' => 'returning',
            'return_initiated' => 'returning',
            'rto_delivered' => 'returned',
            'returned' => 'returned',

            // Terminal / Exceptions
            'cancelled' => 'cancelled',
            'canceled' => 'cancelled',
            'lost' => 'failed',
            'damaged' => 'failed',
            'failed' => 'failed',
        ];

        if (isset($exact[$s])) {
            return $exact[$s];
        }

        if (str_contains($s, 'rto') && str_contains($s, 'deliver')) {
            return 'returned';
        }
        if (str_contains($s, 'rto') || str_contains($s, 'return')) {
            return 'returning';
        }
        if (str_contains($s, 'out_for_delivery')) {
            return 'out_for_delivery';
        }
        if (str_contains($s, 'deliver') && ! str_contains($s, 'un')) {
            return 'delivered';
        }
        if (str_contains($s, 'pickup_cancel') || str_contains($s, 'not_picked') || str_contains($s, 'unpicked')) {
            return 'packed';
        }
        if (str_contains($s, 'cancel')) {
            return 'cancelled';
        }

        // Only actual completed pickup moves to shipped (NOT pickup_scheduled / out_for_pickup / pickup_pending / pickup_failed)
        if (
            str_contains($s, 'picked_up')
            || str_contains($s, 'pickup_complete')
            || str_contains($s, 'pickup_done')
            || str_contains($s, 'pickup_success')
            || str_contains($s, 'shipment_picked')
            || str_contains($s, 'picked')
        ) {
            return 'shipped';
        }

        // Any other pre-pickup / booking / manifest / label status stays in Labels Download
        if (
            str_contains($s, 'pickup')
            || str_contains($s, 'manifest')
            || str_contains($s, 'booked')
            || str_contains($s, 'created')
            || str_contains($s, 'label')
            || str_contains($s, 'awb')
            || str_contains($s, 'ready_to_ship')
            || str_contains($s, 'soft_data')
            || str_contains($s, 'info_received')
            || str_contains($s, 'placed')
            || str_contains($s, 'pending')
            || str_contains($s, 'packed')
            || str_contains($s, 'confirmed')
            || str_contains($s, 'processing')
            || str_contains($s, 'open')
        ) {
            return 'packed';
        }

        if (str_contains($s, 'in_transit') || str_contains($s, 'transit') || str_contains($s, 'dispatch') || str_contains($s, 'shipped') || str_contains($s, 'hub')) {
            return 'shipped';
        }

        // Safe default: keep newly booked / unrecognized pre-pickup statuses in Labels Download
        return 'packed';
    }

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

    protected function orderStatusForMapped(string $mappedStatus): ?string
    {
        return match ($mappedStatus) {
            'packed' => 'packed',
            'shipped' => 'shipped',
            'out_for_delivery' => 'out_for_delivery',
            'delivered' => 'delivered',
            'cancelled' => 'cancelled',
            default => null,
        };
    }

    protected function applyMappedShipmentState(Order $order, Shipment $shipment, string $mappedStatus, array $meta = []): void
    {
        $updates = [];
        $forward = $this->canTransitionShipment((string) $shipment->status, $mappedStatus);

        if ($forward) {
            $updates['status'] = $mappedStatus;
            if ($mappedStatus === 'delivered' && ! $shipment->delivered_at) {
                $updates['delivered_at'] = now();
            }
            if ($mappedStatus === 'shipped' && ! $shipment->shipped_at) {
                $updates['shipped_at'] = now();
            }
        }

        if (! empty($meta['edd'])) {
            $edd = $this->parseEventDate($meta['edd']);
            if ($edd) {
                $updates['estimated_delivery'] = $edd;
            }
        }

        $carrierUrl = self::resolveCarrierTrackingUrl($shipment->courier, $shipment->ekartId());
        if ($carrierUrl && empty($shipment->tracking_url)) {
            $updates['tracking_url'] = $carrierUrl;
        }

        if ($updates !== []) {
            $shipment->update($updates);
        }

        $order->update(['tracking_url' => $order->trackingUrl()]);

        if ($forward) {
            $orderStatus = $this->orderStatusForMapped($mappedStatus);
            if ($orderStatus !== null && $this->syncOrderStatus($order, $orderStatus)) {
                $this->notifyOrderStatus($order, $orderStatus);
            }
        }
    }

    protected function syncOrderStatus(Order $order, string $newStatus): bool
    {
        if ($order->order_status === $newStatus) {
            return false;
        }

        if (in_array($order->order_status, ['cancelled', 'delivered'], true)) {
            return false;
        }

        try {
            app(OrderService::class)->updateOrderStatus($order, $newStatus, 'Updated via Ekart Logistics');

            return true;
        } catch (\Throwable $e) {
            Log::warning('Ekart: Order status sync failed', [
                'order' => $order->order_number,
                'target_status' => $newStatus,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    protected function notifyOrderStatus(Order $order, string $status): void
    {
        try {
            $fresh = $order->fresh(['user', 'shipments']);
            if ($fresh && $fresh->user) {
                app(NotificationService::class)->orderStatusChanged($fresh, $status);
            }
        } catch (\Throwable $e) {
            Log::warning('Ekart: Customer notification failed', [
                'order' => $order->order_number,
                'status' => $status,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function parseEventDate(mixed $value): Carbon
    {
        if ($value === null || $value === '') {
            return now();
        }

        if (is_numeric($value)) {
            $num = (float) $value;
            // Ekart sends epoch timestamps in milliseconds (13 digits)
            if ($num > 1_000_000_000_000) {
                return Carbon::createFromTimestampMs((int) $num);
            }

            return Carbon::createFromTimestamp((int) $num);
        }

        try {
            return Carbon::parse((string) $value);
        } catch (\Throwable) {
            return now();
        }
    }

    public static function resolveCarrierTrackingUrl(?string $courier, ?string $trackingId): ?string
    {
        $id = trim((string) $trackingId);
        if ($id === '') {
            return null;
        }

        return 'https://ekartlogistics.com/ekartlogistics-web/track/'.rawurlencode($id);
    }
}
