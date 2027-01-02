<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Services\EkartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class EkartController extends Controller
{
    public function __construct(protected EkartService $ekart) {}

    // ── Create Forward Shipment ───────────────────────────────────────────────
    public function pushOrder(Order $order): RedirectResponse
    {
        try {
            $res = $this->ekart->createShipment($order);

            if (($res['success'] ?? false) && ! empty($res['tracking_id'])) {
                $msg = ! empty($res['idempotent'])
                    ? 'Order already booked in Ekart. Tracking ID: '.$res['tracking_id']
                    : 'Shipment booked in Ekart! Tracking ID: '.$res['tracking_id'].(! empty($res['vendor']) ? ' ('.$res['vendor'].')' : '').' — moved to Labels Download.';

                return back()->with('success', $msg);
            }

            return back()->with('error', 'Ekart Error: '.$this->ekart->errorMessage($res));
        } catch (\Throwable $e) {
            return back()->with('error', 'Ekart: '.$e->getMessage());
        }
    }

    // ── Cancel Shipment ───────────────────────────────────────────────────────
    public function cancelShipment(Order $order): RedirectResponse
    {
        try {
            $res = $this->ekart->cancelShipment($order);

            if ($res['success'] ?? false) {
                return back()->with('success', 'Shipment cancelled in Ekart.');
            }

            return back()->with('error', 'Ekart Error: '.$this->ekart->errorMessage($res));
        } catch (\Throwable $e) {
            return back()->with('error', 'Ekart: '.$e->getMessage());
        }
    }

    // ── Single Order Label PDF ────────────────────────────────────────────────
    public function getLabel(Order $order): Response|RedirectResponse
    {
        try {
            $shipment = $order->shipments()->latest('id')->first();
            $trackingId = $shipment?->ekartId();

            if (! $trackingId) {
                return back()->with('error', 'No Ekart tracking ID found. Push the order to Ekart first.');
            }

            $res = $this->ekart->downloadLabels([(string) $trackingId]);

            if (! empty($res['binary'])) {
                return response($res['binary'], 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'attachment; filename="ekart-label-'.$trackingId.'.pdf"',
                ]);
            }

            return back()->with('error', 'Ekart Label Error: '.$this->ekart->errorMessage($res));
        } catch (\Throwable $e) {
            return back()->with('error', 'Ekart: '.$e->getMessage());
        }
    }

    // ── Single Order Manifest PDF ─────────────────────────────────────────────
    public function getManifest(Order $order): Response|RedirectResponse
    {
        try {
            $shipment = $order->shipments()->latest('id')->first();
            $trackingId = $shipment?->ekartId();

            if (! $trackingId) {
                return back()->with('error', 'No Ekart tracking ID found. Push the order to Ekart first.');
            }

            $res = $this->ekart->generateManifest([(string) $trackingId]);

            if (! empty($res['binary'])) {
                return response($res['binary'], 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'attachment; filename="ekart-manifest-'.$trackingId.'.pdf"',
                ]);
            }

            return back()->with('error', 'Ekart Manifest Error: '.$this->ekart->errorMessage($res));
        } catch (\Throwable $e) {
            return back()->with('error', 'Ekart: '.$e->getMessage());
        }
    }

    // ── Sync Tracking ─────────────────────────────────────────────────────────
    public function syncTracking(Order $order): RedirectResponse
    {
        try {
            $res = $this->ekart->syncTracking($order);

            if ($res['success'] ?? false) {
                $track = isset($res['track']) && is_array($res['track']) ? $res['track'] : $res;
                $history = $track['history'] ?? $res['history'] ?? [];
                $status = $track['status']
                    ?? $track['current_status']
                    ?? (is_array($history) && isset($history[0]['status']) ? $history[0]['status'] : 'Synced');

                return back()->with('success', "Ekart tracking synced! Current status: {$status}");
            }

            return back()->with('error', 'Ekart Error: '.$this->ekart->errorMessage($res));
        } catch (\Throwable $e) {
            return back()->with('error', 'Ekart: '.$e->getMessage());
        }
    }

    // ── Bulk Push Orders ──────────────────────────────────────────────────────
    public function bulkPush(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order_ids' => 'required|array|min:1',
            'order_ids.*' => 'integer|exists:orders,id',
        ]);

        $orders = Order::whereKey($data['order_ids'])->get();
        $ok = 0;
        $fail = 0;
        $errors = [];

        foreach ($orders as $order) {
            try {
                $res = $this->ekart->createShipment($order);
                if ($res['success'] ?? false) {
                    $ok++;
                } else {
                    $fail++;
                    $errors[] = $order->order_number.': '.$this->ekart->errorMessage($res);
                }
            } catch (\Throwable $e) {
                $fail++;
                $errors[] = $order->order_number.': '.$e->getMessage();
            }
        }

        if ($fail === 0) {
            return back()->with('success', "{$ok} order(s) booked in Ekart and moved to Labels Download.");
        }

        $details = $errors !== [] ? ' '.implode(' | ', array_slice($errors, 0, 5)) : '';

        return back()->with(
            $ok === 0 ? 'error' : 'warning',
            "{$ok} order(s) booked in Ekart, {$fail} failed.{$details}"
        );
    }

    // ── Bulk Labels PDF (single combined PDF from Ekart API) ──────────────────
    public function bulkLabels(Request $request): Response|JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'order_ids' => 'required|array|min:1',
            'order_ids.*' => 'integer|exists:orders,id',
        ]);

        $orders = Order::with('shipments')->whereKey($data['order_ids'])->get();
        $ids = $orders
            ->map(fn (Order $o) => $o->shipments()->latest('id')->first()?->ekartId())
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'No Ekart tracking IDs found for selected orders.'], 422);
            }

            return back()->with('error', 'No Ekart tracking IDs found for selected orders.');
        }

        $res = $this->ekart->downloadLabels($ids);

        if (! empty($res['binary'])) {
            return response($res['binary'], 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="ekart-labels-'.now()->format('Y-m-d-Hi').'.pdf"',
            ]);
        }

        $msg = 'Ekart Label Error: '.$this->ekart->errorMessage($res);
        if ($request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $msg], 422);
        }

        return back()->with('error', $msg);
    }

    // ── Bulk Manifest PDF ─────────────────────────────────────────────────────
    public function bulkManifest(Request $request): Response|JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'order_ids' => 'required|array|min:1',
            'order_ids.*' => 'integer|exists:orders,id',
        ]);

        $orders = Order::with('shipments')->whereKey($data['order_ids'])->get();
        $ids = $orders
            ->map(fn (Order $o) => $o->shipments()->latest('id')->first()?->ekartId())
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'No Ekart tracking IDs found for selected orders.'], 422);
            }

            return back()->with('error', 'No Ekart tracking IDs found for selected orders.');
        }

        $res = $this->ekart->generateManifest($ids);

        if (! empty($res['binary'])) {
            return response($res['binary'], 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="ekart-manifest-'.now()->format('Y-m-d-Hi').'.pdf"',
            ]);
        }

        $msg = 'Ekart Manifest Error: '.$this->ekart->errorMessage($res);
        if ($request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $msg], 422);
        }

        return back()->with('error', $msg);
    }

    // ── Reverse Return Pickup ─────────────────────────────────────────────────
    public function pushReturnOrder(ReturnRequest $returnRequest): RedirectResponse
    {
        try {
            $res = $this->ekart->createReverseShipment($returnRequest);

            if (($res['success'] ?? false) && ! empty($res['tracking_id'])) {
                return back()->with('success', 'Reverse pickup booked in Ekart! Tracking ID: '.$res['tracking_id']);
            }

            return back()->with('error', 'Ekart Error: '.$this->ekart->errorMessage($res));
        } catch (\Throwable $e) {
            return back()->with('error', 'Ekart: '.$e->getMessage());
        }
    }

    // ── Admin Utilities (AJAX) ────────────────────────────────────────────────
    public function ping(Request $request): JsonResponse
    {
        $creds = array_filter([
            'client_id' => $request->input('client_id'),
            'username' => $request->input('username'),
            'password' => $request->input('password'),
        ], fn ($v) => is_string($v) && trim($v) !== '');

        return response()->json($this->ekart->ping($creds));
    }

    public function addresses(Request $request): JsonResponse
    {
        $creds = array_filter([
            'client_id' => $request->input('client_id'),
            'username' => $request->input('username'),
            'password' => $request->input('password'),
        ], fn ($v) => is_string($v) && trim($v) !== '');

        return response()->json($this->ekart->listAddresses($creds));
    }

    public function serviceability(Request $request): JsonResponse
    {
        $request->validate(['pincode' => 'required|digits:6']);

        return response()->json($this->ekart->checkServiceability((string) $request->input('pincode')));
    }

    public function webhooks(): JsonResponse
    {
        return response()->json($this->ekart->listWebhooks());
    }

    public function registerWebhook(Request $request): JsonResponse
    {
        $secret = trim((string) secret_setting('ekart_webhook_secret', ''));
        if ($secret === '') {
            return response()->json([
                'success' => false,
                'message' => 'Please enter and save an Ekart Webhook Secret (6–30 characters) first.',
            ], 422);
        }

        $callbackUrl = rtrim((string) ($request->input('url') ?: config('app.url') ?: url('/')), '/').'/ekart/webhook';
        $callbackUrl .= '?token='.urlencode($secret);

        if (! str_starts_with(strtolower($callbackUrl), 'https://')) {
            return response()->json([
                'success' => false,
                'message' => 'Ekart requires a live HTTPS webhook URL (got: '.$callbackUrl.').',
            ], 422);
        }

        $topics = ['track_updated', 'shipment_created', 'shipment_recreated'];
        $res = $this->ekart->registerWebhook($callbackUrl, $secret, $topics, true);

        if ($res['success'] ?? false) {
            return response()->json([
                'success' => true,
                'message' => 'Webhook registered in Ekart successfully!',
                'webhook' => $res,
                'url' => $callbackUrl,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $this->ekart->errorMessage($res),
            'raw' => $res,
        ], 422);
    }
}
