<?php

namespace App\Http\Controllers;

use App\Models\WhatsAppWebhookLog;
use App\Services\WhatsAppChatService;
use App\Services\WhatsAppCheckoutService;
use App\Services\WhatsAppCloudApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    public function __construct(
        protected WhatsAppCloudApiService $apiService,
        protected WhatsAppCheckoutService $checkoutService,
        protected WhatsAppChatService $chatService,
    ) {}

    /**
     * Meta Webhook Verification (GET).
     * Responds to Meta's challenge handshake.
     */
    public function verify(Request $request): Response
    {
        $mode = $request->input('hub_mode', $request->input('hub.mode'));
        $verifyToken = $request->input('hub_verify_token', $request->input('hub.verify_token'));
        $challenge = $request->input('hub_challenge', $request->input('hub.challenge'));

        $configuredToken = (string) (setting('whatsapp_webhook_verify_token', '') ?: env('WHATSAPP_WEBHOOK_VERIFY_TOKEN', ''));

        if (
            $mode === 'subscribe'
            && $configuredToken !== ''
            && is_string($verifyToken)
            && hash_equals($configuredToken, $verifyToken)
        ) {
            return response((string) $challenge, 200, ['Content-Type' => 'text/plain']);
        }

        Log::warning('WhatsApp webhook verification rejected: token mismatch', [
            'mode' => $mode,
            'has_configured_token' => $configuredToken !== '',
        ]);

        return response('Forbidden', 403);
    }

    /**
     * Meta Webhook Event Processing (POST).
     */
    public function handle(Request $request): JsonResponse
    {
        $rawContent = $request->getContent();
        $signature = $request->header('x-hub-signature-256');

        $isSigValid = $this->apiService->verifyWebhookSignature($rawContent, $signature);

        // Immediate audit log of every webhook hit
        try {
            WhatsAppWebhookLog::create([
                'message_id' => 'req_' . uniqid('', true),
                'from_phone' => (string) ($request->ip() ?: 'unknown'),
                'event_type' => $signature ? ($isSigValid ? 'sig_valid' : 'sig_invalid') : 'no_sig',
                'payload' => [
                    'has_sig' => ! empty($signature),
                    'content_len' => strlen($rawContent),
                    'body_keys' => array_keys($request->all()),
                ],
                'processed' => $isSigValid,
            ]);
        } catch (\Throwable) {}

        // Signature check
        if (! $isSigValid) {
            Log::warning('WhatsApp webhook rejected: invalid X-Hub-Signature-256');
            return response()->json(['status' => 'invalid signature'], 400);
        }

        $payload = $request->all();

        // Check if event is from whatsapp_business_account
        $entry = $payload['entry'][0] ?? null;
        if (! $entry) {
            return response()->json(['status' => 'no entry']);
        }

        $changes = $entry['changes'][0]['value'] ?? null;
        if (! $changes) {
            return response()->json(['status' => 'no change']);
        }

        $channel = 'vanriti';

        // Process status delivery notifications (sent, delivered, read, failed)
        if (! empty($changes['statuses'])) {
            foreach ($changes['statuses'] as $status) {
                try {
                    $this->chatService->recordStatusUpdate($status);
                } catch (\Throwable $e) {
                    Log::warning('WhatsApp status processing exception', ['error' => $e->getMessage()]);
                }
            }
        }

        $messages = $changes['messages'] ?? [];
        if (empty($messages)) {
            return response()->json(['status' => 'status processed']);
        }

        $senderProfileName = $changes['contacts'][0]['profile']['name'] ?? null;

        foreach ($messages as $msg) {
            $messageId = (string) ($msg['id'] ?? '');
            $from = (string) ($msg['from'] ?? '');
            $type = (string) ($msg['type'] ?? '');
            $waId = (string) ($changes['contacts'][0]['wa_id'] ?? $from);

            // Atomic deduplication by provider message ID (blocks simultaneous Meta retries)
            if ($messageId !== '') {
                if (! Cache::add('wa_msg_lock_'.$messageId, 1, now()->addMinutes(10))) {
                    Log::info('WhatsApp webhook: ignoring concurrent duplicate message', ['id' => $messageId]);
                    continue;
                }
                if (WhatsAppWebhookLog::isDuplicate($messageId)) {
                    Log::info('WhatsApp webhook: ignoring duplicate message', ['id' => $messageId]);
                    continue;
                }
            }

            WhatsAppWebhookLog::create([
                'message_id' => $messageId ?: ('gen_' . uniqid('', true)),
                'from_phone' => $from,
                'event_type' => $type,
                'payload' => $msg,
                'processed' => true,
            ]);

            // Record message in WhatsApp Inbox & Live Chat engine with resolved channel
            try {
                $this->chatService->recordInboundMessage($from, $msg, $waId, $senderProfileName, $channel);
            } catch (\Throwable $e) {
                Log::warning('WhatsApp chat message recording exception', ['error' => $e->getMessage()]);
            }

            // E-commerce catalog and cart processing for Vanriti store
            try {
                // Check if user clicked "Message Business" on a product card or shared an item
                $referredProduct = $msg['context']['referred_product']
                    ?? ($msg['referral']['product'] ?? ($msg['referral'] ?? null));

                $referredRetailerId = trim((string) (
                    $referredProduct['product_retailer_id']
                    ?? ($referredProduct['retailer_id'] ?? ($referredProduct['id'] ?? ''))
                ));

                if ($type === 'order') {
                    // Step 2: Receive customer's multi-product cart
                    $orderData = $msg['order'] ?? ($msg['interactive']['order'] ?? []);
                    $productItems = $orderData['product_items'] ?? [];
                    $this->checkoutService->handleIncomingCart($from, $waId, $productItems, $messageId);
                } elseif (! empty($referredRetailerId)) {
                    // Single product from Catalog ("Message Business")
                    Log::info('WhatsApp webhook: single product received from catalog', [
                        'from' => $from,
                        'retailer_id' => $referredRetailerId,
                    ]);
                    $this->checkoutService->handleIncomingCart($from, $waId, [
                        ['product_retailer_id' => $referredRetailerId, 'quantity' => 1],
                    ], $messageId);
                } elseif ($type === 'button') {
                    $buttonPayload = (string) ($msg['button']['payload'] ?? '');
                    $buttonText = (string) ($msg['button']['text'] ?? '');

                    if (str_starts_with($buttonPayload, 'COD_PAY_ONLINE_')) {
                        $orderNumber = substr($buttonPayload, strlen('COD_PAY_ONLINE_'));
                        app(\App\Services\CodConfirmationService::class)->handlePrepaidOfferAccept($orderNumber, $from);
                    } elseif (str_starts_with($buttonPayload, 'COD_KEEP_COD_')) {
                        $orderNumber = substr($buttonPayload, strlen('COD_KEEP_COD_'));
                        app(\App\Services\CodConfirmationService::class)->handlePrepaidOfferDecline($orderNumber, $from);
                    } elseif (str_starts_with($buttonPayload, 'COD_CONFIRM_')) {
                        $orderNumber = substr($buttonPayload, strlen('COD_CONFIRM_'));
                        app(\App\Services\CodConfirmationService::class)->handleCustomerConfirm($orderNumber, $from);
                    } elseif (str_starts_with($buttonPayload, 'COD_CANCEL_REASON_')) {
                        app(\App\Services\CodConfirmationService::class)->handleCancelReasonSelection($buttonPayload, $from);
                    } elseif (str_starts_with($buttonPayload, 'COD_CANCEL_')) {
                        $orderNumber = substr($buttonPayload, strlen('COD_CANCEL_'));
                        app(\App\Services\CodConfirmationService::class)->handleCustomerCancel($orderNumber, $from);
                    } elseif (str_starts_with($buttonPayload, 'NDR_REATTEMPT_')) {
                        $orderNumber = substr($buttonPayload, strlen('NDR_REATTEMPT_'));
                        app(\App\Services\NdrService::class)->handleCustomerReattempt($orderNumber, $from);
                    } elseif (str_starts_with($buttonPayload, 'NDR_UPDATE_')) {
                        $orderNumber = substr($buttonPayload, strlen('NDR_UPDATE_'));
                        app(\App\Services\NdrService::class)->handleCustomerLandmarkPrompt($orderNumber, $from);
                    } else {
                        $this->checkoutService->processCustomerInput($from, $buttonText, $buttonPayload, $messageId);
                    }
                } elseif ($type === 'interactive') {
                    $interactive = $msg['interactive'] ?? [];
                    $buttonId = (string) ($interactive['button_reply']['id']
                        ?? ($interactive['list_reply']['id'] ?? ($interactive['nfm_reply']['response_json'] ?? '')));
                    $buttonTitle = $interactive['button_reply']['title']
                        ?? ($interactive['list_reply']['title'] ?? null);

                    if (str_starts_with($buttonId, 'COD_PAY_ONLINE_')) {
                        $orderNumber = substr($buttonId, strlen('COD_PAY_ONLINE_'));
                        app(\App\Services\CodConfirmationService::class)->handlePrepaidOfferAccept($orderNumber, $from);
                    } elseif (str_starts_with($buttonId, 'COD_KEEP_COD_')) {
                        $orderNumber = substr($buttonId, strlen('COD_KEEP_COD_'));
                        app(\App\Services\CodConfirmationService::class)->handlePrepaidOfferDecline($orderNumber, $from);
                    } elseif (str_starts_with($buttonId, 'COD_CONFIRM_')) {
                        $orderNumber = substr($buttonId, strlen('COD_CONFIRM_'));
                        app(\App\Services\CodConfirmationService::class)->handleCustomerConfirm($orderNumber, $from);
                    } elseif (str_starts_with($buttonId, 'COD_CANCEL_REASON_')) {
                        app(\App\Services\CodConfirmationService::class)->handleCancelReasonSelection($buttonId, $from);
                    } elseif (str_starts_with($buttonId, 'COD_CANCEL_')) {
                        $orderNumber = substr($buttonId, strlen('COD_CANCEL_'));
                        app(\App\Services\CodConfirmationService::class)->handleCustomerCancel($orderNumber, $from);
                    } elseif (str_starts_with($buttonId, 'NDR_REATTEMPT_')) {
                        $orderNumber = substr($buttonId, strlen('NDR_REATTEMPT_'));
                        app(\App\Services\NdrService::class)->handleCustomerReattempt($orderNumber, $from);
                    } elseif (str_starts_with($buttonId, 'NDR_UPDATE_')) {
                        $orderNumber = substr($buttonId, strlen('NDR_UPDATE_'));
                        app(\App\Services\NdrService::class)->handleCustomerLandmarkPrompt($orderNumber, $from);
                    } else {
                        $this->checkoutService->processCustomerInput($from, $buttonTitle, $buttonId, $messageId);
                    }
                } elseif ($type === 'text') {
                    $text = $msg['text']['body'] ?? '';
                    $this->checkoutService->processCustomerInput($from, $text, null, $messageId);
                }
            } catch (\Throwable $e) {
                Log::error('WhatsApp message processing exception', [
                    'message_id' => $messageId,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        return response()->json(['status' => 'ok']);
    }
}
