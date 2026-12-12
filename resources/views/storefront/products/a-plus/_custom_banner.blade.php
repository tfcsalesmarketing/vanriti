@php
    $image = $data['image'] ?? null;
    $title = $data['title'] ?? '';
    $subtitle = $data['subtitle'] ?? '';
    $linkUrl = $data['link_url'] ?? '';
    $linkText = $data['link_text'] ?? '';
@endphp

@if ($image || $title || $subtitle)
<div class="vr-aplus-module mb-4">
    <div class="position-relative rounded-3 overflow-hidden border bg-dark text-white">
        @if ($image)
            <img src="{{ image_url($image) }}" alt="{{ $title ?: ($product->name ?? 'Banner') }}" class="w-100 d-block" style="max-height: 440px; object-fit: cover;" loading="lazy">
        @endif
        @if ($title || $subtitle || ($linkUrl && $linkText))
            <div class="p-4 p-md-5" style="{{ $image ? 'background: linear-gradient(0deg, rgba(20,36,22,0.88) 0%, rgba(20,36,22,0.45) 100%); position: absolute; inset: auto 0 0 0;' : 'background: #1e3a24;' }}">
                @if ($title)
                    <h3 class="h4 fw-bold text-white mb-1">{{ $title }}</h3>
                @endif
                @if ($subtitle)
                    <p class="mb-2 text-white-50 small" style="max-width: 680px;">{!! nl2br(e($subtitle)) !!}</p>
                @endif
                @if ($linkUrl && $linkText)
                    <a href="{{ $linkUrl }}" class="btn btn-sm btn-light fw-semibold px-3 mt-1">{{ $linkText }}</a>
                @endif
            </div>
        @endif
    </div>
</div>
@endif
