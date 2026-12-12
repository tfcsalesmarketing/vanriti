@props(['data' => []])
<div>
    @if(!empty($data['heading']))<h3 class="fw-bold mb-3">{{ $data['heading'] }}</h3>@endif
    <div class="row g-3">
        @foreach($data['items'] ?? [] as $item)
            <div class="col-md-4">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    @if(!empty($item['image']))
                        <img src="{{ image_url($item['image']) }}" alt="{{ $item['name'] ?? '' }}" loading="lazy" class="img-fluid rounded mb-2" style="max-height: 150px; object-fit: cover;">
                    @endif
                    <h5 class="fw-semibold mb-1">{{ $item['name'] ?? '' }}</h5>
                    @if(!empty($item['benefits']))<p class="small text-muted mb-0">{{ $item['benefits'] }}</p>@endif
                </div>
            </div>
        @endforeach
    </div>
</div>
