<?php

namespace App\Http\Controllers;

use App\Services\EkartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Server-to-server Ekart Elite webhook receiver (`track_updated` topic).
 *
 * Sample Ekart payload:
 *   { "id": "501346BN6838925", "wbn": "318019134877", "status": "Delivered",
 *     "desc": "Delivered Successfully", "location": "Delhi Hub",
 *     "attempts": "1", "ctime": 1657523187604, "orderNumber": "VR-1001", "edd": 1657523187609 }
 */
class EkartWebhookController extends Controller
{
    public function handle(Request $request, EkartService $ekart): JsonResponse
    {
        if (! $this->authenticate($request)) {
            Log::warning('Ekart webhook rejected: missing or invalid credentials.');

            return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        if (! (bool) setting('ekart_webhook_enabled', false)) {
            return response()->json(['status' => true, 'message' => 'Webhook disabled'], 200);
        }

        $payload = $request->json()->all();
        Log::info('Ekart webhook payload received', ['payload' => $payload]);

        try {
            $result = $ekart->applyWebhook($payload);

            if ($result['success'] ?? false) {
                return response()->json(['status' => true, 'message' => 'ok']);
            }

            return response()->json([
                'status' => false,
                'message' => $result['message'] ?? 'Shipment not found',
            ], 404);
        } catch (\Throwable $e) {
            Log::error('Ekart webhook processing failed.', [
                'error' => $e->getMessage(),
            ]);

            return response()->json(['status' => false, 'message' => 'Internal error'], 500);
        }
    }

    /**
     * Fails closed: requires `ekart_webhook_secret` (or falls back to `ekart_client_id`
     * if explicitly matching) via query param `?token=`, Bearer / `x-api-key` header,
     * or HMAC-SHA256 signature header.
     */
    protected function authenticate(Request $request): bool
    {
        $secret = (string) secret_setting('ekart_webhook_secret', '');
        if ($secret === '') {
            Log::warning('Ekart webhook received but ekart_webhook_secret is not configured; rejecting request.');

            return false;
        }

        $queryToken = (string) $request->query('token',
            $request->input('token',
                $request->input('secret', '')));

        if ($queryToken !== '' && hash_equals($secret, $queryToken)) {
            return true;
        }

        $headerToken = (string) ($request->bearerToken()
            ?? $request->header('x-ekart-token')
            ?? $request->header('x-webhook-secret')
            ?? $request->header('x-api-key')
            ?? '');

        if ($headerToken !== '' && hash_equals($secret, $headerToken)) {
            return true;
        }

        $signature = $request->header('x-ekart-signature')
            ?? $request->header('x-ekart-hmac-sha256')
            ?? $request->header('x-hmac-sha256')
            ?? $request->header('x-webhook-signature')
            ?? $request->header('x-signature');

        if (is_string($signature) && $signature !== '') {
            $rawBody = (string) $request->getContent();
            $computedHex = hash_hmac('sha256', $rawBody, $secret);
            $computedB64 = base64_encode(hash_hmac('sha256', $rawBody, $secret, true));
            $sigClean = trim(preg_replace('/^sha256=/i', '', $signature));

            if (hash_equals($computedHex, $sigClean) || hash_equals($computedB64, $sigClean)) {
                return true;
            }
        }

        return false;
    }
}
