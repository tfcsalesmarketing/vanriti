<style>
    .vr-why-section {
        padding: 56px 0;
        background: linear-gradient(180deg, #f3f7ef 0%, #faf6ee 100%);
    }
    .vr-story-card {
        background: #ffffff;
        border-radius: 18px;
        overflow: hidden;
        height: 100%;
        border: 1px solid #e5e2dc;
        box-shadow: 0 6px 20px rgba(38, 61, 37, 0.06);
        transition: transform 0.25s ease, box-shadow 0.25s ease;
    }
    .vr-story-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 14px 30px rgba(38, 61, 37, 0.12);
    }
    .vr-story-img-wrap {
        position: relative;
        width: 100%;
        aspect-ratio: 4 / 3;
        background: #e8efe4;
        overflow: hidden;
    }
    .vr-story-img-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.35s ease;
    }
    .vr-story-card:hover .vr-story-img-wrap img {
        transform: scale(1.05);
    }
    .vr-story-step-badge {
        position: absolute;
        top: 12px;
        left: 12px;
        background: rgba(38, 61, 37, 0.9);
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.6px;
        text-transform: uppercase;
        padding: 4px 11px;
        border-radius: 999px;
    }
    .vr-story-body {
        padding: 18px 18px 20px;
    }
    .vr-story-title {
        font-size: 1.02rem;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 5px;
    }
    .vr-story-caption {
        font-size: 0.85rem;
        color: #5c645a;
        line-height: 1.45;
        margin-bottom: 0;
    }
</style>

@php
    $storySteps = [
        [
            'step' => '01 · Sourcing',
            'title' => 'Farm-Fresh Botanicals',
            'caption' => 'Handpicked from trusted Indian farms at peak potency.',
            'image' => setting('why_vanriti_img_1', 'https://placehold.co/600x450/e8efe4/263D25?text=01+Farm+Sourcing'),
        ],
        [
            'step' => '02 · Drying',
            'title' => 'Gentle Shade Drying',
            'caption' => 'Slowly dried away from harsh heat to lock in nutrients.',
            'image' => setting('why_vanriti_img_2', 'https://placehold.co/600x450/fef3c7/92400e?text=02+Shade+Drying'),
        ],
        [
            'step' => '03 · Milling',
            'title' => 'Fine Micro-Milling',
            'caption' => 'Triple-sifted into a silky powder for effortless mixing.',
            'image' => setting('why_vanriti_img_3', 'https://placehold.co/600x450/e0f2fe/075985?text=03+Micro+Milling'),
        ],
        [
            'step' => '04 · Purity',
            'title' => 'Lab-Tested & Sealed',
            'caption' => 'Zero fillers or chemicals—packed fresh in small batches.',
            'image' => setting('why_vanriti_img_4', 'https://placehold.co/600x450/fce7f3/9d174d?text=04+Lab+Tested'),
        ],
    ];
@endphp

<section class="vr-why-section" id="vrWhyChooseVanriti">
    <div class="container">
        <div class="text-center mb-4">
            <span class="badge rounded-pill px-3 py-2 mb-2" style="background:#263D25;color:#fff;font-size:0.75rem;letter-spacing:0.6px;">THE VANRITI PROCESS</span>
            <h2 class="vr-section-title mb-1">From Nature to Your Daily Ritual</h2>
            <p class="text-muted small mb-0">Pure, unrefined botanicals crafted in 4 honest steps</p>
        </div>

        <div class="row g-3 g-lg-4">
            @foreach($storySteps as $item)
                <div class="col-6 col-lg-3">
                    <div class="vr-story-card">
                        <div class="vr-story-img-wrap">
                            <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">
                            <span class="vr-story-step-badge">{{ $item['step'] }}</span>
                        </div>
                        <div class="vr-story-body">
                            <h3 class="vr-story-title">{{ $item['title'] }}</h3>
                            <p class="vr-story-caption">{{ $item['caption'] }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
