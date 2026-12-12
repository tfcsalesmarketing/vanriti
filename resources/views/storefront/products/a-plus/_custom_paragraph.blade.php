@php
    $heading = $data['heading'] ?? '';
    $body = $data['body'] ?? '';
    $align = in_array($data['align'] ?? 'left', ['left', 'center'], true) ? $data['align'] : 'left';
@endphp

@if ($heading || $body)
<div class="vr-aplus-module mb-4">
    <div class="p-4 rounded-3 border bg-white text-{{ $align }}">
        @if ($heading)
            <h3 class="h5 fw-bold mb-2" style="color: var(--vr-green-dark);">{{ $heading }}</h3>
        @endif
        @if ($body)
            <div class="text-muted" style="line-height: 1.7;">
                {!! Str::contains($body, ['<p', '<ul', '<ol', '<li', '<b', '<strong', '<div', '<br']) ? clean_html($body) : nl2br(e($body)) !!}
            </div>
        @endif
    </div>
</div>
@endif
