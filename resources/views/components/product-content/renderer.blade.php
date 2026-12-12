@props(['sections' => [], 'product' => null])

@php
    $componentMap = [
        'banner' => 'product-content.banner',
        'rich_text' => 'product-content.rich-text',
        'image_text' => 'product-content.image-text',
        'feature_cards' => 'product-content.feature-cards',
        'image_slider' => 'product-content.image-slider',
        'video' => 'product-content.video',
        'ingredients' => 'product-content.ingredients',
        'how_to_use' => 'product-content.how-to-use',
        'comparison_table' => 'product-content.comparison-table',
        'faq' => 'product-content.faq',
        'testimonials' => 'product-content.testimonials',
        'spacer' => 'product-content.spacer',
        'custom_html' => 'product-content.custom-html',
    ];
@endphp

<div class="vr-a-plus-content-root">
    @foreach($sections as $section)
        @if(empty($section['hidden']))
            @php
                $type = $section['type'] ?? '';
                $componentName = $componentMap[$type] ?? null;
                $visibility = $section['visibility'] ?? 'all';
                $visClass = match ($visibility) {
                    'desktop' => 'd-none d-md-block',
                    'mobile' => 'd-block d-md-none',
                    default => '',
                };
                $padTop = $section['padding_top'] ?? '24px';
                $padBottom = $section['padding_bottom'] ?? '24px';
                $bgColor = $section['bg_color'] ?? 'transparent';
            @endphp

            @if($componentName)
                <section class="vr-aplus-section {{ $visClass }}" style="padding-top: {{ $padTop }}; padding-bottom: {{ $padBottom }}; background-color: {{ $bgColor }};">
                    <x-dynamic-component :component="$componentName" :data="$section['data'] ?? []" :product="$product" />
                </section>
            @endif
        @endif
    @endforeach
</div>
