@props(['data' => []])
@php
    $tag = in_array($data['heading_tag'] ?? 'h2', ['h1','h2','h3','h4','h5','h6']) ? $data['heading_tag'] : 'h2';
    $align = $data['align'] ?? 'left';
    $textColor = $data['text_color'] ?? '#1f2937';
@endphp
<div class="text-{{ $align }}" style="color: {{ $textColor }};">
    @if(!empty($data['heading']))
        <{{ $tag }} class="fw-bold mb-3">{{ $data['heading'] }}</{{ $tag }}>
    @endif
    @if(!empty($data['body']))
        <div class="vr-aplus-richtext">{!! $data['body'] !!}</div>
    @endif
</div>
