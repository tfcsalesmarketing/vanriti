@props(['data' => []])
@php
    $isRight = ($data['layout'] ?? 'image_left') === 'image_right';
    $img = !empty($data['image']) ? image_url($data['image']) : null;
@endphp
<div class="row align-items-center g-4 {{ $isRight ? 'flex-row-reverse' : '' }}">
    <div class="col-md-6">
        @if($img)
            <img src="{{ $img }}" alt="{{ $data['heading'] ?? '' }}" loading="lazy" class="img-fluid rounded-3 w-100">
        @endif
    </div>
    <div class="col-md-6">
        @if(!empty($data['heading']))<h3 class="fw-bold mb-3">{{ $data['heading'] }}</h3>@endif
        @if(!empty($data['body']))<div class="mb-3">{!! $data['body'] !!}</div>@endif
        @if(!empty($data['cta_text']))
            <a href="{{ $data['cta_url'] ?? '#' }}" class="btn btn-outline-dark btn-sm px-3">{{ $data['cta_text'] }}</a>
        @endif
    </div>
</div>
