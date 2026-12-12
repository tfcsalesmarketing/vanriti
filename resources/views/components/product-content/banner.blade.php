@props(['data' => []])
@php
    $desktopImg = !empty($data['desktop_image']) ? image_url($data['desktop_image']) : null;
    $mobileImg = !empty($data['mobile_image']) ? image_url($data['mobile_image']) : $desktopImg;
    $height = $data['height'] ?? '380px';
    $overlayColor = $data['overlay_color'] ?? '#000000';
    $overlayOpacity = $data['overlay_opacity'] ?? '0.35';
    $textColor = $data['text_color'] ?? '#ffffff';
    $align = $data['align'] ?? 'center';
@endphp
<div class="position-relative overflow-hidden rounded-3 d-flex align-items-center justify-content-{{ $align === 'left' ? 'start' : ($align === 'right' ? 'end' : 'center') }} text-{{ $align }}" style="min-height: {{ $height }}; background-color: #263D25;">
    @if($desktopImg)
        <picture>
            @if($mobileImg)<source media="(max-width: 767px)" srcset="{{ $mobileImg }}">@endif
            <img src="{{ $desktopImg }}" alt="{{ $data['heading'] ?? 'Banner' }}" loading="lazy" class="position-absolute top-0 start-0 w-100 h-100 object-fit-cover">
        </picture>
    @endif
    <div class="position-absolute top-0 start-0 w-100 h-100" style="background: {{ $overlayColor }}; opacity: {{ $overlayOpacity }};"></div>
    <div class="position-relative p-4 p-md-5" style="color: {{ $textColor }}; max-width: 720px; z-index: 2;">
        @if(!empty($data['heading']))<h2 class="fw-bold mb-2">{{ $data['heading'] }}</h2>@endif
        @if(!empty($data['subtitle']))<p class="mb-3 opacity-90">{{ $data['subtitle'] }}</p>@endif
        @if(!empty($data['cta_text']))
            <a href="{{ $data['cta_url'] ?? '#' }}" class="btn btn-light fw-semibold px-4">{{ $data['cta_text'] }}</a>
        @endif
    </div>
</div>
