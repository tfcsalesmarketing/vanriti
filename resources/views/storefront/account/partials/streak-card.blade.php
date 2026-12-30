@php
    $streakUser = auth('web')->user();
    $streakSummary = $streakUser
        ? app(\App\Services\OrderStreakService::class)->userSummary($streakUser->id)
        : null;
    $streakCfg = $streakSummary['config'] ?? ['enabled' => false];
    $streakCompact = ! empty($compact);
    $streakShowRewards = ! isset($showRewards) || $showRewards;
@endphp

@if ($streakUser && ! empty($streakCfg['enabled']))
    @php
        $sCompleted = (int) ($streakSummary['completed_count'] ?? 0);
        $sTarget = max(1, (int) ($streakSummary['target_count'] ?? 7));
        $sReward = (float) ($streakSummary['reward_amount'] ?? 499);
        $sMinOrder = (float) ($streakCfg['min_order_value'] ?? 299);
        $sCycle = (int) ($streakSummary['cycle_number'] ?? 1);
        $sRemaining = max(0, $sTarget - $sCompleted);
        $sPercent = min(100, (int) round(($sCompleted / $sTarget) * 100));
        $sStamps = ($streakSummary['stamps'] ?? collect())->values();
        $sRewards = $streakSummary['rewards'] ?? collect();
    @endphp

    <div class="card border-0 shadow-sm mb-4 vr-streak-card" style="border-radius: 16px; overflow: hidden; border: 1px solid rgba(28,60,36,0.12) !important;">
        <div class="{{ $streakCompact ? 'p-3' : 'p-4' }}" style="background: linear-gradient(135deg, #16331e 0%, #1f4729 58%, #285b34 100%); color: #fff;">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                    <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                        <span class="badge rounded-pill fw-normal" style="background: rgba(255,255,255,0.12); color: #eef7ef; font-size: 0.72rem;">
                            Min order {{ format_price($sMinOrder) }}+
                        </span>
                    </div>
                    <h6 class="{{ $streakCompact ? 'fs-6' : 'fs-5' }} fw-bold mb-1" style="color: #fff;">
                        {{ $sTarget }}-Order Streak Card
                    </h6>
                    <p class="small mb-0" style="color: rgba(255,255,255,0.82);">
                        @if ($sRemaining > 0)
                            Complete <strong>{{ $sRemaining }}</strong> more delivered {{ $sRemaining === 1 ? 'order' : 'orders' }} to unlock your <strong>{{ format_price($sReward) }} FREE</strong> reward code.
                        @else
                            Streak complete! Your <strong>{{ format_price($sReward) }} FREE</strong> reward is unlocked.
                        @endif
                    </p>
                </div>
                <div class="text-end">
                    <div class="fw-bold {{ $streakCompact ? 'fs-5' : 'fs-4' }}" style="color: #f6df8f; line-height: 1.1;">
                        {{ $sCompleted }} / {{ $sTarget }}
                    </div>
                    <div style="font-size: 0.72rem; color: rgba(255,255,255,0.72);">Delivered</div>
                </div>
            </div>

            <div class="mt-3 pt-1">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    @for ($slot = 1; $slot <= $sTarget; $slot++)
                        @php
                            $stampEvent = $sStamps->get($slot - 1);
                            $isStamped = $slot <= $sCompleted;
                            $isFinal = $slot === $sTarget;
                            $stampOrderNo = $stampEvent?->order?->order_number;
                            $circleSize = $streakCompact ? '40px' : '48px';
                        @endphp
                        <div class="text-center flex-fill" style="min-width: {{ $streakCompact ? '42px' : '50px' }};"
                             @if ($stampOrderNo) title="Order {{ $stampOrderNo }}" @elseif ($isFinal) title="Reward: {{ format_price($sReward) }} FREE" @endif>
                            <div class="mx-auto d-flex align-items-center justify-content-center rounded-circle fw-bold position-relative"
                                 style="
                                    width: {{ $circleSize }};
                                    height: {{ $circleSize }};
                                    transition: transform 0.2s ease;
                                    @if ($isFinal && $isStamped)
                                        background: linear-gradient(145deg, #f7e18d, #d4a62a);
                                        color: #16331e;
                                        border: 2px solid #fff3c4;
                                        box-shadow: 0 0 14px rgba(246,223,143,0.65);
                                    @elseif ($isFinal)
                                        background: linear-gradient(145deg, rgba(212,175,55,0.22), rgba(212,175,55,0.1));
                                        color: #f6df8f;
                                        border: 2px dashed rgba(246,223,143,0.75);
                                    @elseif ($isStamped)
                                        background: linear-gradient(145deg, #3ea75d, #23743c);
                                        color: #fff;
                                        border: 2px solid rgba(255,255,255,0.85);
                                        box-shadow: 0 4px 10px rgba(0,0,0,0.22);
                                    @else
                                        background: rgba(255,255,255,0.08);
                                        color: rgba(255,255,255,0.62);
                                        border: 2px dashed rgba(255,255,255,0.32);
                                    @endif
                                 ">
                                @if ($isFinal)
                                    <i class="bi bi-gift-fill" style="font-size: {{ $streakCompact ? '1rem' : '1.2rem' }};"></i>
                                @elseif ($isStamped)
                                    <i class="bi bi-check-lg" style="font-size: {{ $streakCompact ? '1.1rem' : '1.35rem' }};"></i>
                                @else
                                    <span style="font-size: {{ $streakCompact ? '0.82rem' : '0.92rem' }};">{{ $slot }}</span>
                                @endif
                            </div>
                            <div class="mt-1 text-truncate" style="font-size: 0.67rem; max-width: 72px; margin: 0 auto; color: {{ $isFinal ? '#f6df8f' : ($isStamped ? '#d5f2dd' : 'rgba(255,255,255,0.6)') }};">
                                @if ($isFinal)
                                    {{ format_price($sReward) }} FREE
                                @elseif ($stampOrderNo)
                                    #{{ \Illuminate\Support\Str::afterLast($stampOrderNo, '-') ?: $stampOrderNo }}
                                @else
                                    Order {{ $slot }}
                                @endif
                            </div>
                        </div>
                    @endfor
                </div>

                <div class="progress mt-3" style="height: 7px; background: rgba(255,255,255,0.16); border-radius: 999px;">
                    <div class="progress-bar" role="progressbar"
                         style="width: {{ $sPercent }}%; background: linear-gradient(90deg, #52c673 0%, #f0d274 100%); border-radius: 999px;"
                         aria-valuenow="{{ $sPercent }}" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>

        @if ($streakShowRewards && $sRewards->isNotEmpty())
            <div class="bg-white {{ $streakCompact ? 'px-3 py-2' : 'px-4 py-3' }}">
                <div class="small fw-semibold text-uppercase mb-2" style="color: #8b6a12; letter-spacing: 0.04em; font-size: 0.72rem;">
                    <i class="bi bi-trophy-fill me-1"></i>Unlocked Streak Rewards
                </div>
                @foreach ($sRewards as $sRewardRow)
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border rounded-3 p-2 px-3 {{ ! $loop->last ? 'mb-2' : '' }}"
                         style="background: #fffdf5; border-color: #ecd99a !important;">
                        <div>
                            <div class="fw-semibold small text-dark">
                                Next Order Free up to {{ format_price((float) $sRewardRow->reward_amount) }}
                                <span class="badge rounded-pill ms-1" style="background: #1c3c24; font-size: 0.65rem;">Cycle #{{ $sRewardRow->cycle_number }}</span>
                            </div>
                            @if ($sRewardRow->status === 'reward_unlocked' && $sRewardRow->reward_code)
                                <small class="text-muted">
                                    Code: <code class="fw-bold text-success">{{ $sRewardRow->reward_code }}</code>
                                    @if ($sRewardRow->expires_at)
                                        &middot; Valid till {{ $sRewardRow->expires_at->format('d M Y') }}
                                    @endif
                                </small>
                            @else
                                <small class="text-warning-emphasis">
                                    <i class="bi bi-hourglass-split me-1"></i>Reward earned! Your single-use code is being issued shortly.
                                </small>
                            @endif
                        </div>
                        @if ($sRewardRow->status === 'reward_unlocked' && $sRewardRow->reward_code)
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 js-copy-streak" data-code="{{ $sRewardRow->reward_code }}">
                                <i class="bi bi-clipboard me-1"></i>Copy
                            </button>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="bg-white px-3 py-2 d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                <span class="text-muted">
                    <i class="bi bi-info-circle me-1"></i>Each delivered order of {{ format_price($sMinOrder) }}+ earns 1 stamp automatically.
                </span>
                @if (! request()->routeIs('account.coupons'))
                    <a href="{{ route('account.coupons') }}" class="fw-semibold text-decoration-none" style="color: var(--vr-green-dark);">
                        View Coupons &rsaquo;
                    </a>
                @endif
            </div>
        @endif
    </div>

    @if ($streakShowRewards && $sRewards->isNotEmpty())
        @once
            @push('scripts')
            <script nonce="{{ $cspNonce ?? '' }}">
            document.addEventListener('click', function (e) {
                var btn = e.target.closest('.js-copy-streak');
                if (!btn) return;
                var code = btn.getAttribute('data-code') || '';
                if (!code) return;
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(code).catch(function () {});
                }
                var original = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-check2 me-1"></i>Copied!';
                setTimeout(function () { btn.innerHTML = original; }, 2000);
            });
            </script>
            @endpush
        @endonce
    @endif
@endif
