<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GamePlay extends Model
{
    protected $fillable = [
        'user_id',
        'phone',
        'game_type',
        'game_reward_id',
        'reward_title',
        'coupon_code',
        'ip_address',
        'user_agent',
        'played_at',
        'expires_at',
    ];

    protected $casts = [
        'played_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reward(): BelongsTo
    {
        return $this->belongsTo(GameReward::class, 'game_reward_id');
    }
}
