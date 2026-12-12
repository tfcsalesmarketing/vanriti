@php
    $heading = $data['heading'] ?? '';
    $columns = in_array((int) ($data['columns'] ?? 3), [2, 3, 4], true) ? (int) $data['columns'] : 3;
    $cards = is_array($data['cards'] ?? null) ? $data['cards'] : [];
    $colClass = match ($columns) {
        2 => 'row-cols-1 row-cols-md-2',
        4 => 'row-cols-2 row-cols-md-4',
        default => 'row-cols-1 row-cols-md-3',
    };
@endphp

@if (!empty($cards))
<div class="vr-aplus-module mb-4">
    @if ($heading)
        <h3 class="vr-aplus-sec-title text-center mb-3">{{ $heading }}</h3>
    @endif
    <div class="row {{ $colClass }} g-3">
        @foreach ($cards as $card)
            @if (!empty($card['image']) || !empty($card['title']) || !empty($card['text']))
                <div class="col">
                    <div class="card h-100 border rounded-3 overflow-hidden shadow-xs">
                        @if (!empty($card['image']))
                            <img src="{{ image_url($card['image']) }}" alt="{{ $card['title'] ?? '' }}" class="card-img-top" style="height: 200px; object-fit: cover;" loading="lazy">
                        @endif
                        <div class="card-body p-3">
                            @if (!empty($card['title']))
                                <h4 class="h6 fw-bold mb-1" style="color: var(--vr-green-dark);">{{ $card['title'] }}</h4>
                            @endif
                            @if (!empty($card['text']))
                                <p class="small text-muted mb-0">{!! nl2br(e($card['text'])) !!}</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</div>
@endif
