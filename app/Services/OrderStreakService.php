<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStreak;
use App\Models\OrderStreakCode;
use App\Models\OrderStreakEvent;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderStreakService
{
    /**
     * @return array{enabled:bool,target:int,reward_amount:float,min_order_value:float,expiry_days:int}
     */
    public function config(): array
    {
        $enabled = Setting::where('key', 'streak_enabled')->value('value');

        return [
            'enabled' => $enabled === null ? true : $enabled !== '0',
            'target' => max(1, (int) (Setting::where('key', 'streak_target')->value('value') ?: 7)),
            'reward_amount' => max(1, (float) (Setting::where('key', 'streak_reward_amount')->value('value') ?: 499)),
            'min_order_value' => max(0, (float) (Setting::where('key', 'streak_min_order_value')->value('value') ?: 299)),
            'expiry_days' => max(1, (int) (Setting::where('key', 'streak_expiry_days')->value('value') ?: 30)),
        ];
    }

    /**
     * Record a stamp when an order transitions to delivered.
     * Fully idempotent via unique order_id on order_streak_events.
     */
    public function recordDelivered(Order $order): ?OrderStreak
    {
        $cfg = $this->config();
        if (! $cfg['enabled'] || ! $order->user_id || $order->order_status !== 'delivered') {
            return null;
        }

        $grandTotal = (float) $order->grand_total;
        if ($grandTotal < $cfg['min_order_value']) {
            return null;
        }

        // Prevent streak reward orders themselves from earning a new stamp
        if (! empty($order->coupon_code)) {
            $usedStreakCode = OrderStreakCode::where('code', strtoupper(trim($order->coupon_code)))->exists();
            if ($usedStreakCode) {
                return null;
            }
        }

        // Already recorded (delivered webhook retry or status re-save)
        if (OrderStreakEvent::where('order_id', $order->id)->exists()) {
            return null;
        }

        try {
            return DB::transaction(function () use ($order, $cfg, $grandTotal) {
                if (OrderStreakEvent::where('order_id', $order->id)->lockForUpdate()->exists()) {
                    return null;
                }

                $streak = OrderStreak::where('user_id', $order->user_id)
                    ->where('status', 'in_progress')
                    ->lockForUpdate()
                    ->first();

                if (! $streak) {
                    $lastCycle = (int) OrderStreak::where('user_id', $order->user_id)->max('cycle_number');
                    $streak = OrderStreak::create([
                        'user_id' => $order->user_id,
                        'cycle_number' => $lastCycle + 1,
                        'target_count' => $cfg['target'],
                        'completed_count' => 0,
                        'reward_amount' => $cfg['reward_amount'],
                        'status' => 'in_progress',
                    ]);
                }

                OrderStreakEvent::create([
                    'order_streak_id' => $streak->id,
                    'user_id' => $order->user_id,
                    'order_id' => $order->id,
                    'event_type' => 'stamp',
                    'order_amount' => $grandTotal,
                    'note' => "Order {$order->order_number} delivered",
                ]);

                $newCount = (int) $streak->completed_count + 1;
                $streak->completed_count = $newCount;

                if ($newCount >= (int) $streak->target_count) {
                    $codeRow = OrderStreakCode::where('status', 'available')
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->first();

                    if ($codeRow) {
                        $codeRow->update([
                            'status' => 'assigned',
                            'assigned_user_id' => $order->user_id,
                            'order_streak_id' => $streak->id,
                            'assigned_at' => now(),
                        ]);

                        $streak->reward_code = $codeRow->code;
                        $streak->reward_amount = (float) $codeRow->reward_amount ?: $cfg['reward_amount'];
                        $streak->status = 'reward_unlocked';
                        $streak->unlocked_at = now();
                        $streak->expires_at = now()->addDays($cfg['expiry_days']);
                    } else {
                        // Pool temporarily empty — mark awaiting_code so admin can assign once replenished
                        $streak->status = 'awaiting_code';
                        $streak->unlocked_at = now();
                    }
                    $streak->save();

                    // Immediately open fresh next cycle (0 / 7)
                    OrderStreak::create([
                        'user_id' => $order->user_id,
                        'cycle_number' => (int) $streak->cycle_number + 1,
                        'target_count' => $cfg['target'],
                        'completed_count' => 0,
                        'reward_amount' => $cfg['reward_amount'],
                        'status' => 'in_progress',
                    ]);
                } else {
                    $streak->save();
                }

                return $streak;
            });
        } catch (\Throwable $e) {
            Log::warning('OrderStreakService: failed to record delivery stamp', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Reverse a stamp if a delivered order is returned/refunded before its streak finishes.
     */
    public function reverseOrder(Order $order, string $reason = 'Order returned'): void
    {
        try {
            DB::transaction(function () use ($order, $reason) {
                $event = OrderStreakEvent::where('order_id', $order->id)
                    ->where('event_type', 'stamp')
                    ->lockForUpdate()
                    ->first();

                if (! $event) {
                    return;
                }

                $streak = OrderStreak::where('id', $event->order_streak_id)->lockForUpdate()->first();
                if (! $streak || $streak->status !== 'in_progress') {
                    return;
                }

                $event->update([
                    'event_type' => 'reversal',
                    'note' => $reason,
                ]);

                $streak->completed_count = max(0, (int) $streak->completed_count - 1);
                $streak->save();
            });
        } catch (\Throwable $e) {
            Log::warning('OrderStreakService: failed to reverse stamp', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Assign the next available single-use Fastrr code to an awaiting_code streak.
     */
    public function assignCodeToPendingStreak(OrderStreak $streak): ?OrderStreakCode
    {
        $cfg = $this->config();

        return DB::transaction(function () use ($streak, $cfg) {
            $locked = OrderStreak::where('id', $streak->id)->lockForUpdate()->first();
            if (! $locked || $locked->status !== 'awaiting_code') {
                return null;
            }

            $codeRow = OrderStreakCode::where('status', 'available')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (! $codeRow) {
                return null;
            }

            $codeRow->update([
                'status' => 'assigned',
                'assigned_user_id' => $locked->user_id,
                'order_streak_id' => $locked->id,
                'assigned_at' => now(),
            ]);

            $locked->update([
                'reward_code' => $codeRow->code,
                'reward_amount' => (float) $codeRow->reward_amount ?: $cfg['reward_amount'],
                'status' => 'reward_unlocked',
                'expires_at' => now()->addDays($cfg['expiry_days']),
            ]);

            return $codeRow;
        });
    }

    /**
     * Data bundle for Customer Dashboard & My Coupons UI.
     */
    public function userSummary(int $userId): array
    {
        $cfg = $this->config();

        $activeStreak = OrderStreak::with(['stampEvents.order:id,order_number,grand_total'])
            ->where('user_id', $userId)
            ->where('status', 'in_progress')
            ->latest('cycle_number')
            ->first();

        $unlockedRewards = OrderStreak::where('user_id', $userId)
            ->whereIn('status', ['reward_unlocked', 'awaiting_code'])
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            })
            ->latest('unlocked_at')
            ->get();

        return [
            'config' => $cfg,
            'active' => $activeStreak,
            'completed_count' => (int) ($activeStreak?->completed_count ?? 0),
            'target_count' => (int) ($activeStreak?->target_count ?? $cfg['target']),
            'reward_amount' => (float) ($activeStreak?->reward_amount ?? $cfg['reward_amount']),
            'cycle_number' => (int) ($activeStreak?->cycle_number ?? 1),
            'stamps' => $activeStreak ? $activeStreak->stampEvents : collect(),
            'rewards' => $unlockedRewards,
        ];
    }
}
