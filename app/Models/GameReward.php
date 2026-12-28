<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameReward extends Model
{
    public const GAME_TYPES = [
        'spin_wheel' => 'Spin & Win Wheel',
        'scratch_card' => 'Scratch & Win Card',
        'mystery_box' => 'Pick a Mystery Box',
        'memory_match' => 'Botanical Memory Match',
        'quiz' => '3-Step Skin/Hair Quiz',
    ];

    protected $fillable = [
        'game_type',
        'title',
        'subtitle',
        'reward_type',
        'coupon_code',
        'image',
        'color',
        'weight',
        'valid_days',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'weight' => 'integer',
        'valid_days' => 'integer',
    ];
}
