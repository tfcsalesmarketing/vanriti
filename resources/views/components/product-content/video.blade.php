@props(['data' => []])
<div class="text-center">
    @if(!empty($data['heading']))<h3 class="fw-bold mb-2">{{ $data['heading'] }}</h3>@endif
    @if(!empty($data['description']))<p class="text-muted mb-3">{{ $data['description'] }}</p>@endif
    @if(!empty($data['video_url']))
        @php $videoSrc = str_starts_with($data['video_url'], 'http') ? $data['video_url'] : image_url($data['video_url']); @endphp
        <video controls class="w-100 rounded-3 shadow-sm" style="max-height: 480px;" @if(!empty($data['poster_image'])) poster="{{ image_url($data['poster_image']) }}" @endif>
            <source src="{{ $videoSrc }}">
        </video>
    @endif
</div>
