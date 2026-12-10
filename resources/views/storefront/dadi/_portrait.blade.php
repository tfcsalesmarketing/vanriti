@php
    $dadiPortrait = 'images/dadi-portrait.svg';
    $hasPortrait = file_exists(public_path($dadiPortrait));
@endphp

<div class="dadi-portrait">
    @if ($hasPortrait)
        <img
            src="{{ asset($dadiPortrait) }}"
            alt="{{ store_name() }} ki Dadi"
            class="dadi-portrait-img"
        >
    @else
        <div class="dadi-portrait-mark" aria-hidden="true">
            <span>D</span>
        </div>
    @endif
</div>