<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FastCheckoutDropoff;
use App\Services\ShiprocketCheckoutService;
use App\Services\WhatsAppOtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FastCheckoutController extends Controller
{
    public function __construct(
        protected ShiprocketCheckoutService $fastCheckout,
    ) {}

    public function ping(Request $request): JsonResponse
    {
        $result = $this->fastCheckout->pingConnection(
            $request->query('api_key') ? (string) $request->query('api_key') : null,
            $request->query('api_secret') ? (string) $request->query('api_secret') : null,
            $request->query('environment') ? (string) $request->query('environment') : null,
        );

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    public function syncCatalog(): JsonResponse
    {
        try {
            $summary = $this->fastCheckout->syncAllCatalog();

            return response()->json([
                'success' => true,
                'message' => "Synced {$summary['products']} products and {$summary['collections']} collections to Shiprocket Fast Checkout"
                    .($summary['failed'] > 0 ? " ({$summary['failed']} failed)." : '.'),
                'summary' => $summary,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function dropoffs(Request $request): View
    {
        $statusFilter = (string) $request->input('status', 'all');
        $reasonFilter = trim((string) $request->input('reason', ''));
        $search = trim((string) $request->input('q', ''));

        $base = FastCheckoutDropoff::query();

        $totalDropoffs = (clone $base)->count();
        $unrecoveredCount = (clone $base)->where('is_recovered', false)->count();
        $recoveredCount = (clone $base)->where('is_recovered', true)->count();
        $unrecoveredValue = round((float) (clone $base)->where('is_recovered', false)->sum('cart_total'), 2);

        $reasonBreakdown = FastCheckoutDropoff::query()
            ->select(
                DB::raw("COALESCE(NULLIF(TRIM(dropoff_reason), ''), 'Not specified') as reason_label"),
                DB::raw('COUNT(*) as total'),
                DB::raw('COALESCE(SUM(cart_total), 0) as total_value')
            )
            ->groupBy('reason_label')
            ->orderByDesc('total')
            ->limit(12)
            ->get();

        $dropoffs = FastCheckoutDropoff::query()
            ->with(['user', 'order'])
            ->when($statusFilter === 'unrecovered', fn ($q) => $q->where('is_recovered', false))
            ->when($statusFilter === 'recovered', fn ($q) => $q->where('is_recovered', true))
            ->when($reasonFilter !== '', function ($q) use ($reasonFilter) {
                if ($reasonFilter === 'Not specified') {
                    $q->where(fn ($sub) => $sub->whereNull('dropoff_reason')->orWhere('dropoff_reason', ''));
                } else {
                    $q->where('dropoff_reason', $reasonFilter);
                }
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%")
                        ->orWhere('customer_email', 'like', "%{$search}%")
                        ->orWhere('dropoff_reason', 'like', "%{$search}%")
                        ->orWhere('fastrr_cart_id', 'like', "%{$search}%")
                        ->orWhere('fastrr_order_id', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('created_at', '>=', $request->input('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('created_at', '<=', $request->input('date_to')))
            ->latest('dropped_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.orders.dropoffs', compact(
            'dropoffs',
            'totalDropoffs',
            'unrecoveredCount',
            'recoveredCount',
            'unrecoveredValue',
            'reasonBreakdown',
            'statusFilter',
            'reasonFilter',
            'search',
        ));
    }

    public function sendRecovery(FastCheckoutDropoff $dropoff, WhatsAppOtpService $whatsapp): RedirectResponse
    {
        $phone = trim((string) ($dropoff->customer_phone ?? ''));
        if ($phone === '') {
            return redirect()->back()->with('error', 'No customer phone number was captured for this drop-off.');
        }

        $items = is_array($dropoff->items) ? $dropoff->items : [];
        $firstItem = $items[0] ?? [];
        $productName = (string) ($firstItem['name'] ?? 'your Vanriti selection');
        $imageUrl = ! empty($firstItem['image_url']) ? (string) $firstItem['image_url'] : null;
        $resumeUrl = $dropoff->checkout_url ?: route('cart.index');
        $ref = $dropoff->fastrr_cart_id ?: ($dropoff->fastrr_order_id ?: 'FC-'.$dropoff->id);

        $res = $whatsapp->sendAbandonedCheckoutRecovery(
            phone: $phone,
            name: (string) ($dropoff->customer_name ?: 'Customer'),
            orderNumber: $ref,
            totalAmount: format_price((float) $dropoff->cart_total),
            checkoutUrl: $resumeUrl,
            productName: $productName,
            imageUrl: $imageUrl,
        );

        if (($res['result'] ?? '0') === '1') {
            $dropoff->update(['whatsapp_recovery_sent_at' => now()]);

            return redirect()->back()->with('success', "WhatsApp recovery message sent to {$phone}.");
        }

        return redirect()->back()->with('error', $res['message'] ?? 'Failed to send WhatsApp recovery message.');
    }

    public function destroyDropoff(FastCheckoutDropoff $dropoff): RedirectResponse
    {
        $dropoff->delete();

        return redirect()->back()->with('success', 'Drop-off record removed.');
    }
}
