@props(['data' => []])
<div style="height: {{ $data['height'] ?? '32px' }};" class="d-flex align-items-center justify-content-center">
    @if(!empty($data['show_divider']))
        <hr style="width: {{ $data['divider_width'] ?? '100%' }}; border-top: {{ $data['divider_thickness'] ?? '1px' }} solid {{ $data['divider_color'] ?? '#e5e2dc' }}; opacity: 1; margin: 0;">
    @endif
</div>
