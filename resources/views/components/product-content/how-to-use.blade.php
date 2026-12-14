@props(['data' => []])
@php
    $isVert = ($data['layout'] ?? 'horizontal') === 'vertical';
    $cols = (int) ($data['columns'] ?? 3);
    $colClass = $isVert ? 'col-12' : match ($cols) { 1 => 'col-12', 2 => 'col-md-6', 4 => 'col-md-3', 6 => 'col-md-2', default => 'col-md-4' };
    $align = $data['align'] ?? 'left';
    $justifyClass = match ($align) { 'center' => 'justify-content-center text-center', 'right' => 'justify-content-end text-end', default => 'justify-content-start text-start' };
@endphp
<div>
    @if(!empty($data['heading']))<h3 class="fw-bold mb-3 text-{{ $align }}">{{ $data['heading'] }}</h3>@endif
    <div class="row g-3 {{ $justifyClass }}">
        @foreach($data['steps'] ?? [] as $idx => $step)
            <div class="{{ $colClass }}">
                <div class="border rounded-3 p-3 h-100">
                    <span class="badge bg-success mb-2">Step {{ $idx + 1 }}</span>
                    @if(!empty($step['image']))
                        <img src="{{ image_url($step['image']) }}" alt="{{ $step['title'] ?? '' }}" loading="lazy" class="img-fluid rounded mb-2 d-block">
                    @endif
                    <h6 class="fw-semibold mb-1">{{ $step['title'] ?? '' }}</h6>
                    @if(!empty($step['description']))<p class="small text-muted mb-0">{{ $step['description'] }}</p>@endif
                </div>
            </div>
        @endforeach
    </div>
</div>
