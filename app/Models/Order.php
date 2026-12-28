<?php

namespace App\Models;

use App\Services\GstService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\URL;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'user_id',
        'billing_name',
        'billing_mobile',
        'billing_address_line1',
        'billing_address_line2',
        'billing_landmark',
        'billing_city',
        'billing_state',
        'billing_pincode',
        'billing_country',
        'shipping_name',
        'shipping_mobile',
        'shipping_address_line1',
        'shipping_address_line2',
        'shipping_landmark',
        'shipping_city',
        'shipping_state',
        'shipping_pincode',
        'shipping_country',
        'is_billing_same',
        'subtotal',
        'taxable_amount',
        'discount_amount',
        'coupon_discount',
        'prepaid_discount',
        'coupon_code',
        'coupon_type',
        'coupon_value',
        'shipping_charge',
        'shipping_method',
        'tax_amount',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'grand_total',
        'amount_due',
        'amount_paid',
        'payment_method',
        'payment_status',
        'checkout_source',
        'fast_checkout_provider',
        'fast_checkout_order_id',
        'fast_checkout_cart_id',
        'whatsapp_confirmation_sent_at',
        'whatsapp_recovery_sent_at',
        'whatsapp_shipped_sent_at',
        'whatsapp_delivered_sent_at',
        'invoice_number',
        'invoice_url',
        'invoice_pdf_path',
        'invoice_generated_at',
        'order_status',
        'cancellation_reason',
        'tracking_url',
        'internal_notes',
        'cancelled_at',
        'oppref',
        'attribution_source',
        'attribution_campaign',
        'attribution_medium',
    ];

    public function whatsAppCheckoutSession(): HasOne
    {
        return $this->hasOne(WhatsAppCheckoutSession::class);
    }

    protected function casts(): array
    {
        return [
            'is_billing_same' => 'boolean',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'coupon_discount' => 'decimal:2',
            'prepaid_discount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'amount_due' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'cancelled_at' => 'datetime',
            'whatsapp_confirmation_sent_at' => 'datetime',
            'whatsapp_recovery_sent_at' => 'datetime',
            'whatsapp_shipped_sent_at' => 'datetime',
            'whatsapp_delivered_sent_at' => 'datetime',
            'invoice_generated_at' => 'datetime',
        ];
    }

    public function hasPrepaidDiscount(): bool
    {
        return (float) $this->prepaid_discount > 0;
    }

    public function isPartialCod(): bool
    {
        return strtolower((string) $this->payment_method) === 'partial_cod';
    }

    public function isCodLike(): bool
    {
        return in_array(strtolower((string) $this->payment_method), ['cod', 'partial_cod'], true);
    }

    /**
     * Cash balance that the courier must collect upon delivery.
     * For Partial COD orders, this returns only the unpaid balance (amount_due),
     * never the full grand_total.
     */
    public function codCollectibleAmount(): float
    {
        if (! $this->isCodLike()) {
            return 0.0;
        }

        if (strtolower((string) $this->payment_status) === 'paid') {
            return 0.0;
        }

        $due = round((float) $this->amount_due, 2);
        if ($this->isPartialCod()) {
            return max(0.0, $due);
        }

        return $due > 0 ? $due : round((float) $this->grand_total, 2);
    }

    public function invoiceNumber(): string
    {
        return $this->invoice_number ?: 'INV-' . $this->order_number;
    }

    public function invoiceUrl(): ?string
    {
        if (empty($this->invoice_url)) {
            return null;
        }

        $v = $this->invoice_generated_at?->timestamp ?? $this->updated_at?->timestamp ?? time();

        return str_contains($this->invoice_url, '?')
            ? $this->invoice_url . '&v=' . $v
            : $this->invoice_url . '?v=' . $v;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderByDesc('created_at');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function returnRequests(): HasMany
    {
        return $this->hasMany(ReturnRequest::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeWithStatus($query, array $statuses)
    {
        return $query->whereIn('order_status', $statuses);
    }

    public function getBillingAddressLinesAttribute(): string
    {
        return implode(', ', array_filter([
            $this->billing_address_line1,
            $this->billing_address_line2,
            $this->billing_landmark,
            $this->billing_city,
            $this->billing_state,
            $this->billing_pincode,
            $this->billing_country,
        ]));
    }

    public function getShippingAddressLinesAttribute(): string
    {
        return implode(', ', array_filter([
            $this->shipping_address_line1,
            $this->shipping_address_line2,
            $this->shipping_landmark,
            $this->shipping_city,
            $this->shipping_state,
            $this->shipping_pincode,
            $this->shipping_country,
        ]));
    }

    public function getBillingAddressAttribute(): array
    {
        return [
            'full_name' => $this->billing_name,
            'mobile' => $this->billing_mobile,
            'address_line1' => $this->billing_address_line1,
            'address_line2' => $this->billing_address_line2,
            'landmark' => $this->billing_landmark,
            'city' => $this->billing_city,
            'state' => $this->billing_state,
            'pincode' => $this->billing_pincode,
            'country' => $this->billing_country,
        ];
    }

    public function getShippingAddressAttribute(): array
    {
        return [
            'full_name' => $this->shipping_name,
            'mobile' => $this->shipping_mobile,
            'address_line1' => $this->shipping_address_line1,
            'address_line2' => $this->shipping_address_line2,
            'landmark' => $this->shipping_landmark,
            'city' => $this->shipping_city,
            'state' => $this->shipping_state,
            'pincode' => $this->shipping_pincode,
            'country' => $this->shipping_country,
        ];
    }

    public function isCancellable(): bool
    {
        return in_array($this->order_status, ['pending', 'confirmed', 'processing']);
    }

    public function isReturnable(): bool
    {
        if ($this->order_status !== 'delivered') {
            return false;
        }

        // The advertised "N-day returns" window is enforced server-side, not
        // just displayed: an old delivery can no longer be returned even if the
        // storefront button is reachable.
        $windowDays = (int) setting('return_window_days', 7);

        if ($windowDays <= 0) {
            return true;
        }

        // The delivered status-history event is the anchor (there is no
        // delivered_at column on orders). Falling back to created_at, never
        // updated_at, keeps the window honest: a later payment or label update
        // must not silently extend it.
        $deliveredAt = $this->statusHistories->firstWhere('status', 'delivered')?->created_at
            ?? $this->created_at;

        return $deliveredAt !== null && $deliveredAt->gt(now()->subDays($windowDays));
    }

    /**
     * Guest-friendly signed tracking link (no login required). Safe to share via
     * email / WhatsApp; expires after the given number of days.
     */
    public function guestTrackingUrl(int $expiresInDays = 30): string
    {
        $mobile = $this->shipping_mobile ?: $this->billing_mobile;

        return URL::temporarySignedRoute('track.order', now()->addDays($expiresInDays), [
            'order' => $this->order_number,
            'mobile' => $mobile,
        ]);
    }

    /**
     * Customer-facing tracking URL.
     * Always resolves to the custom branded tracking page, never ShipMojo.
     */
    public function getTrackingUrlAttribute(?string $value): string
    {
        if (empty($value) || str_contains($value, 'shipmojo.com')) {
            return $this->trackingUrl();
        }

        return $value;
    }

    /**
     * Branded on-site tracking page for the customer (signed URL).
     */
    public function trackingUrl(): string
    {
        return $this->guestTrackingUrl();
    }

    /**
     * External direct carrier tracking URL (e.g. Delhivery, Ekart).
     * Never returns internal tracking routes.
     */
    public function externalTrackingUrl(): ?string
    {
        $shipment = $this->shipments->first();
        if (! $shipment) {
            return null;
        }

        $url = $shipment->tracking_url;
        if (! empty($url) && ! str_contains($url, 'shipmojo.com') && ! str_contains($url, '/track/')) {
            return $url;
        }

        // return \App\Services\DelhiveryService::resolveCarrierTrackingUrl($shipment->courier, $shipment->awb_number);
        return \App\Services\ShipMojoService::resolveCarrierTrackingUrl($shipment->courier, $shipment->awb_number);
    }

    /**
     * Guest-friendly review URL for the order or a specific line item.
     * Protected by phone number verification and expiration timestamp.
     */
    public function guestReviewUrl(?OrderItem $item = null, int $expiresInDays = 30): string
    {
        $mobile = $this->shipping_mobile ?: ($this->billing_mobile ?: ($this->guest_mobile ?: $this->user?->phone));

        return route('order.review', [
            'order' => $this->order_number,
            'mobile' => $mobile,
            'item' => $item?->id,
            'expires' => now()->addDays($expiresInDays)->timestamp,
        ]);
    }

    /**
     * Taxable (base) value for the invoice. Falls back to deriving from line items
     * for orders placed before the GST-inclusive fields were added.
     */
    public function getTaxableValueAttribute(): float
    {
        if ((float) ($this->attributes['taxable_amount'] ?? 0) > 0) {
            return (float) $this->attributes['taxable_amount'];
        }

        return round($this->items->sum(fn (OrderItem $item) => $item->taxable()), 2);
    }

    /**
     * Whether this order is an intra-state (CGST + SGST) shipment.
     */
    public function isIntraState(): bool
    {
        return app(GstService::class)->isIntraState((string) $this->shipping_state);
    }

    /**
     * Single GST rate when every line shares it (used for rate labels), else null.
     */
    public function uniformGstRate(): ?float
    {
        $rates = $this->items->pluck('gst_rate')->unique()->values();

        return $rates->count() === 1 ? (float) $rates->first() : null;
    }
}
