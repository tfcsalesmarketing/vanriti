@php
    $modules = $product->getEffectiveAPlusModules();
@endphp

@if (!empty($modules))
<section class="vr-aplus-section mt-5 pt-3" id="vrProductAPlus" aria-label="Enhanced Product Story">
    <div class="vr-aplus-master-header text-center mb-5">
        <h2 class="vr-aplus-master-title">Ingredients &amp; Formulation Details</h2>
        <p class="vr-aplus-master-subtitle">Key ingredients, preparation notes, and how to use {{ $product->name }}.</p>
    </div>

    <div class="vr-aplus-container">
        @foreach ($modules as $module)
            @php
                $modType = $module['type'] ?? '';
            @endphp

            @if ($modType && view()->exists('storefront.products.a-plus._' . $modType))
                @include('storefront.products.a-plus._' . $modType, [
                    'data' => $module,
                    'product' => $product,
                ])
            @endif
        @endforeach
    </div>
</section>
@endif

