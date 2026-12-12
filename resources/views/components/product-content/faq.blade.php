@props(['data' => []])
@php $uid = 'vrFaq_' . uniqid(); $defaultOpen = !empty($data['default_open']); @endphp
<div>
    @if(!empty($data['heading']))<h3 class="fw-bold mb-3">{{ $data['heading'] }}</h3>@endif
    <div class="accordion" id="{{ $uid }}">
        @foreach($data['items'] ?? [] as $idx => $item)
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button {{ ($defaultOpen && $idx === 0) ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $uid }}_{{ $idx }}">
                        {{ $item['question'] ?? '' }}
                    </button>
                </h2>
                <div id="{{ $uid }}_{{ $idx }}" class="accordion-collapse collapse {{ ($defaultOpen && $idx === 0) ? 'show' : '' }}" data-bs-parent="#{{ $uid }}">
                    <div class="accordion-body small text-muted">{{ $item['answer'] ?? '' }}</div>
                </div>
            </div>
        @endforeach
    </div>
</div>
