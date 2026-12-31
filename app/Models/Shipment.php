<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    protected $fillable = [
        'order_id',
        'courier',
        'tracking_number',
        'awb_number',
        'tracking_url',
        'shipping_method',
        'status',
        'weight',
        'dimensions',
        'shipped_at',
        'estimated_delivery',
        'delivered_at',
        'shipping_charge',
        'notes',
        'lr_number',
        'courier_service',
        // Ekart Elite Logistics fields
        'ekart_tracking_id',
        'ekart_vendor',
        'ekart_order_ref',
        'ekart_pushed_at',
    ];

    protected function casts(): array
    {
        return [
            'shipped_at' => 'datetime',
            'estimated_delivery' => 'datetime',
            'delivered_at' => 'datetime',
            'ekart_pushed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(ShipmentTrackingEvent::class)->orderByDesc('event_date');
    }

    public function isPushedToEkart(): bool
    {
        return ! empty($this->ekart_pushed_at) && ! empty($this->ekart_tracking_id);
    }

    public function hasAwb(): bool
    {
        return ! empty($this->awb_number) || ! empty($this->ekart_tracking_id);
    }

    public function ekartId(): ?string
    {
        return $this->ekart_tracking_id ?: ($this->awb_number ?: $this->tracking_number);
    }
}
