<?php

namespace App\Http\Controllers;

use App\Jobs\PushOrderToEkart;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Analytics\ConversionService;
use App\Services\Analytics\MetaCapiService;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\Payments\PaymentService;
use App\Services\Payments\RazorpayGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Server-to-server Razorpay webhook.
 *
 * This is the authoritative confirmation path when the customer's browser never
 * returns to the callback (tab closed, network drop, wallet app switch). Every
 * branch is idempotent: a replayed event resolves to the same terminal state
 * and never charges, refunds, restores stock or records a conversion twice.
 */
class RazorpayWebhookController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService,
        protected OrderService $orderService,
        protected ConversionService $conversionService,
        protected NotificationService $notifications,
        protected MetaCapiService $metaCapiService,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $gateway = new RazorpayGateway;

        if (! $gateway->verifyWebhookSignature($request->getContent(), $request->header('x-razorpay-signature'))) {
            Log::warning('Razorpay webhook rejected: invalid or missing signature.');

            return response()->json(['status' => 'invalid signature'], 400);
        }

        $event = (string) $request->input('event');
        $entity = (array) $request->input('payload.payment.entity', []);

        return match ($event) {
            'payment.captured' => $this->handleCaptured($entity),
            'payment.failed' => $this->handleFailed($entity),
            'payment_link.paid' => response()->json(['status' => 'handled via payment.captured']),
            default => response()->json(['status' => 'ignored']),
        };
    }

    /**
     * @param  array<string, mixed>  $entity
     */
    protected function handleCaptured(array $entity): JsonResponse
    {
        $razorpayOrderId = (string) ($entity['order_id'] ?? '');
        $razorpayPaymentId = (string) ($entity['id'] ?? '');
        $amountPaisa = (int) ($entity['amount'] ?? 0);

        $payment = $this->resolvePayment($razorpayOrderId, $entity);

        if (! $payment) {
            return response()->json(['status' => 'payment not found'], 404);
        }

        if (in_array($payment->status, ['paid', 'refunded'], true)) {
            return response()->json(['status' => 'already processed']);
        }

        $order = $payment->order;

        if (! $order) {
            return response()->json(['status' => 'order not found'], 404);
        }

        // The webhook amount is authoritative: refuse to settle an order for a
        // different figure than the one we asked the gateway to charge.
        $expectedPaisa = (int) round((float) $payment->amount * 100);
        if ($amountPaisa !== $expectedPaisa) {
            Log::warning('Razorpay webhook amount mismatch; payment not settled.', [
                'order' => $order->order_number,
                'expected_paisa' => $expectedPaisa,
                'received_paisa' => $amountPaisa,
            ]);

            return response()->json(['status' => 'amount mismatch'], 422);
        }

        if ($razorpayPaymentId !== '') {
            // The payments table keeps the gateway order id in
            // payment_reference; record the captured payment id alongside the
            // gateway response for reconciliation.
            $payment->forceFill([
                'gateway_response' => array_merge((array) $payment->gateway_response, [
                    'webhook_payment_id' => $razorpayPaymentId,
                    'webhook_amount' => $amountPaisa,
                ]),
            ])->save();
        }

        $this->paymentService->markPaid($payment);

        $order = $order->refresh();

        // If converted from a website COD order, switch payment method to razorpay & confirm order
        if ($order->payment_method === 'cod' || ! empty($payment->gateway_response['converted_from_cod'])) {
            $order->update([
                'payment_method' => 'razorpay',
                'payment_status' => 'paid',
                'order_status' => 'confirmed',
                'amount_paid' => (float) $order->grand_total,
                'amount_due' => 0.0,
                'internal_notes' => trim(($order->internal_notes ? $order->internal_notes."\n" : '').'['.now()->format('d M Y H:i').'] Converted from COD to Prepaid via Razorpay payment '.$razorpayPaymentId),
            ]);
            $order = $order->refresh();
        }

        if ((bool) setting('ekart_auto_push', false)) {
            PushOrderToEkart::dispatch($order);
        }

        // Idempotent by UNIQUE(event_type, order_number); a replay is a no-op.
        $this->conversionService->recordPurchase($order);
        $this->conversionService->recordOpenAiOrderCreated($order);

        if ($this->metaCapiService->isConfigured()) {
            $this->metaCapiService->deliver($order, [
                'event_source_url' => route('checkout.success', $order),
            ]);
        }

        $openai = app(\App\Services\Analytics\OpenAiCapiService::class);
        if ($openai->isConfigured()) {
            $openai->deliver($order, [
                'oppref' => $order->oppref,
            ]);
        }

        $this->notifyCustomer($order, 'paymentSuccessful');

        if ($order->checkout_source === 'whatsapp' || $order->whatsAppCheckoutSession) {
            try {
                $session = $order->whatsAppCheckoutSession;
                if ($session) {
                    app(\App\Services\WhatsAppCheckoutService::class)->handlePaymentSuccess($session, $payment, $order);
                }
            } catch (\Throwable $e) {
                Log::warning('WhatsApp payment success message could not be sent from webhook', ['error' => $e->getMessage()]);
            }
        }

        return response()->json(['status' => 'ok']);
    }

    /**
     * @param  array<string, mixed>  $entity
     */
    protected function handleFailed(array $entity): JsonResponse
    {
        $razorpayOrderId = (string) ($entity['order_id'] ?? '');

        $payment = $this->resolvePayment($razorpayOrderId, $entity);

        if (! $payment) {
            return response()->json(['status' => 'payment not found'], 404);
        }

        if (in_array($payment->status, ['paid', 'refunded'], true)) {
            return response()->json(['status' => 'already processed']);
        }

        $order = $payment->order;

        if (! $order) {
            return response()->json(['status' => 'order not found'], 404);
        }

        $errorDesc = (string) ($entity['error_description'] ?? 'Payment failed at Razorpay');
        $errorReason = (string) ($entity['error_reason'] ?? '');
        $errorSource = (string) ($entity['error_source'] ?? '');
        $errorCode = (string) ($entity['error_code'] ?? '');

        $reasonParts = array_filter([
            $errorDesc,
            $errorReason ? "Reason: {$errorReason}" : null,
            $errorSource ? "Source: {$errorSource}" : null,
            $errorCode ? "Code: {$errorCode}" : null,
        ]);
        $fullReason = implode(' | ', $reasonParts);

        $this->paymentService->markFailed($payment, $fullReason, [
            'error_description' => $errorDesc,
            'error_reason' => $errorReason,
            'error_source' => $errorSource,
            'error_code' => $errorCode,
            'razorpay_payment_id' => $entity['id'] ?? null,
        ]);

        $isConvertedFromCod = ! empty($payment->gateway_response['converted_from_cod']);

        // Cancel the order and release the reserved stock only for native online orders.
        // For COD->Prepaid conversion attempts, keep the COD order intact so customer can retry or keep COD.
        if (! $isConvertedFromCod) {
            try {
                if ($order->fresh()->isCancellable()) {
                    $this->orderService->cancelOrder($order, "Payment failed at Razorpay: {$errorDesc}; stock restored.");
                }
            } catch (\Throwable $e) {
                Log::warning('Could not cancel an order after a failed Razorpay payment.', [
                    'order' => $order->order_number,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->notifyCustomer($order, 'paymentFailed');

        if ($order->checkout_source === 'whatsapp' || $order->whatsAppCheckoutSession) {
            try {
                $session = $order->whatsAppCheckoutSession;
                if ($session) {
                    app(\App\Services\WhatsAppCheckoutService::class)->handlePaymentFailure($session, $order, $fullReason);
                }
            } catch (\Throwable $e) {
                Log::warning('WhatsApp payment failure message could not be sent from webhook', ['error' => $e->getMessage()]);
            }
        }

        return response()->json(['status' => 'ok']);
    }

    protected function resolvePayment(string $razorpayOrderId, array $entity = []): ?Payment
    {
        if ($razorpayOrderId !== '') {
            $payment = Payment::query()
                ->where('payment_reference', $razorpayOrderId)
                ->where('method', 'razorpay')
                ->latest()
                ->first();

            if ($payment) {
                return $payment;
            }
        }

        $orderId = $entity['notes']['order_id'] ?? null;
        if ($orderId) {
            $order = Order::find($orderId);
            if ($order) {
                return $order->payments()->where('method', 'razorpay')->latest()->first();
            }
        }

        $orderNumber = $entity['notes']['order_number'] ?? null;
        if ($orderNumber) {
            $order = Order::where('order_number', $orderNumber)->first();
            if ($order) {
                return $order->payments()->where('method', 'razorpay')->latest()->first();
            }
        }

        return null;
    }

    protected function notifyCustomer(Order $order, string $method): void
    {
        try {
            if ($order->user) {
                $this->notifications->{$method}($order);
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
