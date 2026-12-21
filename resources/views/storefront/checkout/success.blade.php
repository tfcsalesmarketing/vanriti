@extends('storefront.layouts.app')
@section('title', 'Order Confirmed')
@section('robots', 'noindex, nofollow')

@php
    $deliveryCountry = match (strtolower((string) $order->shipping_country)) {
        'india' => 'IN',
        'united states', 'usa', 'us' => 'US',
        default => strtoupper(substr((string) $order->shipping_country, 0, 2)),
    };
    $estimatedDeliveryDate = $order->created_at->copy()->addDays(match ($order->shipping_method ?? 'standard') {
        'express' => 4,
        default => 7,
    })->format('Y-m-d');
    $reviewProducts = $order->items->map(function ($item) {
        $gtin = $item->product?->barcode;

        return $gtin ? ['gtin' => (string) $gtin] : null;
    })->filter()->values()->all();
@endphp

@push('head')
@if ($order->user?->email)
    <script src="https://apis.google.com/js/platform.js?onload=renderOptIn" async defer></script>
    <script nonce="{{ $cspNonce }}">
        window.renderOptIn = function () {
            window.gapi.load('surveyoptin', function () {
                window.gapi.surveyoptin.render({
                    merchant_id: 5871190159,
                    order_id: @json($order->order_number),
                    email: @json($order->user->email),
                    delivery_country: @json($deliveryCountry),
                    estimated_delivery_date: @json($estimatedDeliveryDate),
                    @if (! empty($reviewProducts))
                    products: @json($reviewProducts),
                    @endif
                });
            });
        };
    </script>
@endif
@endpush

@section('content')
<div class="vr-section py-4 py-lg-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="vr-status-card text-center">
                    <div class="vr-status-header">
                        <div class="vr-status-icon-wrap success">
                            <i class="ri-checkbox-circle-fill"></i>
                        </div>
                        <h2 class="fw-bold mb-1">Order Confirmed!</h2>
                        <p class="text-muted small mb-3">Thank you for your purchase. We're processing your order.</p>
                        
                        <div class="d-inline-block px-3 py-1 bg-light rounded-pill border mb-3">
                            <span class="small fw-semibold text-muted">Order Number:</span>
                            <span class="small fw-bold text-dark ms-1">#{{ $order->order_number }}</span>
                        </div>
                    </div>

                    <div class="p-4 bg-light border-top border-bottom text-start">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold text-dark small"><i class="ri-shopping-bag-line me-1 text-success"></i> Order Details</span>
                            <span class="vr-type-chip">{{ $order->items->count() }} {{ Str::plural('item', $order->items->count()) }}</span>
                        </div>

                        <div class="d-flex justify-content-between small mb-2 text-muted">
                            <span>Order Total</span>
                            <span class="fw-bold text-dark fs-6">{{ format_price($order->grand_total) }}</span>
                        </div>

                        @if ((float) $order->prepaid_discount > 0)
                            <div class="d-flex justify-content-between small mb-2 text-success">
                                <span>Prepaid Discount</span>
                                <span class="fw-semibold">- {{ format_price($order->prepaid_discount) }}</span>
                            </div>
                        @endif

                        <div class="d-flex justify-content-between small mb-2 text-muted">
                            <span>Payment Method</span>
                            <span class="fw-semibold text-dark text-capitalize">{{ str_replace('_', ' ', $order->payment_method) }}</span>
                        </div>

                        <div class="d-flex justify-content-between small mb-2 text-muted">
                            <span>Order Status</span>
                            <span class="vr-badge-pill os-{{ $order->order_status }}">{{ ucfirst($order->order_status) }}</span>
                        </div>

                        @if ($order->shipping_address)
                            <div class="pt-3 border-top mt-3 small">
                                <span class="fw-semibold text-dark d-block mb-1"><i class="ri-map-pin-line me-1 text-success"></i> Delivery Address</span>
                                <div class="text-muted">
                                    {{ $order->shipping_address['full_name'] ?? '' }} &middot; {{ $order->shipping_address['mobile'] ?? '' }}<br>
                                    {{ $order->shipping_address['address_line1'] ?? '' }}, {{ $order->shipping_address['city'] ?? '' }}, {{ $order->shipping_address['state'] ?? '' }} - {{ $order->shipping_address['pincode'] ?? '' }}
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="p-4 d-flex flex-column align-items-center gap-3">
                        <div class="d-flex gap-2 w-100 justify-content-center flex-wrap">
                            <a href="{{ route('account.order', $order) }}" class="btn vr-app-btn px-4 py-2">
                                <i class="ri-file-list-3-line me-1"></i> View Order Details
                            </a>
                            <a href="{{ $order->trackingUrl() }}" class="btn vr-app-outline-btn px-4 py-2">
                                <i class="ri-map-pin-user-line me-1"></i> Track Delivery
                            </a>
                        </div>

                        <a href="{{ route('shop.index') }}" class="small text-muted vr-link-underline">
                            <i class="ri-arrow-left-line me-1"></i> Continue Shopping
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@if ($metaEventId)
    @php
        $_purchasePayload = [
            'value' => (float) $order->grand_total,
            'currency' => 'INR',
            'content_type' => 'product',
            'content_ids' => $order->items->map(fn ($item) => (string) $item->sku)->filter()->values()->all(),
            'contents' => $order->items->map(fn ($item) => [
                'id' => $item->sku,
                'quantity' => $item->quantity,
                'item_price' => (float) $item->unit_price,
            ])->values()->all(),
            'transaction_id' => $order->order_number,
        ];
    @endphp
    @push('scripts')
    <script nonce="{{ $cspNonce }}">
    fbq('track', 'Purchase', {!! json_encode($_purchasePayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, {eventID: {!! json_encode($metaEventId) !!}});
    </script>
    @endpush
@endif

@if ($shippingInfoPayload && $paymentInfoPayload)
    @push('scripts')
    <script nonce="{{ $cspNonce }}">
    window.dataLayer.push({!! json_encode($shippingInfoPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!});
    window.dataLayer.push({!! json_encode($paymentInfoPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!});
    </script>
    @endpush
@endif

@if ($purchasePayload)
    @push('scripts')
    <script nonce="{{ $cspNonce }}">
    window.dataLayer.push({!! json_encode($purchasePayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!});
    </script>
    @endpush
@endif

@if (!empty($openAiPixelId) && !empty($openAiEventPayload))
    @push('scripts')
    <script nonce="{{ $cspNonce }}">
    if (window.vrOpenAi) {
        window.vrOpenAi.fire('order_created', {!! json_encode($openAiEventPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, { event_id: {!! json_encode($openAiEventId) !!} });
    } else if (typeof window.oaiq === 'function') {
        window.oaiq('measure', 'order_created', {!! json_encode($openAiEventPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, { event_id: {!! json_encode($openAiEventId) !!} });
    }
    </script>
    @endpush
@endif

@push('scripts')
<script src="https://apis.google.com/js/platform.js?onload=renderOptIn" async defer nonce="{{ $cspNonce }}"></script>
<script nonce="{{ $cspNonce }}">
window.renderOptIn = function() {
    window.gapi.load('surveyoptin', function() {
        window.gapi.surveyoptin.render({
            "merchant_id": 5871190159,
            "order_id": @json((string) ($order->order_number ?? $order->id)),
            "email": @json((string) ($order->customer_email ?? $order->user?->email ?? '')),
            "delivery_country": "IN",
            "estimated_delivery_date": @json(now()->addDays(5)->format('Y-m-d'))
        });
    });
};
</script>
@endpush
