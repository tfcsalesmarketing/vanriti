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
            @php
                $wonCoupons = \App\Models\GamePlay::where('user_id', auth('web')->id())
                    ->where(function ($q) {
                        $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
                    })
                    ->orderByDesc('played_at')
                    ->get();
            @endphp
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
