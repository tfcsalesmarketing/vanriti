@props(['data' => []])
<div>
    @if(!empty($data['heading']))<h3 class="fw-bold mb-3">{{ $data['heading'] }}</h3>@endif
    <div class="row g-3">
        @foreach($data['items'] ?? [] as $item)
            <div class="col-md-4">
                <div class="border rounded-3 p-3 h-100 bg-white shadow-sm">
                    @if(!empty($item['quote']))<p class="small fst-italic mb-2">"{{ $item['quote'] }}"</p>@endif
                    <div class="d-flex align-items-center gap-2">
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
