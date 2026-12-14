<?php

namespace App\Http\Controllers;

use App\Services\ShiprocketCheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FastCheckoutWebhookController extends Controller
{
    public function __construct(
        protected ShiprocketCheckoutService $fastCheckout,
    ) {}

    /**
     * Receive Order / Checkout Webhook from Shiprocket Fast Checkout.
     * Handles completed orders (SUCCESS) as well as non-SUCCESS / drop-off events.
     */
    public function handle(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $payload = $this->decodePayload($request, $rawBody);

        if ($payload === []) {
            return response()->json(['ok' => false, 'message' => 'Empty webhook payload.'], 422);
        }

        $srOrderId = $this->extractOrderId($payload);
        $srCartId = $this->extractCartId($payload);

        if ($srOrderId === '' && $srCartId === '') {
            return response()->json(['ok' => false, 'message' => 'Missing order_id or cart_id.'], 422);
        }

        $auth = $this->authenticateRequest($request, $rawBody, $payload);
        if ($auth['error'] !== null) {
            return $auth['error'];
        }

        if (! $auth['authenticated']) {
            if ($srOrderId === '') {
                return response()->json(['ok' => false, 'message' => 'Webhook signature or token is required.'], 401);
            }

            $verified = $this->verifyUnsignedViaOrderDetails($srOrderId);
            if ($verified['error'] !== null) {
                return $verified['error'];
            }
            $payload = $verified['payload'];
        }

        $eventName = strtolower((string) ($payload['event'] ?? $payload['event_type'] ?? ''));
        $status = strtoupper((string) ($payload['status'] ?? ''));

        if ($srOrderId === '' || str_contains($eventName, 'abandon') || ($status !== '' && $status !== 'SUCCESS')) {
            $dropoff = $this->fastCheckout->recordDropoff($payload, 'webhook');

            return response()->json([
                'ok' => true,
                'status' => 'dropoff_recorded',
                'dropoff_id' => $dropoff->id,
                'dropoff_reason' => $dropoff->dropoff_reason,
            ]);
        }

        try {
            $result = $this->fastCheckout->reconcileOrder($payload, 'webhook');

            return response()->json([
                'ok' => true,
                'status' => $result['status'],
                'order_number' => $result['order']?->order_number,
                'message' => $result['message'] ?? null,
            ]);
        } catch (\Throwable $e) {
            Log::error('Fast Checkout Webhook reconciliation failed', [
                'order_id' => $srOrderId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'ok' => false,
                'message' => 'Failed to reconcile order.',
            ], 500);
        }
    }

    /**
     * Receive Shiprocket Fastrr Abandon Cart / Exit-Feedback Webhook.
     * URL: POST /webhooks/fast-checkout/abandoned
     */
    public function abandoned(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $payload = $this->decodePayload($request, $rawBody);

        Log::info('Fast Checkout abandon webhook received', [
            'has_hmac' => $request->hasHeader('X-Api-HMAC-SHA256'),
            'has_token' => $request->query('token') !== null || $request->hasHeader('X-Webhook-Token'),
            'payload_keys' => array_keys($payload),
        ]);

        if ($payload === []) {
            return response()->json(['ok' => false, 'message' => 'Empty abandon cart payload.'], 422);
        }

        $srOrderId = $this->extractOrderId($payload);
        $srCartId = $this->extractCartId($payload);

        if ($srOrderId === '' && $srCartId === '') {
            Log::warning('Fast Checkout abandon webhook missing cart_id/order_id', ['payload' => $payload]);
            return response()->json(['ok' => false, 'message' => 'Missing cart_id or order_id.'], 422);
        }

        $auth = $this->authenticateRequest($request, $rawBody, $payload);
        if ($auth['error'] !== null) {
            return $auth['error'];
        }

        if (! $auth['authenticated']) {
            if ($srOrderId === '') {
                return response()->json(['ok' => false, 'message' => 'Webhook signature or token is required.'], 401);
            }

            $verified = $this->verifyUnsignedViaOrderDetails($srOrderId);
            if ($verified['error'] !== null) {
                return $verified['error'];
            }
            $payload = array_merge($payload, $verified['payload']);
        }

        try {
            $dropoff = $this->fastCheckout->recordDropoff($payload, 'abandoned_webhook');

            return response()->json([
                'ok' => true,
                'status' => 'dropoff_recorded',
                'dropoff_id' => $dropoff->id,
                'dropoff_reason' => $dropoff->dropoff_reason,
            ]);
        } catch (\Throwable $e) {
            Log::error('Fast Checkout abandon webhook error', [
                'cart_id' => $srCartId,
                'order_id' => $srOrderId,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['ok' => false, 'message' => 'Failed to record drop-off.'], 500);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodePayload(Request $request, string $rawBody): array
    {
        $payload = json_decode($rawBody, true);
        if (! is_array($payload) || $payload === []) {
            $payload = $request->all();
        }

        return is_array($payload) ? $payload : [];
    }

    protected function extractOrderId(array $payload): string
    {
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];

        return trim((string) ($payload['order_id'] ?? $data['order_id'] ?? $payload['fastrr_order_id'] ?? $data['fastrr_order_id'] ?? $payload['checkout_id'] ?? $data['checkout_id'] ?? ''));
    }

    protected function extractCartId(array $payload): string
    {
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];

        return trim((string) ($payload['cart_id'] ?? $data['cart_id'] ?? $payload['fastrr_cart_id'] ?? $data['fastrr_cart_id'] ?? $payload['cart_token'] ?? $data['cart_token'] ?? $payload['session_id'] ?? $data['session_id'] ?? $payload['id'] ?? $data['id'] ?? ''));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{authenticated: bool, error: ?JsonResponse}
     */
    protected function authenticateRequest(Request $request, string $rawBody, array $payload): array
    {
        $hmacHeader = $request->header('X-Api-HMAC-SHA256');
        $queryToken = trim((string) ($request->query('token') ?: $request->header('X-Webhook-Token', '')));
        $secret = $this->fastCheckout->webhookSecret();

        if ($hmacHeader !== null && trim($hmacHeader) !== '') {
            if (! $this->fastCheckout->verifyHmac($rawBody, $hmacHeader, $secret)) {
                Log::warning('Fast Checkout Webhook rejected: invalid X-Api-HMAC-SHA256', [
                    'order_id' => $payload['order_id'] ?? null,
                    'ip' => $request->ip(),
                ]);

                return [
                    'authenticated' => false,
                    'error' => response()->json(['ok' => false, 'message' => 'Invalid signature.'], 401),
                ];
            }

            return ['authenticated' => true, 'error' => null];
        }

        if ($queryToken !== '') {
            if ($secret === '' || ! hash_equals($secret, $queryToken)) {
                Log::warning('Fast Checkout Webhook rejected: invalid token parameter', [
                    'order_id' => $payload['order_id'] ?? null,
                    'ip' => $request->ip(),
                ]);

                return [
                    'authenticated' => false,
                    'error' => response()->json(['ok' => false, 'message' => 'Invalid webhook token.'], 401),
                ];
            }

            return ['authenticated' => true, 'error' => null];
        }

        return ['authenticated' => false, 'error' => null];
    }

    /**
     * @return array{payload: array<string, mixed>, error: ?JsonResponse}
     */
    protected function verifyUnsignedViaOrderDetails(string $srOrderId): array
    {
        if ($this->fastCheckout->apiKey() === '' || $this->fastCheckout->apiSecret() === '') {
            return [
                'payload' => [],
                'error' => response()->json(['ok' => false, 'message' => 'Fast Checkout credentials not configured.'], 401),
            ];
        }

        try {
            $details = $this->fastCheckout->fetchOrderDetails($srOrderId);
            if (! ($details['ok'] ?? false) || ! is_array($details['result'] ?? null)) {
                return [
                    'payload' => [],
                    'error' => response()->json(['ok' => false, 'message' => 'Unable to verify order with Shiprocket.'], 401),
                ];
            }

            return ['payload' => $details['result'], 'error' => null];
        } catch (\Throwable $e) {
            Log::warning('Fast Checkout unsigned webhook verification failed', [
                'order_id' => $srOrderId,
                'error' => $e->getMessage(),
            ]);

            return [
                'payload' => [],
                'error' => response()->json(['ok' => false, 'message' => 'Order verification failed.'], 401),
            ];
        }
    }
}
