<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStreakCode extends Model
{
    protected $fillable = [
        'code',
        'reward_amount',
        'status',
        'assigned_user_id',
        'order_streak_id',
        'assigned_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'reward_amount' => 'decimal:2',
            'assigned_at' => 'datetime',
        ];
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function streak(): BelongsTo
    {
        return $this->belongsTo(OrderStreak::class, 'order_streak_id');
    }
}
