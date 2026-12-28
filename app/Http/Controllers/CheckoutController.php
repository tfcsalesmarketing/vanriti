<?php

namespace App\Http\Controllers;

// use App\Jobs\PushOrderToDelhivery;
use App\Jobs\PushOrderToShipMojo;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Analytics\ConversionService;
use App\Services\Analytics\EcommerceDataService;
use App\Services\Analytics\MetaCapiService;
use App\Services\CartService;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\Payments\PaymentService;
use App\Services\Payments\RazorpayGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $cartService,
        protected OrderService $orderService,
        protected PaymentService $paymentService,
        protected EcommerceDataService $ecommerceDataService,
        protected ConversionService $conversionService,
        protected MetaCapiService $metaCapiService,
    ) {}

    public function verify(Request $request): RedirectResponse
    {
        $orderId = $request->input('order_id');
        $order = $orderId ? Order::find($orderId) : null;

        if (! $order || $order->user_id !== auth('web')->id()) {
            abort(403);
        }

        if ($order->payment_method !== 'razorpay') {
            abort(422);
        }

        try {
            $request->validate([
                'razorpay_order_id' => 'required|string',
                'razorpay_payment_id' => 'required|string',
                'razorpay_signature' => 'required|string',
            ]);

            $payment = $order->payments()->latest()->first();

            if (! $payment) {
                return redirect()->route('checkout.failed', $order);
            }

            $gateway = new RazorpayGateway;

            if ($gateway->verify($payment, $request->all())) {
                $captured = $gateway->fetchPayment($request->input('razorpay_payment_id'));

                if ($captured !== null && ($captured['id'] ?? null) === $request->input('razorpay_payment_id')) {
                    if (($captured['status'] ?? '') !== 'captured') {
                        $this->failRazorpayCheckout($order, $payment, 'Payment was not captured by the gateway.');

                        return redirect()->route('checkout.failed', $order);
                    }

                    $expectedPaisa = (int) round((float) $order->amount_due * 100);
                    if ((int) ($captured['amount'] ?? 0) !== $expectedPaisa) {
                        $this->failRazorpayCheckout($order, $payment, 'Captured amount does not match the order total.');

                        return redirect()->route('checkout.failed', $order);
                    }
                }

                $this->paymentService->markPaid($payment);

                $payment->forceFill([
                    'gateway_response' => array_merge((array) $payment->gateway_response, [
                        'webhook_payment_id' => $request->input('razorpay_payment_id'),
                    ]),
                ])->save();

                $this->cartService->clear();
                $this->forgetInFlightRazorpayOrder($order);

                if ((bool) setting('shipmojo_auto_push', false)) {
                    PushOrderToShipMojo::dispatch($order);
                }
                // Delhivery One (paused)
                // if ((bool) setting('delhivery_auto_push', false)) {
                //     PushOrderToDelhivery::dispatch($order);
                // }

                $this->conversionService->recordPurchase($order->refresh());
                $this->conversionService->recordOpenAiOrderCreated($order->refresh());

                $this->dispatchMetaCapiPurchase($order, $request);
                $this->dispatchOpenAiCapiOrder($order, $request);

                $this->notifyCustomer($order, 'paymentSuccessful');

                return redirect()->route('checkout.success', $order);
            }

            $this->failRazorpayCheckout($order, $payment, 'Signature verification failed.');

            return redirect()->route('checkout.failed', $order);
        } catch (\Throwable $e) {
            Log::error('Payment verification error', ['error' => $e->getMessage()]);

            $order = $orderId ? Order::find($orderId) : null;

            return $order
                ? redirect()->route('checkout.pending', $order)
                : redirect()->route('home');
        }
    }

    protected function forgetInFlightRazorpayOrder(Order $order): void
    {
        if (session('razorpay_inflight.order_id') === $order->id) {
            session()->forget('razorpay_inflight');
        }
    }

    protected function failRazorpayCheckout(Order $order, Payment $payment, string $reason): void
    {
        $this->paymentService->markFailed($payment, $reason);

        try {
            if ($order->fresh()->isCancellable()) {
                $this->orderService->cancelOrder($order, 'Payment was not completed; stock restored.');
            }
        } catch (\Throwable $e) {
            Log::warning('Could not cancel a failed Razorpay checkout.', [
                'order' => $order->order_number,
                'error' => $e->getMessage(),
            ]);
        }

        $this->forgetInFlightRazorpayOrder($order);

        $this->notifyCustomer($order, 'paymentFailed');
    }

    public function success(Order $order): View
    {
        abort_if($order->user_id !== auth('web')->id(), 403);

        return $this->renderSuccessView($order);
    }

    public function renderSuccessView(Order $order): View
    {
        $order->load(['items', 'payments', 'shipments.trackingEvents']);

        $shippingInfoPayload = null;
        $paymentInfoPayload = null;

        if ($order->payment_method === 'cod') {
            $shippingInfoPayload = $this->ecommerceDataService->addShippingInfo($order);
            $paymentInfoPayload = $this->ecommerceDataService->addPaymentInfo($order, 'cod');
        }

        $purchasePayload = $this->ecommerceDataService->purchaseEligible($order)
            ? $this->ecommerceDataService->purchase($order)
            : null;

        $metaEventId = (setting('meta_pixel_id') && $this->ecommerceDataService->purchaseEligible($order))
            ? $this->metaCapiService->eventId($order)
            : null;

        $openAiPixelId = trim((string) (setting('openai_pixel_id') ?: config('openai_ads.pixel_id', '')));
        $openAiEventPayload = null;
        $openAiEventId = null;

        if ($openAiPixelId !== '' && $this->ecommerceDataService->purchaseEligible($order)) {
            $openAiLedger = \App\Models\AnalyticsConversion::query()
                ->where('event_type', 'order_created')
                ->where('order_number', $order->order_number)
                ->first();

            if ($openAiLedger && $openAiLedger->openai_browser_rendered_at === null) {
                $openAiLedger->update(['openai_browser_rendered_at' => now()]);
                $openAiService = app(\App\Services\Analytics\OpenAiCapiService::class);
                $openAiEventId = $openAiService->eventId($order);
                $openAiEventPayload = app(\App\Services\Analytics\OpenAiEcommercePayloadService::class)->orderCreated($order);
            }
        }

        return view('storefront.checkout.success', compact(
            'order', 'shippingInfoPayload', 'paymentInfoPayload', 'purchasePayload', 'metaEventId',
            'openAiPixelId', 'openAiEventPayload', 'openAiEventId'
        ));
    }

    protected function dispatchOpenAiCapiOrder(Order $order, Request $request): void
    {
        $openai = app(\App\Services\Analytics\OpenAiCapiService::class);
        if (! $openai->isConfigured()) {
            return;
        }

        \App\Jobs\SendOpenAiCapiOrder::dispatch(
            $order,
            $order->oppref ?? $request->query('oppref'),
            $request->cookies->get('__obref'),
            app(\App\Consent\ConsentService::class)->resolve()->allows(\App\Consent\Enums\ConsentCategory::Advertising)
        );
    }

    protected function dispatchMetaCapiPurchase(Order $order, Request $request): void
    {
        $context = [
            'event_source_url' => route('checkout.success', $order),
            'client_ip_address' => $request->ip(),
            'client_user_agent' => $request->userAgent(),
            'fbp' => $request->cookies->get('_fbp'),
            'fbc' => $request->cookies->get('_fbc'),
        ];

        $testEventCode = trim((string) setting('meta_test_event_code', ''));
        if ($testEventCode !== '') {
            $context['test_event_code'] = $testEventCode;
        }

        $this->metaCapiService->deliver($order, $context);
    }

    public function failed(Order $order): View
    {
        abort_if($order->user_id !== auth('web')->id(), 403);

        $order->load(['items', 'payments']);

        return view('storefront.checkout.failed', compact('order'));
    }

    public function pending(Order $order, Request $request): View
    {
        abort_if($order->user_id !== auth('web')->id(), 403);

        if ($request->boolean('dismissed') && $order->order_status === 'pending' && in_array($order->payment_status, ['pending', 'processing'], true)) {
            $payment = $order->payments()->latest()->first();
            if ($payment && in_array($payment->status, ['pending', 'processing'], true)) {
                $existing = (array) ($payment->gateway_response ?? []);
                $existing['dropoff_reason'] = 'Customer closed payment gateway modal without completing payment';
                $existing['dropoff_at'] = now()->toIso8601String();
                $payment->update(['gateway_response' => $existing]);
            }
            if (! str_contains((string) $order->internal_notes, 'Customer closed payment modal')) {
                $orderNotes = trim(($order->internal_notes ? $order->internal_notes . "\n" : '') . '[' . now()->format('d-M-Y H:i') . '] Customer closed payment modal without completing payment.');
                $order->update(['internal_notes' => $orderNotes]);
            }
        }

        $order->load(['items', 'payments']);

        return view('storefront.checkout.pending', compact('order'));
    }

    protected function notifyCustomer(Order $order, string $method): void
    {
        try {
            if ($order->user) {
                app(NotificationService::class)->{$method}($order);
            }
        } catch (\Throwable $e) {
            Log::warning('Order notification could not be delivered.', [
                'order' => $order->order_number,
                'method' => $method,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
