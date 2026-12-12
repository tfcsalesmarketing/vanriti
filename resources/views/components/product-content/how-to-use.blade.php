@props(['data' => []])
@php $isVert = ($data['layout'] ?? 'horizontal') === 'vertical'; @endphp
<div>
    @if(!empty($data['heading']))<h3 class="fw-bold mb-3">{{ $data['heading'] }}</h3>@endif
    <div class="row g-3">
        @foreach($data['steps'] ?? [] as $idx => $step)
            <div class="{{ $isVert ? 'col-12' : 'col-md-4' }}">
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
