<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStreakEvent extends Model
{
    protected $fillable = [
        'order_streak_id',
        'user_id',
        'order_id',
        'event_type',
        'order_amount',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'order_amount' => 'decimal:2',
        ];
    }

    public function streak(): BelongsTo
    {
        return $this->belongsTo(OrderStreak::class, 'order_streak_id');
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
