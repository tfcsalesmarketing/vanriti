@php
    $heading = $data['heading'] ?? '';
    $slides = is_array($data['slides'] ?? null) ? array_values(array_filter($data['slides'], fn ($s) => !empty($s['image']))) : [];
    $sliderId = 'vrAplusSlider_' . uniqid();
@endphp

@if (!empty($slides))
<div class="vr-aplus-module mb-4">
    @if ($heading)
        <h3 class="vr-aplus-sec-title text-center mb-3">{{ $heading }}</h3>
    @endif
    <div id="{{ $sliderId }}" class="carousel slide rounded-3 overflow-hidden border" data-bs-ride="carousel">
        @if (count($slides) > 1)
            <div class="carousel-indicators">
                @foreach ($slides as $i => $slide)
                    <button type="button" data-bs-target="#{{ $sliderId }}" data-bs-slide-to="{{ $i }}" class="{{ $i === 0 ? 'active' : '' }}" aria-label="Slide {{ $i + 1 }}"></button>
                @endforeach
            </div>
        @endif
        <div class="carousel-inner">
            @foreach ($slides as $i => $slide)
                <div class="carousel-item {{ $i === 0 ? 'active' : '' }}">
                    <img src="{{ image_url($slide['image']) }}" class="d-block w-100" alt="{{ $slide['title'] ?? ($product->name ?? 'Slide') }}" style="max-height: 440px; object-fit: cover;" loading="lazy">
                    @if (!empty($slide['title']) || !empty($slide['caption']))
                        <div class="carousel-caption d-block p-3 rounded-2" style="background: rgba(20, 36, 22, 0.72);">
                            @if (!empty($slide['title']))
                                <h5 class="h6 fw-bold mb-1">{{ $slide['title'] }}</h5>
                            @endif
                            @if (!empty($slide['caption']))
                                <p class="small mb-0">{{ $slide['caption'] }}</p>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        @if (count($slides) > 1)
            <button class="carousel-control-prev" type="button" data-bs-target="#{{ $sliderId }}" data-bs-slide="prev" aria-label="Previous">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#{{ $sliderId }}" data-bs-slide="next" aria-label="Next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
            </button>
        @endif
    </div>
</div>
@endif
