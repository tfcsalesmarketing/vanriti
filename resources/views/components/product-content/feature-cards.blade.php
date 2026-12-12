@props(['data' => []])
@php
    $cols = (int) ($data['columns'] ?? 3);
    $colClass = match ($cols) { 2 => 'col-md-6', 4 => 'col-md-3', default => 'col-md-4' };
    $cards = $data['cards'] ?? [];
@endphp
<div class="row g-3">
    @foreach($cards as $card)
        <div class="{{ $colClass }}">
            <div class="card h-100 border-0 shadow-sm p-3">
                @if(!empty($card['image']))
                    <img src="{{ image_url($card['image']) }}" alt="{{ $card['title'] ?? '' }}" loading="lazy" class="img-fluid rounded mb-3" style="max-height: 180px; object-fit: cover;">
                @endif
                @if(!empty($card['title']))<h5 class="fw-semibold mb-1">{{ $card['title'] }}</h5>@endif
                @if(!empty($card['description']))<p class="text-muted small mb-0">{{ $card['description'] }}</p>@endif
            </div>
        </div>
    @endforeach
</div>
