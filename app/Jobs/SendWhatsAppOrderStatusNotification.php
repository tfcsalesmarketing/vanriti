<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\WhatsAppConversation;
use App\Models\WhatsAppMessage;
use App\Services\WhatsAppCloudApiService;
use App\Services\WhatsAppOtpService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Sends automated WhatsApp notifications when an order status changes to
 * 'shipped', 'out_for_delivery', or 'delivered'.
 */
class SendWhatsAppOrderStatusNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(
        public Order $order,
        public string $status
    ) {}

    public function handle(WhatsAppCloudApiService $apiService, WhatsAppOtpService $otpService): void
    {
        $status = strtolower($this->status);

        if (! in_array($status, ['shipped', 'out_for_delivery', 'delivered'], true)) {
            return;
        }

        // Global check: Meta API configured & orders notifications enabled
        if (! $otpService->ordersEnabled()) {
            Log::info("WhatsApp {$status} notification skipped (orders notifications disabled)", [
                'order' => $this->order->order_number,
            ]);
            return;
        }

        $shippingEnabled = (bool) setting('whatsapp_shipping_notifications_enabled', true);
        if (! $shippingEnabled) {
            Log::info("WhatsApp {$status} notification skipped (shipping notifications toggled off)", [
                'order' => $this->order->order_number,
            ]);
            return;
        }

        $phone = $this->resolvePhone();
        if ($phone === '') {
            Log::warning("WhatsApp {$status} notification skipped (no mobile number found)", [
                'order' => $this->order->order_number,
            ]);
            return;
        }

        // Atomic duplicate check
        if (! $this->claim($status)) {
            Log::info("WhatsApp {$status} notification already claimed or sent", [
                'order' => $this->order->order_number,
            ]);
            return;
        }

        $this->order->refresh();
        $this->order->loadMissing(['shipments', 'user', 'items.product']);
        $shipment = $this->order->shipments()->latest()->first();

        $courier = $shipment?->courier ?: 'Ekart Logistics';
        $trackingNumber = $shipment?->ekart_tracking_id ?: ($shipment?->awb_number ?: ($shipment?->tracking_number ?: $this->order->order_number));
        $trackingUrl = $this->order->trackingUrl();
        $customerName = $this->resolveName();

        // Identify highest-value item for targeted review link
        $highestItem = $this->order->items->sortByDesc(fn ($item) => (float) $item->total_price)->first();
        $productName = $highestItem?->product_name ?: ($highestItem?->product?->name ?: 'your item');
        $reviewUrl = $this->order->guestReviewUrl($highestItem);

        // Ensure invoice PDF is generated and available for delivery success notifications
        $invoiceUrl = $this->order->invoice_url;
        if ($status === 'delivered' && empty($invoiceUrl)) {
            try {
                $invoiceUrl = app(\App\Services\InvoiceService::class)->generateAndStorePdf($this->order);
            } catch (\Throwable $e) {
                Log::warning('SendWhatsAppOrderStatusNotification: Invoice generation failed', [
                    'order' => $this->order->order_number,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if (! empty($invoiceUrl) && (str_contains($invoiceUrl, 'localhost') || str_contains($invoiceUrl, '127.0.0.1'))) {
            $parsedPath = parse_url($invoiceUrl, PHP_URL_PATH);
            $invoiceUrl = 'https://vanriti.com' . $parsedPath;
        }

        $actionUrl = match ($status) {
            'shipped' => $trackingUrl,
            'delivered' => $reviewUrl,
            default => $trackingUrl,
        };

        $conversation = WhatsAppConversation::findOrCreateForPhone($phone, $customerName);

        $templateName = match ($status) {
            'shipped' => (string) setting('whatsapp_dispatch_template_name', 'order_dispatched'),
            'out_for_delivery' => (string) setting('whatsapp_out_for_delivery_template_name', 'order_out_for_delivery'),
            'delivered' => (string) setting('whatsapp_delivered_template_name', 'order_delivered_review'),
            default => 'order_dispatched',
        };

        $params = match ($status) {
            'shipped' => [$customerName, $this->order->order_number, $courier, $trackingNumber],
            'out_for_delivery' => [$customerName, $this->order->order_number, $courier],
            'delivered' => [$customerName, $this->order->order_number, $productName],
        };

        // Resolve dynamic URL suffix for Meta template button (Meta button base URL is https://vanriti.com/{{1}})
        $signedTrackingUrl = $this->order->guestTrackingUrl(30);
        $relativeFromUrl = function (string $fullUrl): string {
            $path = ltrim((string) parse_url($fullUrl, PHP_URL_PATH), '/');
            $appPath = trim((string) parse_url((string) config('app.url'), PHP_URL_PATH), '/');
            if ($appPath !== '' && str_starts_with($path, $appPath . '/')) {
                $path = substr($path, strlen($appPath) + 1);
            }
            if ($query = parse_url($fullUrl, PHP_URL_QUERY)) {
                $path .= '?' . $query;
            }

            return $path;
        };

        $buttonSuffix = match ($status) {
            'shipped', 'out_for_delivery' => $relativeFromUrl($signedTrackingUrl),
            'delivered' => $relativeFromUrl($reviewUrl),
            default => $relativeFromUrl($signedTrackingUrl),
        };

        $baseUrl = (string) config('app.url');
        if (str_contains($baseUrl, 'localhost') || str_contains($baseUrl, '127.0.0.1')) {
            $baseUrl = 'https://vanriti.com';
        }
        $publicTrackingUrl = rtrim($baseUrl, '/') . '/' . ltrim($relativeFromUrl($signedTrackingUrl), '/');

        $bodyComponent = [
            'type' => 'body',
            'parameters' => array_map(fn ($p) => ['type' => 'text', 'text' => (string) $p], $params),
        ];

        $buttonComponent = [
            'type' => 'button',
            'sub_type' => 'url',
            'index' => '0',
            'parameters' => [
                ['type' => 'text', 'text' => $buttonSuffix],
            ],
        ];

        $components = [$bodyComponent, $buttonComponent];

        // 1. Try sending via Meta Approved Template (with Document Header for delivered if invoice URL is present)
        if ($status === 'delivered' && ! empty($invoiceUrl)) {
            $headerComponent = [
                'type' => 'header',
                'parameters' => [
                    [
                        'type' => 'document',
                        'document' => [
                            'link' => $invoiceUrl,
                            'filename' => ($this->order->invoice_number ?: "INV-{$this->order->order_number}") . '.pdf',
                        ],
                    ],
                ],
            ];

            $result = $apiService->sendTemplateMessage($phone, $templateName, 'en', [$headerComponent, $bodyComponent, $buttonComponent]);

            // If template in Meta does not have a media header, fall back to body-only template
            if (! ($result['success'] ?? false)) {
                $result = $apiService->sendTemplateMessage($phone, $templateName, 'en', $components);
            }
        } else {
            $result = $apiService->sendTemplateMessage($phone, $templateName, 'en', $components);
        }

        // Build rich human-readable message body for live chat and notifications
        $statusLabel = ucwords(str_replace('_', ' ', $status));
        $readableBody = match ($status) {
            'shipped' => "📦 Great news, {$customerName}! Your order #{$this->order->order_number} has been dispatched via {$courier}.\nTracking / AWB: {$trackingNumber}\nTrack your parcel: {$publicTrackingUrl}",
            'out_for_delivery' => "🚚 Hi {$customerName}, your order #{$this->order->order_number} is out for delivery today with {$courier}!\nTrack your parcel: {$publicTrackingUrl}",
            'delivered' => "🎉 Hooray {$customerName}! Your order #{$this->order->order_number} containing {$productName} has been delivered! We hope you love your Vanriti products.\nReview your items: {$reviewUrl}" . (! empty($invoiceUrl) ? "\n\n📄 Download Tax Invoice (PDF): {$invoiceUrl}" : ''),
            default => "📋 Order {$statusLabel}: Order #{$this->order->order_number} status updated to {$statusLabel}.",
        };

        // 2. If template failed and customer's 24hr session window is currently active, fall back to rich text
        $isFallbackText = false;
        if (! ($result['success'] ?? false) && $conversation->isWindowOpen()) {
            $result = $apiService->sendTextMessage($phone, $readableBody);
            $isFallbackText = true;
        }

        if ($result['success'] ?? false) {
            // Record in conversation stream using WhatsAppChatService
            try {
                app(\App\Services\WhatsAppChatService::class)->recordOutboundSystemMessage(
                    phone: $phone,
                    body: $readableBody,
                    messageType: $isFallbackText ? 'text' : 'template',
                    metaMessageId: $result['message_id'] ?? null,
                    metadata: [
                        'order_number' => $this->order->order_number,
                        'event' => $status,
                        'courier' => $courier,
                        'awb' => $trackingNumber,
                        'invoice_url' => $invoiceUrl,
                        'template_name' => $templateName,
                    ],
                    channel: 'vanriti',
                    contactName: $customerName
                );
            } catch (\Throwable $e) {
                Log::warning('SendWhatsAppOrderStatusNotification: Failed to record outbound message in chat', ['error' => $e->getMessage()]);
            }

            // If delivered, invoice URL is available, and session window is active, deliver PDF document directly
            if ($status === 'delivered' && ! empty($invoiceUrl) && $conversation->isWindowOpen()) {
                try {
                    $docRes = $apiService->sendMediaMessage(
                        $phone,
                        'document',
                        $invoiceUrl,
                        "Official Tax Invoice for Order #{$this->order->order_number}",
                        ($this->order->invoice_number ?: "INV-{$this->order->order_number}") . '.pdf'
                    );

                    if ($docRes['success'] ?? false) {
                        app(\App\Services\WhatsAppChatService::class)->recordOutboundSystemMessage(
                            phone: $phone,
                            body: "📄 Official Tax Invoice for Order #{$this->order->order_number}",
                            messageType: 'document',
                            metaMessageId: $docRes['message_id'] ?? null,
                            metadata: [
                                'order_number' => $this->order->order_number,
                                'invoice_url' => $invoiceUrl,
                                'type' => 'invoice_pdf',
                            ],
                            channel: 'vanriti',
                            mediaUrl: $invoiceUrl,
                            contactName: $customerName
                        );
                    }
                } catch (\Throwable $e) {
                    Log::warning('SendWhatsAppOrderStatusNotification: Document send exception: ' . $e->getMessage());
                }
            }

            // Add note to order internal notes
            $statusLabel = ucwords(str_replace('_', ' ', $status));
            $note = '[' . now()->format('d M Y H:i') . "] WhatsApp {$statusLabel} notification sent to {$phone} (AWB: {$trackingNumber})" . (! empty($invoiceUrl) ? " [Invoice: {$invoiceUrl}]" : '');
            $existing = $this->order->internal_notes ? $this->order->internal_notes . "\n" : '';
            $this->order->update(['internal_notes' => $existing . $note]);

            Log::info("WhatsApp {$status} notification sent successfully", [
                'order' => $this->order->order_number,
                'phone' => $phone,
            ]);
        } else {
            $this->releaseClaim($status);

            Log::warning("WhatsApp {$status} notification failed to deliver", [
                'order' => $this->order->order_number,
                'phone' => $phone,
                'error' => $result['message'] ?? 'Unknown error',
            ]);
        }
    }

    protected function resolvePhone(): string
    {
        $candidates = [
            $this->order->shipping_mobile,
            $this->order->billing_mobile,
            $this->order->user?->phone,
            $this->order->guest_mobile,
        ];

        foreach ($candidates as $c) {
            $phone = trim((string) $c);
            if ($phone !== '') {
                return $phone;
            }
        }

        return '';
    }

    protected function resolveName(): string
    {
        $name = trim((string) ($this->order->shipping_name ?: $this->order->billing_name));
        if ($name === '') {
            $name = trim((string) ($this->order->user?->name ?: $this->order->guest_name));
        }

        return explode(' ', $name ?: 'Customer')[0];
    }

    protected function claim(string $status): bool
    {
        if (in_array($status, ['shipped', 'out_for_delivery'], true)) {
            return Order::query()
                ->whereKey($this->order->id)
                ->whereNull('whatsapp_shipped_sent_at')
                ->update(['whatsapp_shipped_sent_at' => now()]) > 0;
        }

        if ($status === 'delivered') {
            return Order::query()
                ->whereKey($this->order->id)
                ->whereNull('whatsapp_delivered_sent_at')
                ->update(['whatsapp_delivered_sent_at' => now()]) > 0;
        }

        return true;
    }

    protected function releaseClaim(string $status): void
    {
        if (in_array($status, ['shipped', 'out_for_delivery'], true)) {
            Order::query()
                ->whereKey($this->order->id)
                ->update(['whatsapp_shipped_sent_at' => null]);
        } elseif ($status === 'delivered') {
            Order::query()
                ->whereKey($this->order->id)
                ->update(['whatsapp_delivered_sent_at' => null]);
        }
    }
}
