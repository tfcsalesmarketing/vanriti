@extends('storefront.layouts.app')

@section('title', 'My Reward Coupons')
@section('robots', 'noindex, nofollow')

@section('content')
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">
            @include('storefront.account.partials.nav')
        </div>
        <div class="col-lg-9">
            @include('storefront.account.partials.streak-card', ['compact' => true, 'showRewards' => false])

            @php
                $streakSummary = app(\App\Services\OrderStreakService::class)->userSummary(auth('web')->id());
                $streakRewards = $streakSummary['rewards'] ?? collect();
                $wonCoupons = \App\Models\GamePlay::where('user_id', auth('web')->id())
                    ->where(function ($q) {
                        $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
                    })
                    ->orderByDesc('played_at')
                    ->get();
            @endphp

            @if ($streakRewards->isNotEmpty())
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px; border: 1px solid #ecd99a !important;">
                    <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center py-3">
                        <span><i class="bi bi-trophy-fill text-warning me-2"></i>Streak Reward Codes (Free Order up to {{ format_price($streakSummary['reward_amount'] ?? 499) }})</span>
                        <span class="badge rounded-pill" style="background: #1c3c24;">{{ $streakRewards->count() }}</span>
                    </div>
                    <div class="card-body p-4">
                        @foreach($streakRewards as $sr)
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border rounded-3 p-3 {{ ! $loop->last ? 'mb-2' : '' }}" style="background: #fffdf5; border-color: #ecd99a !important;">
                                <div>
                                    <div class="fw-semibold">
                                        {{ $streakSummary['target_count'] ?? 7 }}-Order Streak Reward — Free up to {{ format_price((float) $sr->reward_amount) }}
                                        <span class="badge rounded-pill ms-1" style="background: #1c3c24; font-size: 0.68rem;">Cycle #{{ $sr->cycle_number }}</span>
                                    </div>
                                    @if ($sr->status === 'reward_unlocked' && $sr->reward_code)
                                        <small class="text-muted">
                                            Unlocked on {{ $sr->unlocked_at?->format('d M Y') }}@if($sr->expires_at) · Valid till {{ $sr->expires_at->format('d M Y') }}@endif · Fastrr Code: <code class="fs-6 text-success fw-bold">{{ $sr->reward_code }}</code>
                                        </small>
                                    @else
                                        <small class="text-warning-emphasis"><i class="bi bi-hourglass-split me-1"></i>Reward earned! Your single-use Fastrr code is being assigned shortly.</small>
                                    @endif
                                </div>
                                @if ($sr->status === 'reward_unlocked' && $sr->reward_code)
                                    <button type="button" class="btn btn-sm btn-outline-success js-copy-coupon" data-code="{{ $sr->reward_code }}">Copy</button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center py-3">
                    <span><i class="bi bi-ticket-perforated text-success me-2"></i>My Reward Coupons</span>
                    <a href="{{ route('games.index') }}" class="btn btn-sm btn-vr">Play &amp; Win</a>
                </div>
                <div class="card-body p-4">
                    @forelse($wonCoupons as $wc)
                        <div class="d-flex justify-content-between align-items-center border rounded-3 p-3 mb-2">
                            <div>
                                <div class="fw-semibold">{{ $wc->reward_title }}</div>
                                <small class="text-muted">Won on {{ $wc->played_at?->format('d M Y') }}@if($wc->expires_at) · Valid till {{ $wc->expires_at->format('d M Y') }}@endif · Code: <code class="fs-6 text-success">{{ $wc->coupon_code }}</code></small>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-dark js-copy-coupon" data-code="{{ $wc->coupon_code }}">Copy</button>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No reward coupons yet. Visit <a href="{{ route('games.index') }}">Play &amp; Win</a> to earn exclusive Fastrr coupons!</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
document.querySelectorAll('.js-copy-coupon').forEach(function(btn) {
    btn.addEventListener('click', function() {
        navigator.clipboard?.writeText(this.dataset.code || '');
        this.textContent = 'Copied!';
        setTimeout(() => { this.textContent = 'Copy'; }, 2000);
    });
});
</script>
@endpush
@endsection
