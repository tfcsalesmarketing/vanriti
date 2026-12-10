<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FastCheckoutDropoff extends Model
{
    protected $fillable = [
        'user_id',
        'order_id',
        'fastrr_order_id',
        'fastrr_cart_id',
        'event_type',
        'status',
        'checkout_stage',
        'dropoff_reason',
        'customer_name',
        'customer_phone',
        'customer_email',
        'cart_total',
        'items_count',
        'items',
        'checkout_url',
        'source',
        'is_recovered',
        'recovered_at',
        'whatsapp_recovery_sent_at',
        'raw_payload',
        'dropped_at',
    ];

    protected function casts(): array
    {
        return [
            'cart_total' => 'decimal:2',
            'items_count' => 'integer',
            'items' => 'array',
            'is_recovered' => 'boolean',
            'recovered_at' => 'datetime',
            'whatsapp_recovery_sent_at' => 'datetime',
            'raw_payload' => 'array',
            'dropped_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
