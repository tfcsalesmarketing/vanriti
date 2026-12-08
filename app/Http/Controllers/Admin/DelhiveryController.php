<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Services\DelhiveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DelhiveryController extends Controller
{
    public function __construct(protected DelhiveryService $delhivery) {}

    // ── Manifest / Push Order ─────────────────────────────────────────────────
    public function pushOrder(Order $order): RedirectResponse
    {
        try {
            $response = $this->delhivery->pushOrder($order);

            if (($response['result'] ?? '0') === '1') {
                $waybill = $response['data']['waybill']
                    ?? $response['packages'][0]['waybill']
                    ?? $order->shipments()->latest('id')->first()?->awb_number
                    ?? 'N/A';

                return back()->with('success', 'Order manifested in Delhivery One! AWB: '.$waybill);
            }

            return back()->with('error', 'Delhivery One Error: '.$this->delhivery->errorMessage($response));
        } catch (\Throwable $e) {
            return back()->with('error', 'Delhivery One: '.$e->getMessage());
        }
    }

    // ── Schedule Pickup ───────────────────────────────────────────────────────
    public function schedulePickup(Order $order): RedirectResponse
    {
        try {
            $response = $this->delhivery->schedulePickup($order);

            if (($response['result'] ?? '0') === '1') {
                $pickupId = $response['pickup_id'] ?? $order->shipments()->latest('id')->first()?->delhivery_pickup_id ?? 'Scheduled';

                return back()->with('success', 'Pickup scheduled with Delhivery! Pickup ID: '.$pickupId);
            }

            return back()->with('error', 'Delhivery One Error: '.$this->delhivery->errorMessage($response));
        } catch (\Throwable $e) {
            return back()->with('error', 'Delhivery One: '.$e->getMessage());
        }
    }

    // ── Cancel Shipment ───────────────────────────────────────────────────────
    public function cancelShipment(Order $order): RedirectResponse
    {
        try {
            $response = $this->delhivery->cancelOrder($order);

            if (($response['result'] ?? '0') === '1') {
                return back()->with('success', 'Shipment cancelled in Delhivery One.');
            }

            return back()->with('error', 'Delhivery One Error: '.$this->delhivery->errorMessage($response));
        } catch (\Throwable $e) {
            return back()->with('error', 'Delhivery One: '.$e->getMessage());
        }
    }

    // ── Download Label (PDF) ──────────────────────────────────────────────────
    public function getLabel(Order $order): Response|RedirectResponse
    {
        try {
            $shipment = $order->shipments()->latest('id')->first();

            if (! $shipment?->awb_number) {
                return back()->with('error', 'No AWB / Waybill found. Please manifest the order in Delhivery first.');
            }

            $response = $this->delhivery->getLabel($shipment->awb_number, '4R', $order);

            if (($response['result'] ?? '0') !== '1' || empty($response['pdf_binary'])) {
                return back()->with('error', 'Delhivery One Error: '.$this->delhivery->errorMessage($response));
            }

            if (in_array($order->order_status, ['pending', 'confirmed', 'processing'], true)) {
                $order->refresh()->load('user');

                if ($order->user) {
                    app(\App\Services\NotificationService::class)->orderStatusChanged($order, 'packed');
                }
            }

            return response($response['pdf_binary'], 200)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment; filename="delhivery-label-'.$shipment->awb_number.'.pdf"');
        } catch (\Throwable $e) {
            return back()->with('error', 'Delhivery One: '.$e->getMessage());
        }
    }

    // ── Sync Tracking ─────────────────────────────────────────────────────────
    public function syncTracking(Order $order): RedirectResponse
    {
        try {
            $response = $this->delhivery->syncTracking($order);

            if (($response['result'] ?? '0') === '1') {
                $status = $response['data']['current_status'] ?? 'Updated';

                return back()->with('success', "Tracking synced with Delhivery! Current status: {$status}");
            }

            return back()->with('error', 'Delhivery One Error: '.$this->delhivery->errorMessage($response));
        } catch (\Throwable $e) {
            return back()->with('error', 'Delhivery One: '.$e->getMessage());
        }
    }

    // ── Bulk Manifest / Push ──────────────────────────────────────────────────
    public function bulkPush(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order_ids' => 'required|array|min:1',
            'order_ids.*' => 'integer|exists:orders,id',
        ]);

        $orders = Order::whereKey($data['order_ids'])->get();

        [$succeeded, $failed, $errors] = $this->runBulk(
            $orders,
            fn (Order $order) => $this->delhivery->pushOrder($order)
        );

        return $this->bulkRedirect($succeeded, $failed, $errors, 'manifested in Delhivery One');
    }

    // ── Bulk Schedule Pickup ──────────────────────────────────────────────────
    public function bulkSchedulePickup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order_ids' => 'required|array|min:1',
            'order_ids.*' => 'integer|exists:orders,id',
        ]);

        $orders = Order::with('shipments')->whereKey($data['order_ids'])->get();

        [$succeeded, $failed, $errors] = $this->runBulk(
            $orders,
            function (Order $order) {
                $shipment = $order->shipments()->latest('id')->first();

                if (! $shipment?->isPushedToDelhivery()) {
                    throw new \RuntimeException('Order has not been manifested in Delhivery One.');
                }
                if (! $shipment->hasAwb()) {
                    throw new \RuntimeException('No AWB / Waybill assigned yet.');
                }

                return $this->delhivery->schedulePickup($order);
            }
        );

        return $this->bulkRedirect($succeeded, $failed, $errors, 'pickup scheduled');
    }

    // ── Bulk Download Labels (ZIP of PDFs) ────────────────────────────────────
    public function bulkLabels(Request $request): Response|JsonResponse|BinaryFileResponse|RedirectResponse
    {
        $data = $request->validate([
            'order_ids' => 'required|array|min:1',
            'order_ids.*' => 'integer|exists:orders,id',
        ]);

        $orders = Order::with(['shipments', 'items'])->whereKey($data['order_ids'])->get();

        $labels = [];

        foreach ($orders as $order) {
            $shipment = $order->shipments()->latest('id')->first();

            if (! $shipment?->awb_number) {
                continue;
            }

            try {
                $response = $this->delhivery->getLabel($shipment->awb_number, '4R', $order);

                if (($response['result'] ?? '0') !== '1' || empty($response['pdf_binary'])) {
                    continue;
                }

                $labels[$order->order_number.'-'.$shipment->awb_number.'.pdf'] = $response['pdf_binary'];
            } catch (\Throwable $e) {
                //
            }
        }

        if ($labels === []) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'No labels were available for the selected orders.'], 422);
            }

            return back()->with('error', 'No labels were available for the selected orders.');
        }

        if (! class_exists(\ZipArchive::class)) {
            $first = array_key_first($labels);

            return response($labels[$first], 200)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment; filename="label-'.$first.'"');
        }

        $dir = storage_path('app/private');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $tmp = $dir.DIRECTORY_SEPARATOR.'dlv_labels_'.\Illuminate\Support\Str::uuid().'.zip';

        $zip = new \ZipArchive;
        if ($zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Unable to create temporary ZIP archive for labels.');
        }

        foreach ($labels as $name => $content) {
            $zip->addFromString($name, $content);
        }

        $zip->close();

        $zipContent = file_get_contents($tmp);
        @unlink($tmp);

        return response((string) $zipContent, 200)
            ->header('Content-Type', 'application/zip')
            ->header('Content-Disposition', 'attachment; filename="delhivery-labels-'.now()->format('Y-m-d-Hi').'.zip"');
    }

    /**
     * @return array{0: int, 1: int, 2: array<int, string>}
     */
    protected function runBulk(iterable $orders, callable $action): array
    {
        $succeeded = 0;
        $failed = 0;
        $errors = [];

        foreach ($orders as $order) {
            try {
                $response = $action($order);

                if (($response['result'] ?? '0') === '1') {
                    $succeeded++;
                } else {
                    $failed++;
                    $errors[] = $order->order_number.': '.$this->delhivery->errorMessage($response);
                }
            } catch (\Throwable $e) {
                $failed++;
                $errors[] = $order->order_number.': '.$e->getMessage();
            }
        }

        return [$succeeded, $failed, $errors];
    }

    protected function bulkRedirect(int $succeeded, int $failed, array $errors, string $action): RedirectResponse
    {
        if ($failed === 0) {
            return back()->with('success', "{$succeeded} order(s) {$action} successfully.");
        }

        $details = $errors !== [] ? ' '.implode(' | ', array_slice($errors, 0, 5)) : '';

        return back()->with(
            $succeeded === 0 ? 'error' : 'warning',
            "{$succeeded} order(s) {$action}, {$failed} failed.{$details}"
        );
    }

    // ── Push Reverse Pickup (RVP) ─────────────────────────────────────────────
    public function pushReturnOrder(Request $request, ReturnRequest $returnRequest): RedirectResponse
    {
        $data = $request->validate([
            'return_reason' => 'required|string|max:255',
        ]);

        try {
            $response = $this->delhivery->pushReturnOrder($returnRequest, $data['return_reason']);

            if (($response['result'] ?? '0') === '1') {
                return back()->with('success', 'Reverse pickup manifested in Delhivery One! Waybill: '.($response['data']['waybill'] ?? 'N/A'));
            }

            return back()->with('error', 'Delhivery One Error: '.$this->delhivery->errorMessage($response));
        } catch (\Throwable $e) {
            return back()->with('error', 'Delhivery One: '.$e->getMessage());
        }
    }

    // ── Check Pincode Serviceability ──────────────────────────────────────────
    public function serviceability(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pincode' => 'required|digits:6',
        ]);

        try {
            return response()->json($this->delhivery->checkServiceability($data['pincode']));
        } catch (\Throwable $e) {
            return response()->json(['result' => '0', 'message' => $e->getMessage()]);
        }
    }

    // ── Freight / Rate Calculator ─────────────────────────────────────────────
    public function rates(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pickup_pincode' => 'required|digits:6',
            'delivery_pincode' => 'required|digits:6',
            'payment_type' => 'required|in:Pre-paid,PREPAID,COD',
            'weight' => 'required|numeric|min:1',
            'mode' => 'nullable|in:S,E',
        ]);

        try {
            $pt = strtoupper($data['payment_type']) === 'COD' ? 'COD' : 'Pre-paid';

            $response = $this->delhivery->getRates([
                'o_pin' => (int) $data['pickup_pincode'],
                'd_pin' => (int) $data['delivery_pincode'],
                'pt' => $pt,
                'cgm' => (int) $data['weight'],
                'md' => $data['mode'] ?? 'S',
                'ss' => 'Delivered',
            ]);

            return response()->json($response);
        } catch (\Throwable $e) {
            return response()->json(['result' => '0', 'message' => $e->getMessage()]);
        }
    }

    // ── Ping / Test Connection ────────────────────────────────────────────────
    public function ping(Request $request): JsonResponse
    {
        try {
            $token = $request->query('api_token') ?: $request->input('api_token');
            $env = $request->query('environment') ?: $request->input('environment');

            $response = $this->delhivery->ping($token, $env);

            return response()->json($response);
        } catch (\Throwable $e) {
            return response()->json(['result' => '0', 'message' => $e->getMessage()]);
        }
    }
}
