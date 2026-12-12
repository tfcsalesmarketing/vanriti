@props(['data' => []])
@php
    $slides = $data['slides'] ?? [];
    $uid = 'vrSlider_' . uniqid();
@endphp
@if(count($slides))
<div id="{{ $uid }}" class="carousel slide" @if(!empty($data['autoplay'])) data-bs-ride="carousel" data-bs-interval="{{ (int)($data['speed'] ?? 4000) }}" @endif>
    <div class="carousel-inner rounded-3">
        @foreach($slides as $idx => $slide)
            <div class="carousel-item {{ $idx === 0 ? 'active' : '' }}">
                @if(!empty($slide['image']))
                    <img src="{{ image_url($slide['image']) }}" class="d-block w-100" alt="{{ $slide['caption'] ?? '' }}" loading="lazy" style="max-height: 460px; object-fit: cover;">
                @endif
                @if(!empty($slide['caption']))
                    <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded px-3 py-1">
                        <p class="mb-0 small">{{ $slide['caption'] }}</p>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
    @if(count($slides) > 1)
        <button class="carousel-control-prev" type="button" data-bs-target="#{{ $uid }}" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
        <button class="carousel-control-next" type="button" data-bs-target="#{{ $uid }}" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
    @endif
</div>
@endif
