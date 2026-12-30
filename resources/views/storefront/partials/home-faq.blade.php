@php
    $homeFaqs = \App\Models\Faq::active()
        ->whereRaw('LOWER(TRIM(category)) = ?', ['general'])
        ->get();

    $faqSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $homeFaqs->map(fn ($faq) => [
            '@type' => 'Question',
            'name' => $faq->question,
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => trim(strip_tags((string) $faq->answer)),
            ],
        ])->values()->all(),
    ];
@endphp

@if ($homeFaqs->isNotEmpty())
<script nonce="{{ $cspNonce ?? '' }}" type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>

<style>
    .vr-home-faq-section {
        padding: 52px 0;
        background: #faf8f4;
        border-top: 1px solid rgba(38, 61, 37, 0.06);
    }
    .vr-home-faq-accordion .accordion-item {
        background: #ffffff;
        border: 1px solid rgba(38, 61, 37, 0.1);
        border-radius: 14px !important;
        overflow: hidden;
        margin-bottom: 12px;
        box-shadow: 0 2px 10px rgba(38, 61, 37, 0.03);
    }
    .vr-home-faq-accordion .accordion-button {
        font-weight: 600;
        font-size: 0.96rem;
        color: #1f2e1e;
        background: #ffffff;
        padding: 1rem 1.25rem;
        box-shadow: none !important;
    }
    .vr-home-faq-accordion .accordion-button:not(.collapsed) {
        color: var(--vr-green-dark, #263D25);
        background: #f5f7f2;
    }
    .vr-home-faq-accordion .accordion-button::after {
        filter: saturate(0.8);
    }
    .vr-home-faq-accordion .accordion-body {
        font-size: 0.9rem;
        line-height: 1.65;
        color: #4a5568;
        padding: 0.9rem 1.25rem 1.15rem;
        border-top: 1px solid rgba(38, 61, 37, 0.06);
    }
</style>

<section class="vr-home-faq-section" id="vrHomeFaq">
    <div class="container">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-4">
            <div>
                <h2 class="vr-section-title mb-1">Frequently Asked Questions</h2>
                <p class="vr-section-sub mb-0">Quick answers about {{ store_name() }}, our botanicals, and ordering</p>
            </div>
            <a href="{{ route('faq.index') }}" class="vr-link-more">
                View all FAQs <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="accordion vr-home-faq-accordion mx-auto" id="vrHomeFaqAccordion">
            @foreach ($homeFaqs as $index => $faq)
                @php $collapseId = 'vrHomeFaqItem' . $faq->id; @endphp
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button {{ $index === 0 ? '' : 'collapsed' }}"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#{{ $collapseId }}"
                                aria-expanded="{{ $index === 0 ? 'true' : 'false' }}"
                                aria-controls="{{ $collapseId }}">
                            {{ $faq->question }}
                        </button>
                    </h3>
                    <div id="{{ $collapseId }}"
                         class="accordion-collapse collapse {{ $index === 0 ? 'show' : '' }}"
                         data-bs-parent="#vrHomeFaqAccordion">
                        <div class="accordion-body">
                            {!! nl2br(e($faq->answer)) !!}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
