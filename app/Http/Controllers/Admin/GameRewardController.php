<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GamePlay;
use App\Models\GameReward;
use App\Models\Setting;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class GameRewardController extends Controller
{
    public function index(Request $request): View
    {
        $gameTypes = GameReward::GAME_TYPES;
        $activeTab = $request->query('tab', 'spin_wheel');
        if (!array_key_exists($activeTab, $gameTypes) && $activeTab !== 'winners') {
            $activeTab = 'spin_wheel';
        }

        $rewards = GameReward::orderBy('game_type')->orderByDesc('id')->get();
        $tabRewards = $activeTab !== 'winners' ? $rewards->where('game_type', $activeTab)->values() : collect();
        $plays = GamePlay::with('user')->orderByDesc('played_at')->limit(50)->get();

        $configs = [];
        foreach (array_keys($gameTypes) as $gt) {
            $rawCfg = json_decode((string) Setting::where('key', 'games_config_' . $gt)->value('value'), true) ?: [];
            if ($gt === 'mystery_box' && !empty($rawCfg['boxes'])) {
                foreach ($rawCfg['boxes'] as &$box) {
                    $box['image_url'] = !empty($box['image']) ? image_url($box['image']) : null;
                }
                unset($box);
            }
            $configs[$gt] = $rawCfg;
        }

        $testPayload = null;
        if ($activeTab !== 'winners') {
            $mapReward = fn(GameReward $r) => [
                'id' => $r->id,
                'game_type' => $r->game_type,
                'title' => $r->title,
                'subtitle' => $r->subtitle,
                'reward_type' => $r->reward_type,
                'coupon_code' => $r->coupon_code,
                'color' => $r->color,
                'weight' => max(1, (int) $r->weight),
                'valid_days' => $r->valid_days,
                'image' => $r->image ? image_url($r->image) : null,
            ];

            $activeRewards = $rewards->where('is_active', true)->values();
            $ings = \App\Models\Ingredient::limit(20)->get(['name', 'image'])->map(fn($i) => [
                'name' => $i->name,
                'image' => $i->image ? image_url($i->image) : null,
            ])->values()->all();

            $testPayload = [
                'gameType' => $activeTab,
                'config' => $configs[$activeTab] ?? [],
                'rewards' => $activeRewards->where('game_type', $activeTab)->values()->map($mapReward)->all(),
                'fallbackRewards' => $activeRewards->map($mapReward)->all(),
                'rewardsById' => $activeRewards->mapWithKeys(fn(GameReward $r) => [$r->id => $mapReward($r)])->all(),
                'ingredients' => count($ings) >= 2 ? $ings : [
                    ['name' => 'Amla', 'image' => null],
                    ['name' => 'Neem', 'image' => null],
                    ['name' => 'Tulsi', 'image' => null],
                ],
                'couponsUrl' => route('account.coupons'),
            ];
        }

        return view('admin.games.index', compact('rewards', 'tabRewards', 'plays', 'gameTypes', 'activeTab', 'configs', 'testPayload'));
    }

    public function store(Request $request, ImageUploadService $webp): RedirectResponse
    {
        $validated = $request->validate([
            'game_type' => 'required|in:' . implode(',', array_keys(GameReward::GAME_TYPES)),
            'title' => 'required|string|max:150',
            'subtitle' => 'nullable|string|max:255',
            'reward_type' => 'required|in:coupon,free_product',
            'coupon_code' => 'required|string|max:80',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:8192',
            'color' => 'nullable|string|max:120',
            'weight' => 'nullable|integer|min:1|max:1000',
            'valid_days' => 'nullable|integer|min:1|max:3650',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $webp->storeAsWebp($request->file('image'), 'games');
        }
        $validated['weight'] = (int) ($validated['weight'] ?? 10);
        $validated['is_active'] = $request->boolean('is_active', true);

        GameReward::create($validated);
        Cache::forget('vr_games_popup_config_v2');

        return back()->with('success', 'Game reward added.');
    }

    public function update(Request $request, GameReward $reward, ImageUploadService $webp): RedirectResponse
    {
        $validated = $request->validate([
            'game_type' => 'required|in:' . implode(',', array_keys(GameReward::GAME_TYPES)),
            'title' => 'required|string|max:150',
            'subtitle' => 'nullable|string|max:255',
            'reward_type' => 'required|in:coupon,free_product',
            'coupon_code' => 'required|string|max:80',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:8192',
            'color' => 'nullable|string|max:120',
            'weight' => 'nullable|integer|min:1|max:1000',
            'valid_days' => 'nullable|integer|min:1|max:3650',
        ]);

        if ($request->hasFile('image')) {
            if ($reward->image) {
                Storage::disk('s3')->delete($reward->image);
            }
            $validated['image'] = $webp->storeAsWebp($request->file('image'), 'games');
        } else {
            unset($validated['image']);
        }
        $validated['weight'] = (int) ($validated['weight'] ?? 10);
        $validated['is_active'] = $request->boolean('is_active');

        $reward->update($validated);
        Cache::forget('vr_games_popup_config_v2');

        return back()->with('success', 'Game reward updated.');
    }

    public function updateGameConfig(Request $request, string $gameType, ImageUploadService $webp): RedirectResponse
    {
        if (!array_key_exists($gameType, GameReward::GAME_TYPES)) {
            abort(404);
        }

        $existing = json_decode((string) Setting::where('key', 'games_config_' . $gameType)->value('value'), true) ?: [];
        $data = [
            'is_enabled' => array_key_exists('is_enabled', $existing) ? (bool) $existing['is_enabled'] : true,
            'modal_title' => $request->input('modal_title', ''),
            'modal_desc' => $request->input('modal_desc', ''),
        ];

        if ($gameType === 'mystery_box') {
            $boxes = [];
            for ($i = 0; $i < 3; $i++) {
                $img = $existing['boxes'][$i]['image'] ?? null;
                if ($request->hasFile("boxes.{$i}.image")) {
                    if ($img) {
                        Storage::disk('s3')->delete($img);
                    }
                    $img = $webp->storeAsWebp($request->file("boxes.{$i}.image"), 'games');
                }
                $boxes[] = [
                    'title' => (string) $request->input("boxes.{$i}.title", 'Gift Box ' . ($i + 1)),
                    'reward_id' => $request->input("boxes.{$i}.reward_id") ? (int) $request->input("boxes.{$i}.reward_id") : null,
                    'image' => $img,
                ];
            }
            $data['boxes'] = $boxes;
        } elseif ($gameType === 'quiz') {
            $questions = [];
            for ($i = 0; $i < 3; $i++) {
                $opts = [];
                for ($o = 0; $o < 4; $o++) {
                    $opts[] = (string) $request->input("questions.{$i}.options.{$o}", 'Option ' . ($o + 1));
                }
                $questions[] = [
                    'question' => (string) $request->input("questions.{$i}.question", 'Question ' . ($i + 1)),
                    'options' => $opts,
                    'correct' => (int) $request->input("questions.{$i}.correct", 0),
                ];
            }
            $data['questions'] = $questions;
        } elseif ($gameType === 'scratch_card') {
            $data['scratch_color'] = (string) $request->input('scratch_color', '#d49b24');
            $data['scratch_text'] = (string) $request->input('scratch_text', 'Scratch Here to Reveal!');
        }

        Setting::updateOrCreate(
            ['key' => 'games_config_' . $gameType],
            ['value' => json_encode($data), 'group' => 'games']
        );
        Cache::forget('vr_games_popup_config_v2');

        return redirect()->route('admin.games.index', ['tab' => $gameType])->with('success', 'Game configuration saved.');
    }

    public function toggleGame(Request $request, string $gameType): RedirectResponse
    {
        if (!array_key_exists($gameType, GameReward::GAME_TYPES)) {
            abort(404);
        }

        $existing = json_decode((string) Setting::where('key', 'games_config_' . $gameType)->value('value'), true) ?: [];
        $enabled = $request->boolean('is_enabled');
        $existing['is_enabled'] = $enabled;

        Setting::updateOrCreate(
            ['key' => 'games_config_' . $gameType],
            ['value' => json_encode($existing), 'group' => 'games']
        );
        Cache::forget('vr_games_popup_config_v2');

        $label = GameReward::GAME_TYPES[$gameType];

        return redirect()
            ->route('admin.games.index', ['tab' => $gameType])
            ->with('success', $label . ' ' . ($enabled ? 'enabled' : 'disabled') . ' on storefront.');
    }

    public function destroy(GameReward $reward): RedirectResponse
    {
        if ($reward->image) {
            Storage::disk('s3')->delete($reward->image);
        }
        $reward->delete();
        Cache::forget('vr_games_popup_config_v2');

        return back()->with('success', 'Game reward deleted.');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'quiz_question' => 'required|string|max:200',
            'quiz_options' => 'required|array|size:3',
            'quiz_options.*' => 'required|string|max:100',
            'mystery_boxes' => 'required|array|size:3',
            'mystery_boxes.*' => 'required|string|max:80',
        ]);

        Setting::updateOrCreate(['key' => 'games_quiz_question'], ['value' => $validated['quiz_question'], 'group' => 'games']);
        Setting::updateOrCreate(['key' => 'games_quiz_options'], ['value' => json_encode(array_values($validated['quiz_options'])), 'group' => 'games']);
        Setting::updateOrCreate(['key' => 'games_mystery_boxes'], ['value' => json_encode(array_values($validated['mystery_boxes'])), 'group' => 'games']);

        return back()->with('success', 'Game customization settings saved.');
    }
}
