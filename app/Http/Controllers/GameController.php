<?php

namespace App\Http\Controllers;

use App\Models\GamePlay;
use App\Models\GameReward;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GameController extends Controller
{
    private function isGameEnabled(string $gameType): bool
    {
        $cfg = json_decode((string) Setting::where('key', 'games_config_' . $gameType)->value('value'), true) ?: [];

        return ($cfg['is_enabled'] ?? true) !== false;
    }

    public function index(Request $request): View
    {
        $keys = array_values(array_filter(
            array_keys(GameReward::GAME_TYPES),
            fn(string $k) => $this->isGameEnabled($k)
        ));
        shuffle($keys);

        $rewardsByGame = GameReward::where('is_active', true)->get()->groupBy('game_type');

        $user = auth('web')->user();
        $recentPlay = null;
        if ($user) {
            $recentPlay = GamePlay::where(function ($q) use ($user) {
                $q->where('user_id', $user->id);
                if ($user->phone) {
                    $q->orWhere('phone', $user->phone);
                }
            })
                ->where('played_at', '>=', now()->subDays(7))
                ->latest('played_at')
                ->first();
        }

        return view('storefront.games.index', [
            'shuffledGames' => $keys,
            'gameTypes' => GameReward::GAME_TYPES,
            'rewardsByGame' => $rewardsByGame,
            'recentPlay' => $recentPlay,
            'isLoggedIn' => (bool) $user,
        ]);
    }

    public function play(Request $request): JsonResponse
    {
        $user = auth('web')->user();
        if (! $user) {
            return response()->json([
                'ok' => false,
                'require_login' => true,
                'message' => 'Please login via WhatsApp OTP to play and claim your reward.',
            ], 401);
        }

        $validated = $request->validate([
            'game_type' => 'required|in:' . implode(',', array_keys(GameReward::GAME_TYPES)),
        ]);

        if (! $this->isGameEnabled($validated['game_type'])) {
            return response()->json([
                'ok' => false,
                'message' => 'This game is currently disabled.',
            ], 422);
        }

        $recentPlay = GamePlay::where(function ($q) use ($user) {
            $q->where('user_id', $user->id);
            if ($user->phone) {
                $q->orWhere('phone', $user->phone);
            }
        })
            ->where('played_at', '>=', now()->subDays(7))
            ->latest('played_at')
            ->first();

        if ($recentPlay) {
            return response()->json([
                'ok' => false,
                'already_played' => true,
                'message' => 'You already played! Next play available on ' . $recentPlay->played_at->addDays(7)->format('d M Y') . '.',
                'coupon_code' => $recentPlay->coupon_code,
                'reward_title' => $recentPlay->reward_title,
            ], 429);
        }

        $rewards = GameReward::where('game_type', $validated['game_type'])
            ->where('is_active', true)
            ->get();

        if ($rewards->isEmpty()) {
            $rewards = GameReward::where('is_active', true)->get();
        }

        if ($rewards->isEmpty()) {
            return response()->json([
                'ok' => false,
                'message' => 'No active rewards configured right now.',
            ], 422);
        }

        $totalWeight = max(1, (int) $rewards->sum('weight'));
        $rand = random_int(1, $totalWeight);
        $running = 0;
        $won = $rewards->first();
        foreach ($rewards as $r) {
            $running += max(1, (int) $r->weight);
            if ($rand <= $running) {
                $won = $r;
                break;
            }
        }

        GamePlay::create([
            'user_id' => $user->id,
            'phone' => $user->phone,
            'game_type' => $validated['game_type'],
            'game_reward_id' => $won->id,
            'reward_title' => $won->title,
            'coupon_code' => $won->coupon_code,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'played_at' => now(),
            'expires_at' => $won->valid_days ? now()->addDays($won->valid_days) : null,
        ]);

        return response()->json([
            'ok' => true,
            'reward' => [
                'id' => $won->id,
                'title' => $won->title,
                'subtitle' => $won->subtitle,
                'reward_type' => $won->reward_type,
                'coupon_code' => $won->coupon_code,
                'image' => $won->image ? image_url($won->image) : null,
            ],
        ]);
    }

    public function previewReward(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'game_type' => 'required|in:' . implode(',', array_keys(GameReward::GAME_TYPES)),
            'reward_id' => 'nullable|integer',
        ]);

        if (! $this->isGameEnabled($validated['game_type'])) {
            return response()->json([
                'ok' => false,
                'message' => 'This game is currently disabled.',
            ], 422);
        }

        $won = null;
        if (!empty($validated['reward_id'])) {
            $won = GameReward::where('id', $validated['reward_id'])->where('is_active', true)->first();
        }

        if (!$won) {
            $rewards = GameReward::where('game_type', $validated['game_type'])
                ->where('is_active', true)
                ->get();

            if ($rewards->isEmpty()) {
                $rewards = GameReward::where('is_active', true)->get();
            }

            if ($rewards->isEmpty()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'No active rewards configured right now.',
                ], 422);
            }

            $totalWeight = max(1, (int) $rewards->sum('weight'));
            $rand = random_int(1, $totalWeight);
            $running = 0;
            $won = $rewards->first();
            foreach ($rewards as $r) {
                $running += max(1, (int) $r->weight);
                if ($rand <= $running) {
                    $won = $r;
                    break;
                }
            }
        }

        $request->session()->put('pending_game_reward', [
            'game_type' => $validated['game_type'],
            'game_reward_id' => $won->id,
        ]);

        return response()->json([
            'ok' => true,
            'reward' => [
                'id' => $won->id,
                'title' => $won->title,
                'subtitle' => $won->subtitle,
                'reward_type' => $won->reward_type,
                'valid_days' => $won->valid_days,
                'image' => $won->image ? image_url($won->image) : null,
            ],
        ]);
    }

    public function claim(Request $request): JsonResponse
    {
        $user = auth('web')->user();
        if (! $user) {
            return response()->json([
                'ok' => false,
                'require_login' => true,
                'message' => 'Please login via WhatsApp OTP to claim your reward.',
            ], 401);
        }

        $pending = $request->session()->pull('pending_game_reward');
        if (! $pending || empty($pending['game_reward_id'])) {
            return response()->json([
                'ok' => false,
                'message' => 'No pending reward found to claim.',
            ], 404);
        }

        $recentPlay = GamePlay::where(function ($q) use ($user) {
            $q->where('user_id', $user->id);
            if ($user->phone) {
                $q->orWhere('phone', $user->phone);
            }
        })
            ->where('played_at', '>=', now()->subDays(7))
            ->latest('played_at')
            ->first();

        if ($recentPlay) {
            return response()->json([
                'ok' => false,
                'already_played' => true,
                'message' => 'You already played! Next play available on ' . $recentPlay->played_at->addDays(7)->format('d M Y') . '.',
                'coupon_code' => $recentPlay->coupon_code,
                'reward_title' => $recentPlay->reward_title,
                'coupons_url' => route('account.coupons'),
            ], 429);
        }

        $won = GameReward::find($pending['game_reward_id']);
        if (! $won) {
            return response()->json([
                'ok' => false,
                'message' => 'Reward is no longer available.',
            ], 404);
        }

        $expiresAt = $won->valid_days ? now()->addDays($won->valid_days) : null;

        GamePlay::create([
            'user_id' => $user->id,
            'phone' => $user->phone,
            'game_type' => $pending['game_type'] ?? $won->game_type,
            'game_reward_id' => $won->id,
            'reward_title' => $won->title,
            'coupon_code' => $won->coupon_code,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'played_at' => now(),
            'expires_at' => $expiresAt,
        ]);

        return response()->json([
            'ok' => true,
            'reward' => [
                'id' => $won->id,
                'title' => $won->title,
                'subtitle' => $won->subtitle,
                'reward_type' => $won->reward_type,
                'coupon_code' => $won->coupon_code,
                'expires_at' => $expiresAt ? $expiresAt->format('d M Y') : null,
                'image' => $won->image ? image_url($won->image) : null,
            ],
            'coupons_url' => route('account.coupons'),
        ]);
    }
}
