@props(['data' => []])
@php
    $cols = (int) ($data['columns'] ?? 3);
    $colClass = match ($cols) { 1 => 'col-12', 2 => 'col-md-6', 4 => 'col-md-3', 6 => 'col-md-2', default => 'col-md-4' };
    $align = $data['align'] ?? 'left';
    $justifyClass = match ($align) { 'center' => 'justify-content-center text-center', 'right' => 'justify-content-end text-end', default => 'justify-content-start text-start' };
    $cards = $data['cards'] ?? [];
@endphp
<div class="row g-3 {{ $justifyClass }}">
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
