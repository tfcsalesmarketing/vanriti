@php
    $homeProblems = \App\Models\Problem::where('is_active', true)
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get();
@endphp

@if($homeProblems->isNotEmpty())
<style>
    .vr-prob-section { padding: 36px 0; }
    .vr-prob-track {
        display: flex;
        gap: 16px;
        overflow-x: auto;
        scroll-behavior: smooth;
        padding: 8px 0;
        scrollbar-width: none;
    }
    .vr-prob-track::-webkit-scrollbar { display: none; }
    .vr-prob-item {
        flex: 0 0 calc((100% - 112px) / 8);
        text-align: center;
        text-decoration: none;
        color: #1f2937;
        transition: transform 0.2s ease;
    }
    @media (max-width: 991.98px) {
        .vr-prob-track { gap: 12px; }
        .vr-prob-item { flex: 0 0 calc((100% - 24px) / 3); }
        .vr-prob-circle { width: 78px !important; height: 78px !important; }
    }
    .vr-prob-item:hover { transform: translateY(-4px); color: #263D25; }
    .vr-prob-circle {
        width: 96px;
        height: 96px;
        margin: 0 auto 10px;
        border-radius: 50%;
        overflow: hidden;
        border: 2px solid #e5e2dc;
        background: #faf8f4;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .vr-prob-circle img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .vr-prob-name {
        font-size: 0.88rem;
        font-weight: 600;
        line-height: 1.25;
    }
</style>

<section class="vr-prob-section" id="vrShopByProblem">
    <div class="container">
        <div class="text-center mb-3">
            <h2 class="vr-section-title mb-0">Shop by Problem</h2>
            <p class="text-muted small mb-0">Find targeted Ayurvedic solutions for your concern</p>
        </div>

        <div class="position-relative">
            <button type="button" class="btn btn-sm btn-light border shadow-sm rounded-circle position-absolute start-0 translate-middle-y z-2" id="vrProbPrev" aria-label="Previous problems" style="width:36px;height:36px;top:56px;">
                <i class="bi bi-chevron-left"></i>
            </button>
            <div class="vr-prob-track px-4" id="vrProbTrack">
                @foreach($homeProblems as $prob)
                    <a href="{{ route('shop.index', ['problem' => $prob->slug]) }}" class="vr-prob-item">
                        <div class="vr-prob-circle">
                            @if($prob->image)
                                <img src="{{ image_url($prob->image) }}" alt="{{ $prob->name }}" loading="lazy">
                            @else
                                <i class="bi bi-heart-pulse text-success" style="font-size: 1.75rem;"></i>
                            @endif
                        </div>
                        <div class="vr-prob-name">{{ $prob->name }}</div>
                        @if($prob->subtitle)
                            <div class="text-muted text-truncate" style="font-size: 11px; line-height: 1.2; margin-top: 2px;">{{ $prob->subtitle }}</div>
                        @endif
                    </a>
                @endforeach
            </div>
            <button type="button" class="btn btn-sm btn-light border shadow-sm rounded-circle position-absolute end-0 translate-middle-y z-2" id="vrProbNext" aria-label="Next problems" style="width:36px;height:36px;top:56px;">
                <i class="bi bi-chevron-right"></i>
            </button>
        </div>
    </div>
</section>

<script nonce="{{ $cspNonce ?? '' }}">
(function() {
    const track = document.getElementById('vrProbTrack');
    const prev = document.getElementById('vrProbPrev');
    const next = document.getElementById('vrProbNext');
    if (!track) return;
    if (prev) prev.addEventListener('click', () => {
        if (track.scrollLeft <= 4) {
            track.scrollTo({ left: track.scrollWidth, behavior: 'smooth' });
        } else {
            track.scrollBy({ left: -track.clientWidth * 0.75, behavior: 'smooth' });
        }
    });
    if (next) next.addEventListener('click', () => {
        if (track.scrollLeft + track.clientWidth >= track.scrollWidth - 4) {
            track.scrollTo({ left: 0, behavior: 'smooth' });
        } else {
            track.scrollBy({ left: track.clientWidth * 0.75, behavior: 'smooth' });
        }
    });
})();
</script>
@endif
