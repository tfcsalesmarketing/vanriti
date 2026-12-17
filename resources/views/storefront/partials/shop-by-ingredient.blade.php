@php
    $homeIngredients = \App\Models\Ingredient::where('is_active', true)
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get();
@endphp

@if($homeIngredients->isNotEmpty())
<style>
    .vr-ing-section { padding: 36px 0; }
    .vr-ing-track {
        display: flex;
        gap: 16px;
        overflow-x: auto;
        scroll-behavior: smooth;
        padding: 8px 0;
        scrollbar-width: none;
    }
    .vr-ing-track::-webkit-scrollbar { display: none; }
    .vr-ing-item {
        flex: 0 0 calc((100% - 112px) / 8);
        text-align: center;
        text-decoration: none;
        color: #1f2937;
        transition: transform 0.2s ease;
    }
    @media (max-width: 991.98px) {
        .vr-ing-track { gap: 12px; }
        .vr-ing-item { flex: 0 0 calc((100% - 24px) / 3); }
        .vr-ing-circle { width: 78px !important; height: 78px !important; }
    }
    .vr-ing-item:hover { transform: translateY(-4px); color: #263D25; }
    .vr-ing-circle {
        width: 96px;
        height: 96px;
        margin: 0 auto 10px;
        border-radius: 50%;
        overflow: hidden;
        border: 2px solid #e5e2dc;
        background: #faf8f4;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    .vr-ing-circle img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .vr-ing-name {
        font-size: 0.88rem;
        font-weight: 600;
        line-height: 1.25;
    }
</style>

<section class="vr-ing-section" id="vrShopByIngredient">
    <div class="container">
        <div class="text-center mb-3">
            <h2 class="vr-section-title mb-0">Shop by Ingredient</h2>
            <p class="text-muted small mb-0">Explore pure botanicals by key ingredient</p>
        </div>

        <div class="position-relative">
            <button type="button" class="btn btn-sm btn-light border shadow-sm rounded-circle position-absolute start-0 translate-middle-y z-2" id="vrIngPrev" aria-label="Previous ingredients" style="width:36px;height:36px;top:56px;">
                <i class="bi bi-chevron-left"></i>
            </button>
            <div class="vr-ing-track px-4" id="vrIngTrack">
                @foreach($homeIngredients as $ing)
                    <a href="{{ route('shop.index', ['ingredient' => $ing->slug]) }}" class="vr-ing-item">
                        <div class="vr-ing-circle">
                            @if($ing->image)
                                <img src="{{ image_url($ing->image) }}" alt="{{ $ing->name }}" loading="lazy">
                            @endif
                        </div>
                        <div class="vr-ing-name">{{ $ing->name }}</div>
                        @if($ing->scientific_name)
                            <div class="text-muted text-truncate" style="font-size: 11px; line-height: 1.2; margin-top: 2px;">{{ $ing->scientific_name }}</div>
                        @endif
                    </a>
                @endforeach
            </div>
            <button type="button" class="btn btn-sm btn-light border shadow-sm rounded-circle position-absolute end-0 translate-middle-y z-2" id="vrIngNext" aria-label="Next ingredients" style="width:36px;height:36px;top:56px;">
                <i class="bi bi-chevron-right"></i>
            </button>
        </div>
    </div>
</section>

<script nonce="{{ $cspNonce ?? '' }}">
(function() {
    const track = document.getElementById('vrIngTrack');
    const prev = document.getElementById('vrIngPrev');
    const next = document.getElementById('vrIngNext');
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
