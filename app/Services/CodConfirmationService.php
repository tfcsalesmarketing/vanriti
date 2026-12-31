<?php

namespace App\Services;

use App\Jobs\PushOrderToEkart;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\WhatsAppCheckoutSession;
use App\Models\WhatsAppMessage;
use App\Services\Payments\PaymentService;
use App\Services\Payments\RazorpayGateway;
use App\Services\WhatsAppChatService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CodConfirmationService
{
    /**
     * Predefined COD cancellation reasons presented to customer via WhatsApp interactive list.
     */
    public const CANCEL_REASONS = [
        'changed_my_mind' => [
            'title' => 'Changed my mind',
            'label' => 'Changed my mind',
        ],
        'dont_need_anymore' => [
            'title' => 'Dont need any more',
            'label' => 'Dont need any more',
        ],
        'bought_elsewhere' => [
            'title' => 'Bought somewhere else',
            'description' => 'Bought from somewhere else',
            'label' => 'Bought from somewhere else',
        ],
        'placed_by_mistake' => [
            'title' => 'Placed by mistake',
            'label' => 'Placed by mistake',
        ],
        'too_expensive' => [
            'title' => 'Product is too expensive',
            'description' => 'Product is too expensive',
            'label' => 'Product is too expensive',
        ],
    ];

    public function __construct(
        protected WhatsAppCloudApiService $apiService,
        protected OrderService $orderService,
    ) {}

    /**
     * Dispatch initial website COD prompt:
     * If prepaid discount is enabled, offers Online Payment (% OFF) vs No (COD confirmation).
     * Pass $forceCodPrompt = true to send the standard COD Confirmation prompt directly.
     */
    public function dispatchPrompt(Order $order, bool $forceCodPrompt = false): array
    {
        if (! in_array($order->payment_method, ['cod', 'partial_cod'], true)) {
            return ['success' => false, 'message' => 'Not a COD order.'];
        }

        if (in_array($order->order_status, ['cancelled', 'delivered'], true)) {
            return ['success' => false, 'message' => 'Order is already '.$order->order_status.'.'];
        }

        if (! $forceCodPrompt && $order->order_status === 'pending' && $order->checkout_source !== 'whatsapp') {
            $pct = $this->resolvePrepaidDiscountPercentage();
            if ($pct > 0) {
                return $this->dispatchPrepaidOfferPrompt($order, $pct);
            }
        }

        $phone = $this->resolveOrderPhone($order);
        if (empty($phone)) {
            return ['success' => false, 'message' => 'No mobile number found on order.'];
        }

        if (! $forceCodPrompt && $this->alreadySentForOrder($order->order_number, 'cod_prompt')) {
            return ['success' => true, 'skipped' => true, 'message' => 'COD confirmation prompt already sent.'];
        }

        $name = $order->shipping_name ?: 'Valued Customer';
        $amount = format_price($order->grand_total);
        $orderNumber = $order->order_number;

        $bodyText = "Hello {$name}!\n\nWe have received your Cash on Delivery order #{$orderNumber} for {$amount}.\n\nPlease tap below to confirm your order so we can dispatch your parcel immediately.";

        $buttons = [
            ['id' => 'COD_CONFIRM_' . $orderNumber, 'title' => 'Confirm Order'],
            ['id' => 'COD_CANCEL_' . $orderNumber, 'title' => 'Cancel Order'],
        ];

        $headerText = 'Vanriti Order Confirmation';
        $footerText = 'Tap an option above';

        $templateName = (string) setting('whatsapp_template_cod_confirmation', 'cod_order_confirmation');
        $useTemplate = (bool) setting('whatsapp_template_cod_enabled', false);

        $res = null;

        // Try approved Meta Template first (required for business-initiated outside 24h window)
        if ($useTemplate && $templateName !== '') {
            $components = [
                [
                    'type' => 'body',
                    'parameters' => [
                        ['type' => 'text', 'text' => $name],
                        ['type' => 'text', 'text' => $orderNumber],
                        ['type' => 'text', 'text' => $amount],
                    ],
                ],
                [
                    'type' => 'button',
                    'sub_type' => 'quick_reply',
                    'index' => '0',
                    'parameters' => [
                        ['type' => 'payload', 'payload' => 'COD_CONFIRM_' . $orderNumber],
                    ],
                ],
                [
                    'type' => 'button',
                    'sub_type' => 'quick_reply',
                    'index' => '1',
                    'parameters' => [
                        ['type' => 'payload', 'payload' => 'COD_CANCEL_' . $orderNumber],
                    ],
                ],
            ];

            $res = $this->apiService->sendTemplateMessage($phone, $templateName, 'en', $components);
        }

        // If template message not enabled or failed, fallback to interactive button message
        if (empty($res['success'])) {
            $res = $this->apiService->sendInteractiveButtonMessage(
                $phone,
                $bodyText,
                $buttons,
                $headerText,
                $footerText
            );
        }

        if ($res['success'] ?? false) {
            $note = '[' . now()->format('d M Y H:i') . '] WhatsApp 1-Tap COD confirmation prompt dispatched to ' . $phone;
            $order->update([
                'internal_notes' => trim(($order->internal_notes ? $order->internal_notes . "\n" : '') . $note),
            ]);

            // Record in WhatsApp conversation stream so it shows in admin live chat
            try {
                $promptBody = "📋 [COD Confirmation Prompt]\n\n{$bodyText}\n\nButtons: [Confirm Order]  [Cancel Order]";
                app(WhatsAppChatService::class)->recordOutboundSystemMessage(
                    phone: $phone,
                    body: $promptBody,
                    messageType: ($useTemplate && $templateName !== '' && ! empty($res['success'])) ? 'template' : 'interactive',
                    metaMessageId: $res['message_id'] ?? null,
                    metadata: [
                        'order_number' => $orderNumber,
                        'order_id' => $order->id,
                        'type' => 'cod_prompt',
                        'buttons' => $buttons,
                    ],
                    channel: 'vanriti',
                    contactName: $order->shipping_name
                );
            } catch (\Throwable $e) {
                Log::warning('Failed to log COD confirmation prompt message in chat', ['error' => $e->getMessage()]);
            }
        }

        return $res;
    }

    /**
     * Send Prepaid Conversion offer (% OFF with Razorpay vs No) for a website COD order.
     */
    public function dispatchPrepaidOfferPrompt(Order $order, float $discountPercent): array
    {
        if (in_array($order->order_status, ['cancelled', 'delivered'], true)) {
            return ['success' => false, 'message' => 'Order is already '.$order->order_status.'.'];
        }

        // Strict duplicate guard: never send the prepaid offer twice for the same order
        if ($this->alreadySentForOrder($order->order_number, 'cod_prepaid_offer')
            || ! \Illuminate\Support\Facades\Cache::add('wa_prepaid_offer_'.$order->id, 1, now()->addHours(24))) {
            Log::info('COD->Prepaid offer skipped (already sent for order)', ['order' => $order->order_number]);

            return ['success' => true, 'skipped' => true, 'message' => 'Prepaid offer already sent.'];
        }

        $phone = $this->resolveOrderPhone($order);
        if ($phone === '') {
            return ['success' => false, 'message' => 'No mobile number found on order.'];
        }

        $name = $order->shipping_name ?: 'Valued Customer';
        $orderNumber = $order->order_number;
        $pctLabel = rtrim(rtrim(number_format($discountPercent, 2), '0'), '.');
        $baseTotal = round((float) $order->grand_total, 2);
        $discount = round(((float) $order->subtotal * $discountPercent) / 100, 2);
        $prepaidTotal = round(max(1.0, $baseTotal - $discount), 2);

        $bodyText = "Hello {$name}! 🌿\n\n"
            ."Thank you for your Vanriti COD order *#{$orderNumber}*.\n\n"
            ."🎁 *Special Offer:* Convert your order to *Prepaid* and save *{$pctLabel}% (".format_price($discount)." OFF)*!\n\n"
            ."• COD Order Total: ".format_price($baseTotal)."\n"
            ."• {$pctLabel}% Prepaid Discount: -".format_price($discount)."\n"
            ."• *Pay Online Now: ".format_price($prepaidTotal)."*\n\n"
            ."Would you like to pay online and save *{$pctLabel}%*?";

        // WhatsApp interactive button titles have a strict 20-character max
        $payTitle = mb_substr("Pay Online ({$pctLabel}%)", 0, 20);
        $buttons = [
            ['id' => 'COD_PAY_ONLINE_'.$orderNumber, 'title' => $payTitle],
            ['id' => 'COD_KEEP_COD_'.$orderNumber, 'title' => 'No'],
        ];

        $res = $this->apiService->sendInteractiveButtonMessage(
            $phone,
            $bodyText,
            $buttons,
            "Save {$pctLabel}% — Pay Online!",
            'Tap an option above'
        );

        if ($res['success'] ?? false) {
            $note = '['.now()->format('d M Y H:i')."] WhatsApp Prepaid conversion offer ({$pctLabel}% OFF) sent to {$phone}";
            $order->update([
                'internal_notes' => trim(($order->internal_notes ? $order->internal_notes."\n" : '').$note),
            ]);

            try {
                app(WhatsAppChatService::class)->recordOutboundSystemMessage(
                    phone: $phone,
                    body: $bodyText."\n\nButtons: [{$payTitle}]  [No]",
                    messageType: 'interactive',
                    metaMessageId: $res['message_id'] ?? null,
                    metadata: [
                        'order_number' => $orderNumber,
                        'order_id' => $order->id,
                        'type' => 'cod_prepaid_offer',
                        'buttons' => $buttons,
                    ],
                    channel: 'vanriti',
                    contactName: $order->shipping_name
                );
            } catch (\Throwable $e) {
                Log::warning('Failed to log COD prepaid offer in chat', ['error' => $e->getMessage()]);
            }
        }

        return is_array($res) ? $res : ['success' => false];
    }

    /**
     * Customer tapped [Pay Online] on the Prepaid Conversion offer.
     * Creates a Razorpay Payment Link with the discounted amount and sends it via WhatsApp.
     */
    public function handlePrepaidOfferAccept(string $orderNumber, string $phone): bool
    {
        $order = Order::where('order_number', $orderNumber)->first();
        if (! $order) {
            Log::warning('COD->Prepaid accept: order not found', ['order_number' => $orderNumber]);

            return false;
        }

        if ($order->payment_status === 'paid') {
            $this->apiService->sendTextMessage($phone, "Your Vanriti order #{$orderNumber} is already paid and confirmed! 🌿");

            return true;
        }

        if (in_array($order->order_status, ['cancelled', 'delivered'], true)) {
            $this->apiService->sendTextMessage($phone, "Your Vanriti order #{$orderNumber} is already {$order->order_status}.");

            return true;
        }

        $pct = $this->resolvePrepaidDiscountPercentage();
        $originalCodTotal = round((float) $order->grand_total, 2);
        $alreadyDiscounted = (float) ($order->prepaid_discount ?? 0) > 0;
        $discount = $alreadyDiscounted
            ? round((float) $order->prepaid_discount, 2)
            : round(((float) $order->subtotal * $pct) / 100, 2);
        $prepaidTotal = round(max(1.0, $alreadyDiscounted ? $originalCodTotal : ($originalCodTotal - $discount)), 2);

        $existingRpPayment = $order->payments()->where('method', 'razorpay')->where('status', 'pending')->latest()->first();
        $storedOriginalTotal = (float) ($existingRpPayment?->gateway_response['original_cod_total'] ?? $originalCodTotal);

        if (! $alreadyDiscounted && $discount > 0) {
            $order->update([
                'prepaid_discount' => $discount,
                'grand_total' => $prepaidTotal,
                'amount_due' => $prepaidTotal,
                'internal_notes' => trim(($order->internal_notes ? $order->internal_notes."\n" : '').'['.now()->format('d M Y H:i')."] Customer chose Pay Online ({$pct}% OFF = -₹{$discount}). Razorpay link generated."),
            ]);
            $order->refresh();
        }

        try {
            // Reuse or create a WhatsAppCheckoutSession so existing Razorpay callback & webhook work seamlessly
            $session = WhatsAppCheckoutSession::where('order_id', $order->id)->latest('id')->first();
            if (! $session) {
                $session = WhatsAppCheckoutSession::create([
                    'phone' => $this->apiService->formatRecipientPhone($phone),
                    'session_token' => Str::random(48),
                    'order_id' => $order->id,
                    'customer_name' => $order->shipping_name ?: 'Customer',
                    'pincode' => $order->shipping_pincode,
                    'subtotal' => (float) $order->subtotal,
                    'discount_amount' => $discount,
                    'shipping_charge' => (float) $order->shipping_charge,
                    'grand_total' => $prepaidTotal,
                    'payment_method' => 'razorpay',
                    'status' => WhatsAppCheckoutSession::STATUS_PAYMENT_PENDING,
                    'expires_at' => now()->addHours(24),
                ]);
            }

            $paymentService = app(PaymentService::class);
            $payment = $existingRpPayment ?: $paymentService->createPayment($order, 'razorpay');
            $gateway = new RazorpayGateway();

            if (empty($payment->payment_reference)) {
                $rpOrder = $gateway->createOrder($order, $payment);
                $session->update(['razorpay_order_id' => $rpOrder['id']]);
            }

            $fallbackUrl = route('checkout.whatsapp.pay', ['token' => $session->session_token]);
            $paymentUrl = $payment->gateway_response['payment_link_url'] ?? null;
            if (empty($paymentUrl)) {
                $paymentUrl = $gateway->createPaymentLink($order, $order->shipping_name ?: 'Customer', $phone, $fallbackUrl) ?: $fallbackUrl;
            }

            $payment->forceFill([
                'amount' => $prepaidTotal,
                'gateway_response' => array_merge((array) $payment->gateway_response, [
                    'converted_from_cod' => true,
                    'original_cod_total' => $storedOriginalTotal,
                    'prepaid_discount' => $discount,
                    'payment_link_url' => $paymentUrl,
                ]),
            ])->save();

            $pctLabel = rtrim(rtrim(number_format($pct, 2), '0'), '.');
            $bodyText = "🎉 Great choice! *{$pctLabel}% Prepaid Discount Applied*\n\n"
                ."Order ID: *#{$orderNumber}*\n"
                ."Original Total: ".format_price($storedOriginalTotal)."\n"
                ."Prepaid Discount ({$pctLabel}%): -".format_price($discount)."\n"
                ."*Payable Now: ".format_price($prepaidTotal)."*\n\n"
                ."Tap *Pay Now* below to complete your payment safely via UPI, Cards, or NetBanking. Your order will be confirmed automatically once paid! 🌿";

            $ctaRes = $this->apiService->sendInteractiveCtaUrlMessage(
                $phone,
                $bodyText,
                'Pay Now',
                $paymentUrl,
                "Order #{$orderNumber}",
                'Secure Razorpay Payment'
            );

            if (empty($ctaRes['success'])) {
                $ctaRes = $this->apiService->sendTextMessage($phone, $bodyText."\n\n👉 Pay Now: {$paymentUrl}");
            }

            try {
                app(WhatsAppChatService::class)->recordOutboundSystemMessage(
                    phone: $phone,
                    body: $bodyText."\n\nPayment Link: {$paymentUrl}",
                    messageType: 'interactive',
                    metaMessageId: $ctaRes['message_id'] ?? null,
                    metadata: ['order_number' => $orderNumber, 'type' => 'cod_prepaid_payment_link', 'payment_url' => $paymentUrl],
                    channel: 'vanriti',
                    contactName: $order->shipping_name
                );
            } catch (\Throwable $e) {
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('COD->Prepaid Razorpay link failed', ['order' => $orderNumber, 'error' => $e->getMessage()]);
            // Revert discount cleanly and fall back to COD confirmation so customer is never stuck
            if (! $alreadyDiscounted && $discount > 0) {
                $order->update([
                    'prepaid_discount' => 0,
                    'grand_total' => $originalCodTotal,
                    'amount_due' => $originalCodTotal,
                ]);
            }
            $this->apiService->sendTextMessage($phone, "Sorry, we couldn't generate the online payment link right now. Please confirm your Cash on Delivery order below:");
            $this->dispatchPrompt($order->fresh(), forceCodPrompt: true);

            return false;
        }
    }

    /**
     * Customer tapped [No] on the Prepaid Conversion offer — send standard COD confirmation prompt.
     */
    public function handlePrepaidOfferDecline(string $orderNumber, string $phone): bool
    {
        $order = Order::where('order_number', $orderNumber)->first();
        if (! $order) {
            return false;
        }

        // If a discount was previously applied from an abandoned online link attempt, restore original COD total
        $prevRp = $order->payments()->where('method', 'razorpay')->where('status', 'pending')->latest()->first();
        $origTotal = (float) ($prevRp?->gateway_response['original_cod_total'] ?? 0);
        if ($origTotal > 0 && $order->payment_status !== 'paid') {
            $order->update([
                'prepaid_discount' => 0,
                'grand_total' => $origTotal,
                'amount_due' => $origTotal,
            ]);
            $order->refresh();
        }

        $res = $this->dispatchPrompt($order, forceCodPrompt: true);

        return (bool) ($res['success'] ?? false);
    }

    protected function resolvePrepaidDiscountPercentage(): float
    {
        if (! (bool) setting('prepaid_discount_enabled', true)) {
            return 0.0;
        }

        return round(max(0.0, (float) setting('prepaid_discount_percentage', 2.0)), 2);
    }

    /**
     * Build the polished WhatsApp order confirmation copy (single-asterisk bold for WhatsApp).
     */
    public static function buildOrderConfirmationMessage(Order $order): string
    {
        $rawName = trim((string) ($order->shipping_name ?: ($order->billing_name ?: ($order->user?->name ?: 'there'))));
        $name = ucwords(strtolower($rawName));
        $orderNumber = $order->order_number;
        $orderType = in_array($order->payment_method, ['cod', 'partial_cod'], true)
            ? 'Cash on Delivery order'
            : 'Prepaid order';

        return "🎉 *Thank you, {$name}!*\n\n"
            ."Your *{$orderType} #{$orderNumber}* has been successfully confirmed! 💚\n\n"
            ."We're getting your VANRITI favourites carefully packed and ready to ship. 🌿\n\n"
            ."📦 *What's next?* Once your order is dispatched, we'll share your tracking details so you can follow its journey right to your doorstep.\n\n"
            ."Thank you for choosing VANRITI – From Tradition to Nature. ✨";
    }

    /**
     * Send the polished WhatsApp order confirmation message for an order (idempotent).
     */
    public function sendOrderConfirmedMessage(Order $order, ?string $phone = null): array
    {
        if ($order->whatsapp_confirmation_sent_at !== null) {
            return ['success' => true, 'skipped' => true, 'message' => 'Confirmation already sent.'];
        }

        $targetPhone = trim((string) ($phone ?: $this->resolveOrderPhone($order)));
        if ($targetPhone === '') {
            return ['success' => false, 'message' => 'No mobile number found on order.'];
        }

        $reply = self::buildOrderConfirmationMessage($order->fresh() ?? $order);
        $sendRes = $this->apiService->sendTextMessage($targetPhone, $reply);

        if ($sendRes['success'] ?? false) {
            Order::whereKey($order->id)
                ->whereNull('whatsapp_confirmation_sent_at')
                ->update(['whatsapp_confirmation_sent_at' => now()]);

            try {
                app(WhatsAppChatService::class)->recordOutboundSystemMessage(
                    phone: $targetPhone,
                    body: $reply,
                    messageType: 'text',
                    metaMessageId: $sendRes['message_id'] ?? null,
                    metadata: [
                        'order_number' => $order->order_number,
                        'order_id' => $order->id,
                        'type' => 'order_confirmed',
                        'is_order_confirmation' => true,
                    ],
                    channel: 'vanriti',
                    contactName: $order->shipping_name
                );
            } catch (\Throwable $e) {
                Log::warning('Failed to log order confirmation in chat', ['error' => $e->getMessage()]);
            }
        }

        return is_array($sendRes) ? $sendRes : ['success' => false];
    }

    /**
     * Customer tapped [Confirm Order] button in WhatsApp.
     */
    public function handleCustomerConfirm(string $orderNumber, string $phone): bool
    {
        $order = Order::where('order_number', $orderNumber)->first();
        if (! $order) {
            Log::warning('COD Confirmation: order not found', ['order_number' => $orderNumber]);
            return false;
        }

        if (in_array($order->order_status, ['shipped', 'delivered', 'cancelled'])) {
            $msg = "Your Vanriti order #{$orderNumber} is already {$order->order_status}.";
            $res = $this->apiService->sendTextMessage($phone, $msg);
            try {
                app(WhatsAppChatService::class)->recordOutboundSystemMessage(
                    phone: $phone,
                    body: $msg,
                    messageType: 'text',
                    metaMessageId: $res['message_id'] ?? null,
                    metadata: ['order_number' => $orderNumber, 'type' => 'cod_already_status'],
                    channel: 'vanriti',
                    contactName: $order->shipping_name
                );
            } catch (\Throwable $e) {}
            return true;
        }

        $name = $order->shipping_name ?: 'there';

        // Update status to confirmed and trigger CAPI purchase conversion
        $this->orderService->updateOrderStatus($order, 'confirmed', 'COD confirmed by customer via WhatsApp 1-Tap button.');
        $order->update([
            'internal_notes' => trim(($order->internal_notes ? $order->internal_notes . "\n" : '') . '[' . now()->format('d M Y H:i') . '] COD confirmed by customer via WhatsApp 1-Tap button.'),
        ]);

        // Auto-push to Ekart when enabled and auto-push/sync is active
        $shouldAutoPush = (bool) setting('ekart_auto_push', false)
            || ($order->checkout_source === 'shiprocket_fast_checkout' && (bool) setting('fast_checkout_sync_to_ekart', true));

        if ($shouldAutoPush && (bool) setting('ekart_enabled', false)) {
            PushOrderToEkart::dispatch($order);
        }

        $reply = self::buildOrderConfirmationMessage($order->fresh() ?? $order);
        $sendRes = $this->apiService->sendTextMessage($phone, $reply);

        if ($sendRes['success'] ?? false) {
            Order::whereKey($order->id)->whereNull('whatsapp_confirmation_sent_at')->update(['whatsapp_confirmation_sent_at' => now()]);
        }

        try {
            app(WhatsAppChatService::class)->recordOutboundSystemMessage(
                phone: $phone,
                body: $reply,
                messageType: 'text',
                metaMessageId: $sendRes['message_id'] ?? null,
                metadata: ['order_number' => $orderNumber, 'type' => 'cod_confirmed'],
                channel: 'vanriti',
                contactName: $order->shipping_name
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to log COD confirmation reply in chat', ['error' => $e->getMessage()]);
        }

        Log::info('COD order confirmed via WhatsApp', ['order_number' => $orderNumber, 'phone' => $phone]);

        return true;
    }

    /**
     * Customer tapped [Cancel Order] button in WhatsApp.
     */
    public function handleCustomerCancel(string $orderNumber, string $phone): bool
    {
        $order = Order::where('order_number', $orderNumber)->first();
        if (! $order) {
            return false;
        }

        if ($order->order_status === 'cancelled') {
            if (! $this->alreadySentForOrder($orderNumber, 'cod_already_cancelled')) {
                $msg = "Your order #{$orderNumber} is already cancelled.";
                $res = $this->apiService->sendTextMessage($phone, $msg);
                try {
                    app(WhatsAppChatService::class)->recordOutboundSystemMessage(
                        phone: $phone,
                        body: $msg,
                        messageType: 'text',
                        metaMessageId: $res['message_id'] ?? null,
                        metadata: ['order_number' => $orderNumber, 'type' => 'cod_already_cancelled'],
                        channel: 'vanriti',
                        contactName: $order->shipping_name
                    );
                } catch (\Throwable $e) {}
            }

            return true;
        }

        if (! in_array($order->order_status, ['pending', 'on_hold', 'processing', 'confirmed'], true)) {
            if (! $this->alreadySentForOrder($orderNumber, 'cod_cannot_cancel')) {
                $msg = "Your order #{$orderNumber} has already progressed to '{$order->order_status}' and cannot be cancelled automatically. Please contact our support team at care@vanriti.com.";
                $res = $this->apiService->sendTextMessage($phone, $msg);
                try {
                    app(WhatsAppChatService::class)->recordOutboundSystemMessage(
                        phone: $phone,
                        body: $msg,
                        messageType: 'text',
                        metaMessageId: $res['message_id'] ?? null,
                        metadata: ['order_number' => $orderNumber, 'type' => 'cod_cannot_cancel'],
                        channel: 'vanriti',
                        contactName: $order->shipping_name
                    );
                } catch (\Throwable $e) {}
            }

            return false;
        }

        try {
            $this->orderService->cancelOrder($order, 'Cancelled by customer via WhatsApp COD prompt');
        } catch (\Throwable $e) {
            Log::warning('COD cancelOrder guard hit; cancelling directly', ['order' => $orderNumber, 'error' => $e->getMessage()]);
            $oldStatus = $order->order_status;
            $order->update([
                'order_status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => 'Cancelled by customer via WhatsApp COD prompt',
            ]);
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => 'cancelled',
                'old_status' => $oldStatus,
                'description' => 'Cancelled by customer via WhatsApp COD prompt',
            ]);
        }

        $this->sendCancellationReasonPrompt($order->fresh(), $phone);

        Log::info('COD order cancelled via WhatsApp; reason prompt dispatched', ['order_number' => $orderNumber, 'phone' => $phone]);

        return true;
    }

    /**
     * Ask customer why they cancelled via a 5-option WhatsApp interactive list (at most once).
     */
    public function sendCancellationReasonPrompt(Order $order, string $phone): array
    {
        $orderNumber = $order->order_number;

        if ($this->alreadySentForOrder($orderNumber, 'cod_cancel_reason_prompt')) {
            return ['success' => true, 'skipped' => true];
        }
        $bodyText = "Your Vanriti order #{$orderNumber} has been *CANCELLED* as requested. No parcel will be dispatched.\n\nCould you please tell us why you cancelled? Tap *Select Reason* below:";

        $rows = [];
        foreach (self::CANCEL_REASONS as $key => $cfg) {
            $row = [
                'id' => 'COD_CANCEL_REASON_'.$key.'_'.$orderNumber,
                'title' => $cfg['title'],
            ];
            if (! empty($cfg['description'])) {
                $row['description'] = $cfg['description'];
            }
            $rows[] = $row;
        }

        $res = $this->apiService->sendInteractiveListMessage(
            to: $phone,
            bodyText: $bodyText,
            buttonText: 'Select Reason',
            sections: [
                [
                    'title' => 'Cancellation Reasons',
                    'rows' => $rows,
                ],
            ],
            headerText: 'Help Us Improve',
            footerText: 'Tap to choose 1 option'
        );

        try {
            $reasonLabels = array_map(fn ($r) => '• '.$r['label'], self::CANCEL_REASONS);
            app(WhatsAppChatService::class)->recordOutboundSystemMessage(
                phone: $phone,
                body: $bodyText."\n\n".implode("\n", $reasonLabels),
                messageType: 'interactive',
                metaMessageId: $res['message_id'] ?? null,
                metadata: [
                    'order_number' => $orderNumber,
                    'order_id' => $order->id,
                    'type' => 'cod_cancel_reason_prompt',
                ],
                channel: 'vanriti',
                contactName: $order->shipping_name
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to log COD cancellation reason prompt in chat', ['error' => $e->getMessage()]);
        }

        return is_array($res) ? $res : ['success' => false];
    }

    /**
     * Save customer's selected cancellation reason from the WhatsApp interactive list.
     */
    public function handleCancelReasonSelection(string $payloadId, string $phone): bool
    {
        $keysPattern = implode('|', array_keys(self::CANCEL_REASONS));
        if (! preg_match('/^COD_CANCEL_REASON_('.$keysPattern.')_(.+)$/', trim($payloadId), $matches)) {
            Log::warning('COD cancel reason: unrecognized payload', ['payload' => $payloadId]);
            return false;
        }

        $reasonKey = $matches[1];
        $orderNumber = trim($matches[2]);
        $reasonLabel = self::CANCEL_REASONS[$reasonKey]['label'] ?? $reasonKey;

        $order = Order::where('order_number', $orderNumber)->first();
        if (! $order) {
            Log::warning('COD cancel reason: order not found', ['order_number' => $orderNumber]);
            return false;
        }

        // Ensure the order is actually cancelled in DB with remark (if not already cancelled or dispatched)
        if ($order->order_status !== 'cancelled' && ! in_array($order->order_status, ['shipped', 'out_for_delivery', 'delivered'], true)) {
            try {
                $this->orderService->cancelOrder($order, "Cancelled by customer via WhatsApp: {$reasonLabel}");
                $order->refresh();
            } catch (\Throwable $e) {
                Log::warning('COD cancel reason: cancelOrder fallback used', ['order' => $orderNumber, 'error' => $e->getMessage()]);
                $oldStatus = $order->order_status;
                $order->update([
                    'order_status' => 'cancelled',
                    'cancelled_at' => now(),
                ]);
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status' => 'cancelled',
                    'old_status' => $oldStatus,
                    'description' => "Cancelled by customer via WhatsApp: {$reasonLabel}",
                ]);
                $order->refresh();
            }
        }

        $order->update([
            'cancellation_reason' => $reasonLabel,
            'internal_notes' => trim(($order->internal_notes ? $order->internal_notes."\n" : '').'['.now()->format('d M Y H:i')."] Customer cancellation reason via WhatsApp: {$reasonLabel}"),
        ]);

        // Only send thank-you acknowledgement once per order (blocks duplicate webhook loops)
        if ($this->alreadySentForOrder($orderNumber, 'cod_cancel_reason_saved')) {
            return true;
        }

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'status' => $order->order_status,
            'old_status' => $order->order_status,
            'description' => "Cancellation reason selected by customer via WhatsApp: {$reasonLabel}",
        ]);

        $ack = "Thank you for sharing your feedback! We have noted your reason (*{$reasonLabel}*) for order #{$orderNumber}. Hope to serve you again soon! 🌿";
        $sendRes = $this->apiService->sendTextMessage($phone, $ack);

        try {
            app(WhatsAppChatService::class)->recordOutboundSystemMessage(
                phone: $phone,
                body: $ack,
                messageType: 'text',
                metaMessageId: $sendRes['message_id'] ?? null,
                metadata: [
                    'order_number' => $orderNumber,
                    'order_id' => $order->id,
                    'cancellation_reason' => $reasonLabel,
                    'type' => 'cod_cancel_reason_saved',
                ],
                channel: 'vanriti',
                contactName: $order->shipping_name
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to log COD cancel reason ack in chat', ['error' => $e->getMessage()]);
        }

        Log::info('COD cancellation reason stored via WhatsApp', [
            'order_number' => $orderNumber,
            'reason' => $reasonLabel,
        ]);

        return true;
    }

    protected function alreadySentForOrder(string $orderNumber, string $type): bool
    {
        return WhatsAppMessage::where('direction', 'outbound')
            ->where('metadata->order_number', $orderNumber)
            ->where('metadata->type', $type)
            ->exists();
    }

    protected function resolveOrderPhone(Order $order): string
    {
        $candidates = [
            $order->shipping_mobile,
            $order->billing_mobile,
            $order->user?->phone,
            $order->guest_mobile,
        ];

        foreach ($candidates as $candidate) {
            $phone = trim((string) $candidate);
            if ($phone !== '') {
                return $phone;
            }
        }

        return '';
    }
}
