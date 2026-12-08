<?php

namespace App\Http\Controllers;

use App\Services\DelhiveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Server-to-server Delhivery One Push API webhook receiver.
 *
 * Delhivery pushes shipment scan updates (`Shipment.Status`, `Shipment.AWB`,
 * `Shipment.ReferenceNo`) whenever a parcel moves through the delivery lifecycle.
 * Each callback is applied idempotently and enforces forward-only transitions.
 */
class DelhiveryWebhookController extends Controller
{
    public function handle(Request $request, DelhiveryService $delhivery): JsonResponse
    {
        if (! $this->authenticate($request)) {
            Log::warning('Delhivery webhook rejected: missing or invalid credentials.');

            return response()->json(['result' => '0', 'message' => 'Unauthorized'], 401);
        }

        if (! (bool) setting('delhivery_webhook_enabled', false)) {
            return response()->json(['result' => '0', 'message' => 'Webhook disabled'], 200);
        }

        $payload = $request->json()->all();
        if ($payload === []) {
            $payload = $request->all();
        }

        Log::info('Delhivery webhook payload received', ['payload' => $payload]);

        try {
            $result = $delhivery->applyWebhook($payload);

            if (($result['result'] ?? '0') === '1') {
                return response()->json(['result' => '1', 'status' => 'ok']);
            }

            return response()->json([
                'result' => '0',
                'message' => $result['message'] ?? 'Could not apply webhook',
            ], 404);
        } catch (\Throwable $e) {
            Log::error('Delhivery webhook processing failed.', [
                'error' => $e->getMessage(),
            ]);

            return response()->json(['result' => '0', 'message' => 'Internal error'], 500);
        }
    }

    /**
     * Verify callback authenticity. Supports:
     *  - `token` / `secret` / `webhook_secret` query or body parameter
     *  - `Authorization: Bearer <token>` or `Authorization: Token <token>`
     *  - `x-api-key`, `x-delhivery-token`, `api-key` headers
     *  - HMAC-SHA256 signature (`x-delhivery-signature` / `x-webhook-signature` / `x-signature`)
     */
    protected function authenticate(Request $request): bool
    {
        $secret = trim((string) secret_setting('delhivery_webhook_secret', ''));
        $apiToken = trim((string) secret_setting('delhivery_api_token', ''));

        if ($secret === '' && $apiToken !== '') {
            $secret = $apiToken;
        }

        if ($secret === '' && $apiToken === '') {
            Log::warning('Delhivery webhook received but no secret or API token configured; rejecting request.');

            return false;
        }

        $validTokens = array_values(array_filter(array_unique([$secret, $apiToken])));

        // 1. Query / Body token
        $inputToken = (string) $request->input('token',
            $request->input('webhook_secret',
                $request->input('secret',
                    $request->input('api_key', ''))));

        if ($inputToken !== '') {
            foreach ($validTokens as $expected) {
                if (hash_equals($expected, $inputToken)) {
                    return true;
                }
            }
        }

        // 2. Authorization / API key headers
        $authHeader = (string) $request->header('Authorization', '');
        $tokenFromAuth = '';
        if (preg_match('/^(?:Bearer|Token)\s+(.+)$/i', $authHeader, $matches)) {
            $tokenFromAuth = trim($matches[1]);
        }

        $headerToken = (string) ($request->header('x-delhivery-token')
            ?? $request->header('x-api-key')
            ?? $request->header('api-key')
            ?? ($tokenFromAuth !== '' ? $tokenFromAuth : null)
            ?? '');

        if ($headerToken !== '') {
            foreach ($validTokens as $expected) {
                if (hash_equals($expected, $headerToken)) {
                    return true;
                }
            }
        }

        // 3. HMAC-SHA256 signature header
        $signatureHeader = $request->header('x-delhivery-signature')
            ?? $request->header('x-webhook-signature')
            ?? $request->header('x-signature');

        if ($signatureHeader) {
            foreach ($validTokens as $expected) {
                $computed = hash_hmac('sha256', (string) $request->getContent(), $expected);

                if (hash_equals($computed, (string) $signatureHeader)) {
                    return true;
                }
            }
        }

        return false;
    }
}
