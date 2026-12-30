<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderStreak extends Model
{
    protected $fillable = [
        'user_id',
        'cycle_number',
        'target_count',
        'completed_count',
        'reward_amount',
        'reward_code',
        'status',
        'unlocked_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'cycle_number' => 'integer',
            'target_count' => 'integer',
            'completed_count' => 'integer',
            'reward_amount' => 'decimal:2',
            'unlocked_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderStreakEvent::class)->orderBy('id');
    }

    public function stampEvents(): HasMany
    {
        return $this->hasMany(OrderStreakEvent::class)->where('event_type', 'stamp')->orderBy('id');
    }

    public function remaining(): int
    {
        return max(0, (int) $this->target_count - (int) $this->completed_count);
    }

    public function percent(): int
    {
        $target = max(1, (int) $this->target_count);

        return min(100, (int) round(((int) $this->completed_count / $target) * 100));
    }
}
