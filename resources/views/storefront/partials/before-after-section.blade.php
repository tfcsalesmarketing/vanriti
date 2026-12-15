@php
    $baItems = \App\Models\BeforeAfterItem::where('is_active', true)
        ->orderBy('sort_order')
        ->orderByDesc('id')
        ->get()
        ->groupBy('category');
    $skinItems = $baItems->get('skin_care', collect());
    $hairItems = $baItems->get('hair_care', collect());
@endphp

@if($skinItems->isNotEmpty() || $hairItems->isNotEmpty())
<style>
    .vr-ba-section { padding: 28px 0; background: #faf8f4; }
    .vr-ba-tabs { display: inline-flex; gap: 8px; background: #ece8df; padding: 5px; border-radius: 999px; }
    .vr-ba-tab { border: 0; background: transparent; padding: 7px 20px; border-radius: 999px; font-weight: 600; font-size: 0.88rem; color: #3d4239; cursor: pointer; transition: all 0.2s; }
    .vr-ba-tab.active { background: #263D25; color: #ffffff; }
    .vr-ba-slider-box { position: relative; width: 100%; height: 470px; overflow: hidden; border-radius: 14px 0 0 14px; user-select: none; background: #e9e5dc; }
    .vr-ba-img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; pointer-events: none; }
    .vr-ba-before-wrap { position: absolute; inset: 0; width: 50%; overflow: hidden; }
    .vr-ba-before-wrap img { width: 100%; height: 100%; object-fit: cover; max-width: none; }
    .vr-ba-divider { position: absolute; top: 0; bottom: 0; left: 50%; width: 2px; background: #ffffff; box-shadow: 0 0 8px rgba(0,0,0,0.35); pointer-events: none; }
    @keyframes vrBaNudge {
        0%, 100% { transform: translate(-50%, -50%) scale(1); }
        50% { transform: translate(-50%, -50%) scale(1.12); box-shadow: 0 0 0 6px rgba(255,255,255,0.35), 0 2px 10px rgba(0,0,0,0.25); }
    }
    .vr-ba-handle { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 38px; height: 38px; border-radius: 50%; background: #ffffff; color: #263D25; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 10px rgba(0,0,0,0.25); pointer-events: none; font-size: 15px; animation: vrBaNudge 2s ease-in-out infinite; }
    .vr-ba-range { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: ew-resize; margin: 0; z-index: 5; }
    .vr-ba-label { position: absolute; bottom: 12px; padding: 4px 12px; border-radius: 999px; background: rgba(0,0,0,0.6); color: #fff; font-size: 12px; font-weight: 600; z-index: 4; pointer-events: none; }
    .vr-ba-label-before { left: 12px; }
    .vr-ba-label-after { right: 12px; }
    .vr-ba-product-card { background: #ffffff; border: 1px solid #e5e2dc; border-left: 0; border-radius: 0 14px 14px 0; padding: 0; height: 470px; overflow: hidden; display: block; }
    .vr-ba-product-card a { display: block; width: 100%; height: 100%; }
    .vr-ba-product-card img { width: 100%; height: 100%; object-fit: cover; display: block; }
    @media (min-width: 992px) {
        .vr-ba-col-left { flex: 0 0 40%; max-width: 40%; }
        .vr-ba-col-right { flex: 0 0 60%; max-width: 60%; }
    }
    @media (max-width: 991.98px) {
        .vr-ba-slider-box { border-radius: 14px 14px 0 0; height: 300px; }
        .vr-ba-product-card { border-radius: 0 0 14px 14px; border-left: 1px solid #e5e2dc; border-top: 0; height: auto; }
        .vr-ba-product-card img { height: auto; object-fit: contain; }
    }
</style>

<section class="vr-ba-section" id="vrBeforeAfterSection">
    @php
        $initialItem = $skinItems->isNotEmpty() ? $skinItems->first() : $hairItems->first();
        $initialTitle = $initialItem?->title ?: 'Real Botanical Results';
    @endphp
    <div class="container">
        <div class="text-center mb-4">
            <h2 class="fw-bold mb-2" id="vrBaHeading">{{ $initialTitle }}</h2>
            <p class="text-muted small mb-3">Slide horizontally to compare Before &amp; After</p>
            <div class="vr-ba-tabs" role="tablist">
                @if($skinItems->isNotEmpty())
                    <button type="button" class="vr-ba-tab active" data-ba-tab="skin_care" data-ba-title="{{ $skinItems->first()->title ?: 'Real Botanical Results' }}">Skin Care</button>
                @endif
                @if($hairItems->isNotEmpty())
                    <button type="button" class="vr-ba-tab {{ $skinItems->isEmpty() ? 'active' : '' }}" data-ba-tab="hair_care" data-ba-title="{{ $hairItems->first()->title ?: 'Real Botanical Results' }}">Hair Care</button>
                @endif
            </div>
        </div>

        @foreach(['skin_care' => $skinItems, 'hair_care' => $hairItems] as $catKey => $catItems)
            @if($catItems->isNotEmpty())
                @php $first = $catItems->first(); $isFirstActive = ($catKey === 'skin_care' && $skinItems->isNotEmpty()) || ($catKey === 'hair_care' && $skinItems->isEmpty()); @endphp
                <div class="vr-ba-pane {{ $isFirstActive ? '' : 'd-none' }}" data-ba-pane="{{ $catKey }}">
                    <div class="row g-0 align-items-stretch">
                        <div class="col-12 vr-ba-col-left">
                            <div class="vr-ba-slider-box">
                                <img src="{{ image_url($first->after_image) }}" alt="After" class="vr-ba-img" loading="lazy">
                                <div class="vr-ba-before-wrap">
                                    <img src="{{ image_url($first->before_image) }}" alt="Before" class="vr-ba-img" loading="lazy">
                                </div>
                                <div class="vr-ba-divider"></div>
                                <div class="vr-ba-handle"><i class="bi bi-arrows-expand"></i></div>
                                <span class="vr-ba-label vr-ba-label-before">Before</span>
                                <span class="vr-ba-label vr-ba-label-after">After</span>
                                <input type="range" min="0" max="100" value="50" class="vr-ba-range" aria-label="Before and After comparison slider">
                            </div>
                        </div>
                        <div class="col-12 vr-ba-col-right">
                            <div class="vr-ba-product-card">
                                <a href="{{ $first->product_url }}" title="{{ $first->title ?? 'Shop Product' }}">
                                    <img src="{{ image_url($first->product_image) }}" alt="{{ $first->title ?? 'Featured Product' }}" loading="lazy">
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</section>

<script nonce="{{ $cspNonce ?? '' }}">
(function() {
    const root = document.getElementById('vrBeforeAfterSection');
    if (!root) return;

    const headingEl = document.getElementById('vrBaHeading');
    root.querySelectorAll('.vr-ba-tab').forEach(btn => {
        btn.addEventListener('click', () => {
            root.querySelectorAll('.vr-ba-tab').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            if (headingEl && btn.dataset.baTitle) {
                headingEl.textContent = btn.dataset.baTitle;
            }
            const target = btn.dataset.baTab;
            root.querySelectorAll('.vr-ba-pane').forEach(p => {
                p.classList.toggle('d-none', p.dataset.baPane !== target);
            });
        });
    });

    root.querySelectorAll('.vr-ba-slider-box').forEach(box => {
        const range = box.querySelector('.vr-ba-range');
        const beforeWrap = box.querySelector('.vr-ba-before-wrap');
        const divider = box.querySelector('.vr-ba-divider');
        const handle = box.querySelector('.vr-ba-handle');
        const beforeImg = beforeWrap.querySelector('img');

        function syncWidth() {
            beforeImg.style.width = box.offsetWidth + 'px';
        }
        syncWidth();
        window.addEventListener('resize', syncWidth);

        function setPos(val) {
            const pct = val + '%';
            beforeWrap.style.width = pct;
            divider.style.left = pct;
            handle.style.left = pct;
            range.value = val;
        }

        // Gentle sweep when scrolled into view
        let userInteracted = false;
        let sweepTimer = null;
        function runSweep() {
            if (userInteracted) return;
            syncWidth();
            clearInterval(sweepTimer);
            const sweepFrames = [50, 38, 62, 50];
            let step = 0;
            sweepTimer = setInterval(() => {
                if (userInteracted) { clearInterval(sweepTimer); return; }
                beforeWrap.style.transition = 'width 0.45s ease';
                divider.style.transition = 'left 0.45s ease';
                handle.style.transition = 'left 0.45s ease';
                setPos(sweepFrames[step++]);
                if (step >= sweepFrames.length) {
                    clearInterval(sweepTimer);
                    setTimeout(() => {
                        beforeWrap.style.transition = '';
                        divider.style.transition = '';
                        handle.style.transition = '';
                    }, 460);
                }
            }, 550);
        }

        if ('IntersectionObserver' in window) {
            const obs = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) runSweep();
                });
            }, { threshold: 0.1 });
            obs.observe(box);
        } else {
            runSweep();
        }

        range.addEventListener('input', () => {
            userInteracted = true;
            clearInterval(sweepTimer);
            beforeWrap.style.transition = '';
            divider.style.transition = '';
            handle.style.transition = '';
            setPos(range.value);
        });
    });
})();
</script>
@endif
