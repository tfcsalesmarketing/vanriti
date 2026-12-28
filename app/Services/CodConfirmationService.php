<?php

namespace App\Services;

// use App\Jobs\PushOrderToDelhivery;
use App\Jobs\PushOrderToShipMojo;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Services\WhatsAppChatService;
use Illuminate\Support\Facades\Log;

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
     * Dispatch interactive 1-Tap COD Confirmation prompt to customer.
     */
    public function dispatchPrompt(Order $order): array
    {
        if ($order->payment_method !== 'cod') {
            return ['success' => false, 'message' => 'Not a COD order.'];
        }

        $phone = $this->resolveOrderPhone($order);
        if (empty($phone)) {
            return ['success' => false, 'message' => 'No mobile number found on order.'];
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

        // Auto-push to ShipMojo when enabled and auto-push/sync is active
        $shouldAutoPush = (bool) setting('shipmojo_auto_push', false)
            || ($order->checkout_source === 'shiprocket_fast_checkout' && (bool) setting('fast_checkout_sync_to_shipmojo', true));

        if ($shouldAutoPush && (bool) setting('shipmojo_enabled', false)) {
            PushOrderToShipMojo::dispatch($order);
        }

        // Delhivery One (paused)
        // $shouldAutoPush = (bool) setting('delhivery_auto_push', false)
        //     || ($order->checkout_source === 'shiprocket_fast_checkout' && (bool) setting('fast_checkout_sync_to_delhivery', true));
        // if ($shouldAutoPush && (bool) setting('delhivery_enabled', false)) {
        //     PushOrderToDelhivery::dispatch($order);
        // }

        $reply = "🎉 Thank you, {$name}!\n\nYour Cash on Delivery order #{$orderNumber} is now *CONFIRMED*. Our warehouse team is packing your luxury items. We will send you live tracking details as soon as it is dispatched! 🌿";
        $sendRes = $this->apiService->sendTextMessage($phone, $reply);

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
            return true;
        }

        if (! in_array($order->order_status, ['pending', 'on_hold', 'processing'])) {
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
            return false;
        }

        try {
            $this->orderService->cancelOrder($order, 'Cancelled by customer via WhatsApp COD prompt');
        } catch (\Throwable $e) {
            Log::error('COD cancellation error', ['order' => $orderNumber, 'error' => $e->getMessage()]);
            return false;
        }

        $this->sendCancellationReasonPrompt($order->fresh(), $phone);

        Log::info('COD order cancelled via WhatsApp; reason prompt dispatched', ['order_number' => $orderNumber, 'phone' => $phone]);

        return true;
    }

    /**
     * Ask customer why they cancelled via a 5-option WhatsApp interactive list.
     */
    public function sendCancellationReasonPrompt(Order $order, string $phone): array
    {
        $orderNumber = $order->order_number;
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

        $order->update([
            'cancellation_reason' => $reasonLabel,
            'internal_notes' => trim(($order->internal_notes ? $order->internal_notes."\n" : '').'['.now()->format('d M Y H:i')."] Customer cancellation reason via WhatsApp: {$reasonLabel}"),
        ]);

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
