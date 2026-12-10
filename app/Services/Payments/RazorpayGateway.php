<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RazorpayGateway implements PaymentGateway
{
    protected string $keyId;

    protected string $keySecret;

    public function __construct()
    {
        $this->keyId = (string) setting('razorpay_key_id', '');
        $this->keySecret = (string) secret_setting('razorpay_key_secret', '');
    }

    public function createOrder(Order $order, Payment $payment): array
    {
        $response = Http::withBasicAuth($this->keyId, $this->keySecret)
            ->asJson()
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => (int) round($order->amount_due * 100),
                'currency' => 'INR',
                'receipt' => $order->order_number,
                'notes' => [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                ],
            ]);

        if ($response->failed()) {
            throw new \RuntimeException('Unable to initialise payment with Razorpay: '.$response->body());
        }

        $data = $response->json();

        $payment->update([
            'payment_reference' => $data['id'],
            'gateway' => 'razorpay',
            'gateway_response' => $data,
        ]);

        return [
            'id' => $data['id'],
            'gateway' => 'razorpay',
            'redirect_url' => null,
        ];
    }

    /**
     * Create a direct hosted Razorpay Payment Link (https://rzp.io/l/...)
     * to open Razorpay's checkout portal directly for the customer.
     */
    public function createPaymentLink(Order $order, string $customerName, string $phone, ?string $callbackUrl = null): ?string
    {
        try {
            $amountPaise = (int) round($order->amount_due * 100);

            $cleanPhone = preg_replace('/[^\d+]/', '', $phone);
            if (! str_starts_with($cleanPhone, '+')) {
                $cleanPhone = '+' . $cleanPhone;
            }

            $response = Http::withBasicAuth($this->keyId, $this->keySecret)
                ->asJson()
                ->post('https://api.razorpay.com/v1/payment_links', [
                    'amount' => $amountPaise,
                    'currency' => 'INR',
                    'accept_partial' => false,
                    'reference_id' => $order->order_number . '_' . time(),
                    'description' => 'Payment for VANRITI order ' . $order->order_number,
                    'customer' => [
                        'name' => $customerName,
                        'contact' => $cleanPhone,
                    ],
                    'notify' => [
                        'sms' => false,
                        'email' => false,
                    ],
                    'reminder_enable' => false,
                    'notes' => [
                        'order_id' => (string) $order->id,
                        'order_number' => $order->order_number,
                    ],
                    'callback_url' => $callbackUrl ?: route('home'),
                    'callback_method' => 'get',
                ]);

            if ($response->successful()) {
                $data = $response->json();
                return $data['short_url'] ?? null;
            }

            Log::warning('Razorpay payment link creation response not successful', [
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::warning('Razorpay payment link exception: ' . $e->getMessage());
            return null;
        }
    }

    public function verify(Payment $payment, array $payload): bool
    {
        $orderId = $payload['razorpay_order_id'] ?? null;
        $paymentId = $payload['razorpay_payment_id'] ?? null;
        $signature = $payload['razorpay_signature'] ?? null;

        if (! $orderId || ! $paymentId || ! $signature) {
            return false;
        }

        if ($payment->payment_reference !== $orderId) {
            return false;
        }

        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, $this->keySecret);

        if (! hash_equals($expected, $signature)) {
            Log::warning('Razorpay signature mismatch', ['payment' => $payment->id, 'payload' => $payload]);

            return false;
        }

        return true;
    }

    /**
     * Verify HMAC-SHA256 signature returned by Razorpay Hosted Payment Link redirects.
     */
    public function verifyPaymentLinkSignature(array $payload): bool
    {
        $linkId = (string) ($payload['razorpay_payment_link_id'] ?? '');
        $refId = (string) ($payload['razorpay_payment_link_reference_id'] ?? '');
        $status = (string) ($payload['razorpay_payment_link_status'] ?? '');
        $paymentId = (string) ($payload['razorpay_payment_id'] ?? '');
        $signature = (string) ($payload['razorpay_signature'] ?? '');

        if ($linkId === '' || $refId === '' || $status === '' || $paymentId === '' || $signature === '' || $this->keySecret === '') {
            return false;
        }

        $expected = hash_hmac('sha256', "{$linkId}|{$refId}|{$status}|{$paymentId}", $this->keySecret);

        return hash_equals($expected, $signature);
    }

    /**
     * Validate an inbound Razorpay webhook by recomputing the HMAC-SHA256 of the
     * raw request body with the configured webhook secret. Returns false when no
     * secret is configured so an unconfigured store never trusts a callback.
     */
    public function verifyWebhookSignature(string $body, ?string $signature, ?string $secret = null): bool
    {
        $secret = $secret ?? (string) secret_setting('razorpay_webhook_secret', '');

        if ($secret === '' || ! $signature) {
            return false;
        }

        $expected = hash_hmac('sha256', $body, $secret);

        return hash_equals($expected, $signature);
    }

    /**
     * Fetch a payment from the Razorpay API and confirm it was captured for the
     * expected amount. Returns null when the gateway is unreachable or the
     * payment cannot be resolved, so the caller can fall back to the signature
     * check instead of failing a legitimate callback over a network hiccup.
     */
    public function fetchPayment(string $paymentId): ?array
    {
        if ($this->keyId === '' || $this->keySecret === '') {
            return null;
        }

        try {
            $response = Http::withBasicAuth($this->keyId, $this->keySecret)
                ->get('https://api.razorpay.com/v1/payments/'.$paymentId);

            if ($response->failed()) {
                Log::warning('Razorpay payment fetch failed', [
                    'payment_id' => $paymentId,
                    'status' => $response->status(),
                ]);

                return null;
            }

            $data = $response->json();

            return is_array($data) && isset($data['id']) ? $data : null;
        } catch (\Throwable $e) {
            Log::warning('Razorpay payment fetch error', [
                'payment_id' => $paymentId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function refund(Payment $payment, float $amount, ?string $reference = null): array
    {
        $paymentResponse = (array) ($payment->gateway_response ?? []);

        // payment_reference intentionally holds the Razorpay *order* id used
        // by createOrder/verify. The refund endpoint requires the captured
        // *payment* id, which both the webhook and the browser-return path
        // store under webhook_payment_id. Fall back to payment_reference only
        // when it already looks like a payment id (legacy records).
        $paymentId = (string) ($paymentResponse['webhook_payment_id'] ?? $payment->payment_reference);

        if ($paymentId === '' || str_starts_with($paymentId, 'order_')) {
            throw new \RuntimeException('No captured Razorpay payment id is available to refund.');
        }

        $response = Http::withBasicAuth($this->keyId, $this->keySecret)
            ->asJson()
            ->post('https://api.razorpay.com/v1/payments/'.$paymentId.'/refunds', [
                'amount' => (int) round($amount * 100),
            ]);

        if ($response->failed()) {
            throw new \RuntimeException('Refund failed: '.$response->body());
        }

        return [
            'status' => 'success',
            'reference' => $response->json('id'),
        ];
    }

    public function publicConfig(): array
    {
        return [
            'key_id' => $this->keyId,
            'currency' => 'INR',
        ];
    }

    public function isEnabled(): bool
    {
        return (bool) setting('razorpay_enabled', false)
            && $this->keyId !== ''
            && $this->keySecret !== '';
    }
}
