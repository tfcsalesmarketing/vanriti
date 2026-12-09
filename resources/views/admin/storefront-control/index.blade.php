@extends('admin.layouts.app')

@section('title', 'Storefront Control')

@section('content')
<form method="POST" action="{{ route('admin.storefront-control.update') }}" id="vrStorefrontControlForm">
    @csrf

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="mb-0 fw-bold">Storefront Control</h5>
            <div class="text-muted small mt-0.5">Manage the top header marquee announcement tags and quick storefront merchandising blocks</div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('home') }}" target="_blank" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1.5">
                <i class="bi bi-box-arrow-up-right"></i><span>View Storefront</span>
            </a>
            <button type="submit" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1.5 shadow-sm px-3">
                <i class="bi bi-check2"></i><span>Save Storefront Control</span>
            </button>
        </div>
    </div>

    {{-- Live Preview --}}
    <div class="card table-card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center py-2">
            <span class="fw-semibold small"><i class="bi bi-eye me-1 text-primary"></i>Live Header Announcement Marquee Preview</span>
            <span class="badge bg-light text-muted border small" id="vrPreviewModeBadge">
                {{ $announceEnabled ? ($marqueeEnabled ? 'Scrolling Marquee' : 'Static Bar') : 'Hidden' }}
            </span>
        </div>
        <div class="card-body p-0 overflow-hidden">
            <div id="vrLiveAnnouncePreview"
                 class="vr-admin-announce-preview {{ $announceEnabled ? '' : 'opacity-50' }}"
                 style="--vr-preview-duration: {{ $marqueeSpeed }}s;">
                <div class="vr-admin-announce-track" id="vrLivePreviewTrack"></div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        {{-- Left Column: Display Settings --}}
        <div class="col-12 col-lg-4">
            <div class="card table-card h-100">
                <div class="card-header py-2.5">
                    <i class="bi bi-sliders me-1 text-muted"></i>
                    <span>Marquee Display Controls</span>
                </div>
                <div class="card-body p-3 d-flex flex-column gap-3">
                    <div class="p-2.5 rounded-3 border bg-light-subtle d-flex align-items-center justify-content-between">
                        <div class="pe-2">
                            <label class="form-check-label small fw-semibold d-block mb-0" for="announce_bar_enabled">Show Header Bar</label>
                            <small class="text-muted" style="font-size: 0.72rem;">Display the top announcement strip above navbar</small>
                        </div>
                        <div class="form-check form-switch m-0 ps-0">
                            <input type="checkbox" class="form-check-input" style="width: 2.2em; height: 1.2em; cursor: pointer;"
                                   id="announce_bar_enabled" name="announce_bar_enabled" value="1"
                                   {{ old('announce_bar_enabled', $announceEnabled) ? 'checked' : '' }}>
                        </div>
                    </div>

                    <div class="p-2.5 rounded-3 border bg-light-subtle d-flex align-items-center justify-content-between">
                        <div class="pe-2">
                            <label class="form-check-label small fw-semibold d-block mb-0" for="announce_marquee_enabled">Scrolling Marquee Mode</label>
                            <small class="text-muted" style="font-size: 0.72rem;">Continuously scroll multiple tags across the header</small>
                        </div>
                        <div class="form-check form-switch m-0 ps-0">
                            <input type="checkbox" class="form-check-input" style="width: 2.2em; height: 1.2em; cursor: pointer;"
                                   id="announce_marquee_enabled" name="announce_marquee_enabled" value="1"
                                   {{ old('announce_marquee_enabled', $marqueeEnabled) ? 'checked' : '' }}>
                        </div>
                    </div>

                    <div class="p-2.5 rounded-3 border bg-light-subtle d-flex align-items-center justify-content-between">
                        <div class="pe-2">
                            <label class="form-check-label small fw-semibold d-block mb-0" for="announce_marquee_pause_on_hover">Pause on Hover</label>
                            <small class="text-muted" style="font-size: 0.72rem;">Pause marquee movement when customer hovers</small>
                        </div>
                        <div class="form-check form-switch m-0 ps-0">
                            <input type="checkbox" class="form-check-input" style="width: 2.2em; height: 1.2em; cursor: pointer;"
                                   id="announce_marquee_pause_on_hover" name="announce_marquee_pause_on_hover" value="1"
                                   {{ old('announce_marquee_pause_on_hover', $pauseOnHover) ? 'checked' : '' }}>
                        </div>
                    </div>

                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="form-label small fw-semibold mb-0" for="announce_marquee_speed">Scroll Duration (seconds)</label>
                            <span class="badge bg-light text-dark border small" id="vrSpeedLabel">{{ old('announce_marquee_speed', $marqueeSpeed) }}s</span>
                        </div>
                        <input type="number" class="form-control form-control-sm" id="announce_marquee_speed"
                               name="announce_marquee_speed" min="8" max="90"
                               value="{{ old('announce_marquee_speed', $marqueeSpeed) }}">
                        <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">Lower number = faster scroll (recommended: 20–35 seconds).</small>
                    </div>

                    <div class="alert alert-light border small mb-0 p-2.5 rounded-3">
                        <div class="fw-semibold text-dark mb-1"><i class="bi bi-info-circle me-1 text-primary"></i>Dynamic Placeholders</div>
                        <span class="text-muted" style="font-size: 0.74rem;">
                            Use <code>{free_shipping_threshold}</code> inside any tag text to auto-insert your configured Free Shipping amount (currently <strong>{{ setting('free_shipping_threshold', 499) }}</strong>).
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column: Multiple Marquee Tags Builder --}}
        <div class="col-12 col-lg-8">
            <div class="card table-card h-100">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 py-2.5">
                    <div>
                        <i class="bi bi-tags me-1 text-muted"></i>
                        <span>Header Marquee Announcement Tags</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary py-0.5 px-2.5" id="vrAddMarqueeTagBtn">
                        <i class="bi bi-plus-lg me-1"></i>Add Marquee Tag
                    </button>
                </div>
                <div class="card-body p-3">
                    <div id="vrMarqueeTagsList" class="d-flex flex-column gap-2.5">
                        @foreach ($items as $index => $tag)
                            <div class="vr-tag-row border rounded-3 p-2.5 bg-light-subtle" data-tag-row>
                                <div class="row g-2 align-items-center">
                                    <div class="col-12 col-md-3">
                                        <label class="form-label small text-muted mb-0.5" style="font-size: 0.70rem;">Highlight Badge (optional)</label>
                                        <input type="text" class="form-control form-control-sm js-tag-badge"
                                               name="tags[{{ $index }}][badge]"
                                               value="{{ $tag['badge'] }}"
                                               maxlength="40"
                                               placeholder="e.g. WELCOME10">
                                    </div>
                                    <div class="col-12 col-md-5">
                                        <label class="form-label small text-muted mb-0.5" style="font-size: 0.70rem;">Announcement Message</label>
                                        <input type="text" class="form-control form-control-sm js-tag-text"
                                               name="tags[{{ $index }}][text]"
                                               value="{{ $tag['text'] }}"
                                               maxlength="180"
                                               placeholder="e.g. Free shipping above {free_shipping_threshold}">
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label small text-muted mb-0.5" style="font-size: 0.70rem;">Click Link URL (optional)</label>
                                        <input type="text" class="form-control form-control-sm js-tag-url"
                                               name="tags[{{ $index }}][url]"
                                               value="{{ $tag['url'] }}"
                                               maxlength="255"
                                               placeholder="/shop or https://...">
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                                    <div class="form-check form-switch m-0">
                                        <input type="hidden" class="js-tag-active-hidden" name="tags[{{ $index }}][active]" value="0">
                                        <input type="checkbox" class="form-check-input js-tag-active"
                                               name="tags[{{ $index }}][active]" value="1"
                                               id="vrTagActive_{{ $index }}"
                                               {{ $tag['active'] ? 'checked' : '' }}>
                                        <label class="form-check-label small fw-semibold" for="vrTagActive_{{ $index }}">Active</label>
                                    </div>
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1.5 js-move-up" title="Move Up"><i class="bi bi-arrow-up"></i></button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1.5 js-move-down" title="Move Down"><i class="bi bi-arrow-down"></i></button>
                                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1.5 js-remove-tag" title="Remove Tag"><i class="bi bi-trash"></i></button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div id="vrEmptyTagsNotice" class="text-center text-muted py-4 border rounded-3 bg-light-subtle {{ count($items) > 0 ? 'd-none' : '' }}">
                        No marquee tags yet. Click <strong>Add Marquee Tag</strong> above to add one.
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Related Storefront Modules --}}
    <div class="row g-3 mt-1">
        <div class="col-12 col-md-4">
            <a href="{{ route('admin.banners.index') }}" class="card table-card text-decoration-none text-reset h-100">
                <div class="card-body d-flex align-items-center gap-3 p-3">
                    <div class="rounded-3 bg-primary-subtle text-primary p-2.5"><i class="bi bi-images fs-5"></i></div>
                    <div>
                        <div class="fw-semibold small">Banners &amp; Sliders</div>
                        <div class="text-muted" style="font-size: 0.74rem;">Manage hero sliders and section banners</div>
                    </div>
                    <i class="bi bi-chevron-right ms-auto text-muted"></i>
                </div>
            </a>
        </div>
        <div class="col-12 col-md-4">
            <a href="{{ route('admin.reels.index') }}" class="card table-card text-decoration-none text-reset h-100">
                <div class="card-body d-flex align-items-center gap-3 p-3">
                    <div class="rounded-3 bg-danger-subtle text-danger p-2.5"><i class="bi bi-instagram fs-5"></i></div>
                    <div>
                        <div class="fw-semibold small">Instagram Reels</div>
                        <div class="text-muted" style="font-size: 0.74rem;">Manage shoppable reels &amp; tagged products</div>
                    </div>
                    <i class="bi bi-chevron-right ms-auto text-muted"></i>
                </div>
            </a>
        </div>
        <div class="col-12 col-md-4">
            <a href="{{ route('admin.categories.index') }}" class="card table-card text-decoration-none text-reset h-100">
                <div class="card-body d-flex align-items-center gap-3 p-3">
                    <div class="rounded-3 bg-success-subtle text-success p-2.5"><i class="bi bi-diagram-3 fs-5"></i></div>
                    <div>
                        <div class="fw-semibold small">Homepage Categories</div>
                        <div class="text-muted" style="font-size: 0.74rem;">Control categories highlighted on storefront</div>
                    </div>
                    <i class="bi bi-chevron-right ms-auto text-muted"></i>
                </div>
            </a>
        </div>
    </div>
