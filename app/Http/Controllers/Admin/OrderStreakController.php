<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderStreak;
use App\Models\OrderStreakCode;
use App\Models\Setting;
use App\Services\OrderStreakService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderStreakController extends Controller
{
    public function index(Request $request, OrderStreakService $service): View
    {
        $tab = $request->query('tab', 'codes');
        $cfg = $service->config();

        $codesQuery = OrderStreakCode::with(['assignedUser:id,name,email,phone', 'streak:id,cycle_number']);
        if ($tab === 'codes') {
            if ($search = trim((string) $request->input('search'))) {
                $codesQuery->where(function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhereHas('assignedUser', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
                });
            }
            if ($request->filled('status')) {
                $codesQuery->where('status', $request->input('status'));
            }
        }
        $codes = $codesQuery->orderByRaw("CASE WHEN status = 'available' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'codes_page')
            ->withQueryString();

        $streaksQuery = OrderStreak::with(['user:id,name,email,phone'])->withCount('stampEvents');
        if ($tab === 'streaks') {
            if ($search = trim((string) $request->input('search'))) {
                $streaksQuery->where(function ($q) use ($search) {
                    $q->where('reward_code', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
                });
            }
            if ($request->filled('status')) {
                $streaksQuery->where('status', $request->input('status'));
            }
        }
        $streaks = $streaksQuery->orderByRaw("CASE WHEN status = 'awaiting_code' THEN 0 WHEN status = 'reward_unlocked' THEN 1 ELSE 2 END")
            ->orderByDesc('updated_at')
            ->paginate(20, ['*'], 'streaks_page')
            ->withQueryString();

        $stats = [
            'available_codes' => OrderStreakCode::where('status', 'available')->count(),
            'assigned_codes' => OrderStreakCode::where('status', 'assigned')->count(),
            'unlocked_streaks' => OrderStreak::where('status', 'reward_unlocked')->count(),
            'awaiting_code' => OrderStreak::where('status', 'awaiting_code')->count(),
            'active_streaks' => OrderStreak::where('status', 'in_progress')->where('completed_count', '>', 0)->count(),
        ];

        return view('admin.order-streaks.index', compact('tab', 'cfg', 'codes', 'streaks', 'stats'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'streak_target' => 'required|integer|min:1|max:50',
            'streak_reward_amount' => 'required|numeric|min:1|max:50000',
            'streak_min_order_value' => 'required|numeric|min:0|max:50000',
            'streak_expiry_days' => 'required|integer|min:1|max:365',
        ]);

        $pairs = [
            'streak_enabled' => $request->boolean('streak_enabled') ? '1' : '0',
            'streak_target' => (string) $validated['streak_target'],
            'streak_reward_amount' => (string) $validated['streak_reward_amount'],
            'streak_min_order_value' => (string) $validated['streak_min_order_value'],
            'streak_expiry_days' => (string) $validated['streak_expiry_days'],
        ];

        foreach ($pairs as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        return redirect()->route('admin.order-streaks.index', ['tab' => 'settings'])
            ->with('success', '7-Order Streak settings saved.');
    }

    public function storeCodes(Request $request, OrderStreakService $service): RedirectResponse
    {
        $validated = $request->validate([
            'codes_text' => 'required|string',
            'reward_amount' => 'required|numeric|min:1|max:50000',
            'notes' => 'nullable|string|max:255',
        ]);

        $lines = preg_split('/[\r\n,;]+/', $validated['codes_text']) ?: [];
        $added = 0;
        $skipped = 0;

        foreach ($lines as $raw) {
            $code = strtoupper(trim($raw));
            if ($code === '') {
                continue;
            }
            if (strlen($code) > 100 || OrderStreakCode::where('code', $code)->exists()) {
                $skipped++;
                continue;
            }
            OrderStreakCode::create([
                'code' => $code,
                'reward_amount' => (float) $validated['reward_amount'],
                'status' => 'available',
                'notes' => $validated['notes'] ?? null,
            ]);
            $added++;
        }

        // Auto-fulfill any customers waiting for a code!
        $fulfilled = 0;
        $waiting = OrderStreak::where('status', 'awaiting_code')->orderBy('unlocked_at')->get();
        foreach ($waiting as $ws) {
            if ($service->assignCodeToPendingStreak($ws)) {
                $fulfilled++;
            } else {
                break;
            }
        }

        $msg = "Added {$added} unique Fastrr code(s)";
        if ($skipped > 0) {
            $msg .= " ({$skipped} duplicate/skipped)";
        }
        if ($fulfilled > 0) {
            $msg .= ". Auto-assigned to {$fulfilled} waiting customer streak(s)!";
        }

        return redirect()->route('admin.order-streaks.index', ['tab' => 'codes'])
            ->with('success', $msg);
    }

    public function destroyCode(OrderStreakCode $code): RedirectResponse
    {
        if ($code->status === 'assigned') {
            return back()->with('error', 'Cannot delete an already assigned reward code.');
        }

        $code->delete();

        return back()->with('success', "Unused code {$code->code} removed from pool.");
    }

    public function assignPending(OrderStreak $streak, OrderStreakService $service): RedirectResponse
    {
        $assigned = $service->assignCodeToPendingStreak($streak);
        if (! $assigned) {
            return back()->with('error', 'No available codes left in pool. Add more Fastrr codes first.');
        }

        return back()->with('success', "Assigned code {$assigned->code} to {$streak->user?->name}.");
    }
}
