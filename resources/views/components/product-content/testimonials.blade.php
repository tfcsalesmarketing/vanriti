@props(['data' => []])
@php
    $cols = (int) ($data['columns'] ?? 3);
    $colClass = match ($cols) { 1 => 'col-12', 2 => 'col-md-6', 4 => 'col-md-3', 6 => 'col-md-2', default => 'col-md-4' };
    $align = $data['align'] ?? 'left';
    $justifyClass = match ($align) { 'center' => 'justify-content-center text-center', 'right' => 'justify-content-end text-end', default => 'justify-content-start text-start' };
@endphp
<div>
    @if(!empty($data['heading']))<h3 class="fw-bold mb-3 text-{{ $align }}">{{ $data['heading'] }}</h3>@endif
    <div class="row g-3 {{ $justifyClass }}">
        @foreach($data['items'] ?? [] as $item)
            <div class="{{ $colClass }}">
                <div class="border rounded-3 p-3 h-100 bg-white shadow-sm">
                    @if(!empty($item['quote']))<p class="small fst-italic mb-2">"{{ $item['quote'] }}"</p>@endif
                    <div class="d-flex align-items-center gap-2 {{ $align === 'center' ? 'justify-content-center' : ($align === 'right' ? 'justify-content-end' : '') }}">
                        @if(!empty($item['image']))
                            <img src="{{ image_url($item['image']) }}" alt="{{ $item['name'] ?? '' }}" loading="lazy" class="rounded-circle" style="width:36px;height:36px;object-fit:cover;">
                        @endif
                        <div class="fw-semibold small">{{ $item['name'] ?? 'Verified Customer' }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
