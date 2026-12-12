@php
    $visualAPlus = app(\App\Services\ProductContentService::class)->getPublishedSections($product);
    $visualSections = $visualAPlus['sections'] ?? [];
@endphp

@if (!empty($visualSections))
<section class="vr-aplus-section mt-5 pt-3" id="vrProductAPlus" aria-label="Enhanced Product Story">
    <div class="vr-aplus-container">
        <x-product-content.renderer :sections="$visualSections" :product="$product" />
    </div>
</section>
@endif
