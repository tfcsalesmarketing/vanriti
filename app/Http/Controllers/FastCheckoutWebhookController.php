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
     * Receive Order Webhook from Shiprocket Fast Checkout.
     * Route uses a neutral URL (/webhooks/fast-checkout) free of restricted keywords.
     */
    public function handle(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $payload = json_decode($rawBody, true);

        if (! is_array($payload) || $payload === []) {
            $payload = $request->all();
        }

        if (! is_array($payload) || empty($payload['order_id'])) {
            return response()->json(['ok' => false, 'message' => 'Missing order_id.'], 422);
        }

        $hmacHeader = $request->header('X-Api-HMAC-SHA256');
        $queryToken = trim((string) ($request->query('token') ?: $request->header('X-Webhook-Token', '')));
        $secret = $this->fastCheckout->webhookSecret();

        $authenticated = false;

        if ($hmacHeader !== null && trim($hmacHeader) !== '') {
            if (! $this->fastCheckout->verifyHmac($rawBody, $hmacHeader, $secret)) {
                Log::warning('Fast Checkout Webhook rejected: invalid X-Api-HMAC-SHA256', [
                    'order_id' => $payload['order_id'] ?? null,
                    'ip' => $request->ip(),
                ]);

                return response()->json(['ok' => false, 'message' => 'Invalid signature.'], 401);
            }
            $authenticated = true;
        } elseif ($queryToken !== '' && $secret !== '') {
            if (! hash_equals($secret, $queryToken)) {
                Log::warning('Fast Checkout Webhook rejected: invalid token parameter', [
                    'order_id' => $payload['order_id'] ?? null,
                    'ip' => $request->ip(),
                ]);

                return response()->json(['ok' => false, 'message' => 'Invalid webhook token.'], 401);
            }
            $authenticated = true;
        }

        // Shiprocket's Order Webhook docs show plain Content-Type: application/json
        // without an HMAC header; when unsigned, authoritatively verify order status
        // via Shiprocket Order Details API before trusting the payload.
        if (! $authenticated) {
            if ($this->fastCheckout->apiKey() === '' || $this->fastCheckout->apiSecret() === '') {
                return response()->json(['ok' => false, 'message' => 'Fast Checkout credentials not configured.'], 401);
            }

            try {
                $details = $this->fastCheckout->fetchOrderDetails((string) $payload['order_id']);
                if (! ($details['ok'] ?? false) || ! is_array($details['result'] ?? null)) {
                    return response()->json(['ok' => false, 'message' => 'Unable to verify order with Shiprocket.'], 401);
                }
                $payload = $details['result'];
            } catch (\Throwable $e) {
                Log::warning('Fast Checkout unsigned webhook verification failed', [
                    'order_id' => $payload['order_id'] ?? null,
                    'error' => $e->getMessage(),
                ]);

                return response()->json(['ok' => false, 'message' => 'Order verification failed.'], 401);
            }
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
                'order_id' => $payload['order_id'] ?? null,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'ok' => false,
                'message' => 'Failed to reconcile order.',
            ], 500);
        }
    }
}