</form>

<style nonce="{{ $cspNonce }}">
.vr-admin-announce-preview {
    background: linear-gradient(135deg, #1b2e1a 0%, #263D25 50%, #1a3020 100%);
    color: #fbf9f3;
    font-size: 0.82rem;
    letter-spacing: 0.04em;
    padding: 0.6rem 0;
    overflow: hidden;
    white-space: nowrap;
}
.vr-admin-announce-track {
    display: inline-flex;
    align-items: center;
    gap: 1.5rem;
    padding: 0 1.25rem;
}
.vr-admin-announce-preview.is-scrolling .vr-admin-announce-track {
    animation: vrAdminMarquee var(--vr-preview-duration, 28s) linear infinite;
}
.vr-admin-announce-preview.is-pause:hover .vr-admin-announce-track {
    animation-play-state: paused;
}
.vr-admin-announce-tag strong {
    color: #F0E8C8;
    background: rgba(255,255,255,0.12);
    padding: 0.1rem 0.45rem;
    border-radius: 4px;
    margin-right: 0.35rem;
}
@keyframes vrAdminMarquee {
    0% { transform: translateX(0); }
    100% { transform: translateX(-50%); }
}
</style>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}">
(function () {
    var listEl = document.getElementById('vrMarqueeTagsList');
    var addBtn = document.getElementById('vrAddMarqueeTagBtn');
    var emptyNotice = document.getElementById('vrEmptyTagsNotice');
    var enabledInput = document.getElementById('announce_bar_enabled');
    var marqueeInput = document.getElementById('announce_marquee_enabled');
    var pauseInput = document.getElementById('announce_marquee_pause_on_hover');
    var speedInput = document.getElementById('announce_marquee_speed');
    var speedLabel = document.getElementById('vrSpeedLabel');
    var previewEl = document.getElementById('vrLiveAnnouncePreview');
    var previewTrack = document.getElementById('vrLivePreviewTrack');
    var modeBadge = document.getElementById('vrPreviewModeBadge');
    var threshold = @json((string) setting('free_shipping_threshold', 499));

    if (!listEl) return;

    function escHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function reindexRows() {
        var rows = listEl.querySelectorAll('[data-tag-row]');
        rows.forEach(function (row, idx) {
            row.querySelector('.js-tag-badge').setAttribute('name', 'tags[' + idx + '][badge]');
            row.querySelector('.js-tag-text').setAttribute('name', 'tags[' + idx + '][text]');
            row.querySelector('.js-tag-url').setAttribute('name', 'tags[' + idx + '][url]');
            row.querySelector('.js-tag-active-hidden').setAttribute('name', 'tags[' + idx + '][active]');
            var cb = row.querySelector('.js-tag-active');
            var newId = 'vrTagActive_' + idx;
            cb.setAttribute('name', 'tags[' + idx + '][active]');
            cb.setAttribute('id', newId);
            var label = row.querySelector('label.form-check-label');
            if (label) label.setAttribute('for', newId);
        });
        if (emptyNotice) {
            emptyNotice.classList.toggle('d-none', rows.length > 0);
        }
    }

    function buildRowHtml(idx) {
        return '<div class="vr-tag-row border rounded-3 p-2.5 bg-light-subtle" data-tag-row>' +
            '<div class="row g-2 align-items-center">' +
                '<div class="col-12 col-md-3">' +
                    '<label class="form-label small text-muted mb-0.5" style="font-size: 0.70rem;">Highlight Badge (optional)</label>' +
                    '<input type="text" class="form-control form-control-sm js-tag-badge" name="tags[' + idx + '][badge]" value="" maxlength="40" placeholder="e.g. WELCOME10">' +
                '</div>' +
                '<div class="col-12 col-md-5">' +
                    '<label class="form-label small text-muted mb-0.5" style="font-size: 0.70rem;">Announcement Message</label>' +
                    '<input type="text" class="form-control form-control-sm js-tag-text" name="tags[' + idx + '][text]" value="" maxlength="180" placeholder="e.g. Free shipping above {free_shipping_threshold}">' +
                '</div>' +
                '<div class="col-12 col-md-4">' +
                    '<label class="form-label small text-muted mb-0.5" style="font-size: 0.70rem;">Click Link URL (optional)</label>' +
                    '<input type="text" class="form-control form-control-sm js-tag-url" name="tags[' + idx + '][url]" value="" maxlength="255" placeholder="/shop or https://...">' +
                '</div>' +
            '</div>' +
            '<div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">' +
                '<div class="form-check form-switch m-0">' +
                    '<input type="hidden" class="js-tag-active-hidden" name="tags[' + idx + '][active]" value="0">' +
                    '<input type="checkbox" class="form-check-input js-tag-active" name="tags[' + idx + '][active]" value="1" id="vrTagActive_' + idx + '" checked>' +
                    '<label class="form-check-label small fw-semibold" for="vrTagActive_' + idx + '">Active</label>' +
                '</div>' +
                '<div class="d-flex align-items-center gap-1">' +
                    '<button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1.5 js-move-up" title="Move Up"><i class="bi bi-arrow-up"></i></button>' +
                    '<button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1.5 js-move-down" title="Move Down"><i class="bi bi-arrow-down"></i></button>' +
                    '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-1.5 js-remove-tag" title="Remove Tag"><i class="bi bi-trash"></i></button>' +
                '</div>' +
            '</div>' +
        '</div>';
    }

    function renderPreview() {
        var enabled = enabledInput && enabledInput.checked;
        var marquee = marqueeInput && marqueeInput.checked;
        var pause = pauseInput && pauseInput.checked;
        var speed = parseInt(speedInput && speedInput.value ? speedInput.value : '28', 10) || 28;
        if (speedLabel) speedLabel.textContent = speed + 's';

        previewEl.classList.toggle('opacity-50', !enabled);
        previewEl.classList.toggle('is-scrolling', !!(enabled && marquee));
        previewEl.classList.toggle('is-pause', !!pause);
        previewEl.style.setProperty('--vr-preview-duration', speed + 's');

        if (modeBadge) {
            modeBadge.textContent = !enabled ? 'Hidden' : (marquee ? 'Scrolling Marquee' : 'Static Bar');
        }

        var parts = [];
        listEl.querySelectorAll('[data-tag-row]').forEach(function (row) {
            var isActive = row.querySelector('.js-tag-active').checked;
            if (!isActive) return;

            var badge = row.querySelector('.js-tag-badge').value.trim().replace(/\{free_shipping_threshold\}/g, threshold);
            var text = row.querySelector('.js-tag-text').value.trim().replace(/\{free_shipping_threshold\}/g, threshold);
            if (!badge && !text) return;

            var itemHtml = '<span class="vr-admin-announce-tag">'
                + (badge ? '<strong>' + escHtml(badge) + '</strong>' : '')
                + escHtml(text)
                + '</span>';
            parts.push(itemHtml);
        });

        if (parts.length === 0) {
            previewTrack.innerHTML = '<span class="opacity-75">No active announcement tags configured</span>';
            previewEl.classList.remove('is-scrolling');
            return;
        }

        var joined = parts.join('<span class="opacity-50">&bull;</span>');
        previewTrack.innerHTML = marquee
            ? joined + '<span class="opacity-50">&bull;</span>' + joined
            : joined;
    }

    if (addBtn) {
        addBtn.addEventListener('click', function () {
            var count = listEl.querySelectorAll('[data-tag-row]').length;
            listEl.insertAdjacentHTML('beforeend', buildRowHtml(count));
            reindexRows();
            renderPreview();
        });
    }

    listEl.addEventListener('click', function (e) {
        var row = e.target.closest('[data-tag-row]');
        if (!row) return;

        if (e.target.closest('.js-remove-tag')) {
            row.remove();
            reindexRows();
            renderPreview();
            return;
        }

        if (e.target.closest('.js-move-up') && row.previousElementSibling) {
            row.parentNode.insertBefore(row, row.previousElementSibling);
            reindexRows();
            renderPreview();
            return;
        }

        if (e.target.closest('.js-move-down') && row.nextElementSibling) {
            row.parentNode.insertBefore(row.nextElementSibling, row);
            reindexRows();
            renderPreview();
        }
    });

    listEl.addEventListener('input', renderPreview);
    listEl.addEventListener('change', renderPreview);

    [enabledInput, marqueeInput, pauseInput, speedInput].forEach(function (el) {
        if (!el) return;
        el.addEventListener('input', renderPreview);
        el.addEventListener('change', renderPreview);
    });

    renderPreview();
})();
</script>
@endpush
