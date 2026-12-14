@extends('admin.layouts.app')

@section('title', 'A+ Visual Content Builder — ' . $product->name)

@section('content')
<style>
    .vr-builder-wrap {
        display: flex;
        flex-direction: column;
        height: calc(100vh - 110px);
        min-height: 660px;
        background: #f8f7f4;
        border: 1px solid #e5e2dc;
        border-radius: 10px;
        overflow: hidden;
    }
    .vr-builder-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 16px;
        background: #ffffff;
        border-bottom: 1px solid #e5e2dc;
        gap: 12px;
        flex-wrap: wrap;
    }
    .vr-builder-body {
        display: grid;
        grid-template-columns: 260px 1fr 350px;
        flex: 1;
        min-height: 0;
    }
    .vr-panel-left, .vr-panel-right {
        background: #ffffff;
        overflow-y: auto;
        padding: 14px;
    }
    .vr-panel-left { border-right: 1px solid #e5e2dc; }
    .vr-panel-right { border-left: 1px solid #e5e2dc; }
    .vr-panel-center {
        background: #f2efe9;
        overflow-y: auto;
        padding: 20px;
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    .vr-canvas {
        background: #ffffff;
        width: 100%;
        max-width: 1120px;
        min-height: 520px;
        border-radius: 8px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        padding: 16px;
        transition: max-width 0.2s ease;
    }
    .vr-canvas.mode-tablet { max-width: 768px; }
    .vr-canvas.mode-mobile { max-width: 390px; }
    .vr-block-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 10px;
        border: 1px solid #e5e2dc;
        border-radius: 7px;
        margin-bottom: 8px;
        cursor: pointer;
        background: #faf9f6;
        transition: all 0.15s ease;
        font-size: 13px;
    }
    .vr-block-item:hover { border-color: #263D25; background: #f0f4ef; }
    .vr-section-card {
        position: relative;
        border: 2px solid transparent;
        border-radius: 8px;
        margin-bottom: 14px;
        padding: 10px;
        background: #ffffff;
        transition: border-color 0.15s ease;
        cursor: pointer;
    }
    .vr-section-card:hover { border-color: #b8c7b6; }
    .vr-section-card.selected { border-color: #263D25; box-shadow: 0 0 0 3px rgba(38,61,37,0.1); }
    .vr-section-card.is-hidden { opacity: 0.45; }
    .vr-section-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-bottom: 6px;
        margin-bottom: 8px;
        border-bottom: 1px dashed #e5e2dc;
        font-size: 12px;
    }
    .vr-btn-xs { padding: 2px 6px; font-size: 11px; line-height: 1.3; }
    .vr-repeater-item {
        background: #faf9f6;
        border: 1px solid #e5e2dc;
        border-radius: 7px;
        padding: 10px;
        margin-bottom: 8px;
    }
    @media (max-width: 1100px) {
        .vr-builder-body { grid-template-columns: 220px 1fr 300px; }
    }
</style>

<div class="vr-builder-wrap" id="vrAPlusEditor">
    {{-- Top Toolbar --}}
    <div class="vr-builder-topbar">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.products.edit', $product->slug) }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
            <div>
                <div class="fw-semibold small">{{ $product->name }}</div>
                <div class="text-muted" style="font-size: 11px;">
                    Status: <span id="vrStatusBadge" class="badge {{ $content->status === 'published' ? 'bg-success' : 'bg-warning text-dark' }}">{{ ucfirst($content->status ?? 'draft') }}</span>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <select id="vrLayoutMode" class="form-select form-select-sm" style="width: auto;" title="Frontend Layout Mode">
                <option value="below_details" {{ ($content->layout_mode ?? 'below_details') === 'below_details' ? 'selected' : '' }}>Below Product Details</option>
                <option value="full_custom" {{ ($content->layout_mode ?? '') === 'full_custom' ? 'selected' : '' }}>Full Custom Layout</option>
            </select>

            <div class="btn-group btn-group-sm" role="group" aria-label="Viewport">
                <button type="button" class="btn btn-outline-secondary active" data-viewport="desktop" title="Desktop"><i class="bi bi-display"></i></button>
                <button type="button" class="btn btn-outline-secondary" data-viewport="tablet" title="Tablet"><i class="bi bi-tablet"></i></button>
                <button type="button" class="btn btn-outline-secondary" data-viewport="mobile" title="Mobile"><i class="bi bi-phone"></i></button>
            </div>

            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-secondary" id="vrUndoBtn" title="Undo"><i class="bi bi-arrow-counterclockwise"></i></button>
                <button type="button" class="btn btn-outline-secondary" id="vrRedoBtn" title="Redo"><i class="bi bi-arrow-clockwise"></i></button>
            </div>

            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-clock-history"></i> Versions ({{ $versions->count() }})
                </button>
                <ul class="dropdown-menu dropdown-menu-end" style="max-height: 280px; overflow-y: auto;">
                    @forelse($versions as $ver)
                        <li>
                            <button type="button" class="dropdown-item small vr-restore-version" data-version-id="{{ $ver->id }}">
                                v{{ $ver->version_number }} — {{ $ver->created_at?->format('d M Y H:i') }}
                            </button>
                        </li>
                    @empty
                        <li><span class="dropdown-item-text text-muted small">No published versions yet</span></li>
                    @endforelse
                </ul>
            </div>

            <a href="{{ route('admin.products.a-plus.preview', $product->slug) }}" target="_blank" class="btn btn-sm btn-outline-dark">
                <i class="bi bi-eye"></i> Preview
            </a>
            <span id="vrToastMsg" class="small fw-semibold text-success" style="display:none;"></span>
            <button type="button" class="btn btn-sm btn-outline-success" id="vrSaveDraftBtn">
                <i class="bi bi-save"></i> Save Draft
            </button>
            <button type="button" class="btn btn-sm btn-success fw-semibold" id="vrPublishBtn">
                <i class="bi bi-cloud-upload"></i> Publish
            </button>
        </div>
    </div>

    {{-- Three-Panel Body --}}
    <div class="vr-builder-body">
        {{-- Left Panel: Block Library & Templates --}}
        <div class="vr-panel-left">
            <ul class="nav nav-pills nav-fill mb-3 small" role="tablist">
                <li class="nav-item"><button class="nav-link active py-1" data-bs-toggle="pill" data-bs-target="#vrTabBlocks" type="button">Blocks</button></li>
                <li class="nav-item"><button class="nav-link py-1" data-bs-toggle="pill" data-bs-target="#vrTabTemplates" type="button">Templates</button></li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="vrTabBlocks">
                    <input type="text" id="vrBlockSearch" class="form-control form-control-sm mb-2" placeholder="Search blocks...">
                    <div id="vrBlockLibrary">
                        @foreach($blockTypes as $type => $meta)
                            <div class="vr-block-item" data-block-type="{{ $type }}" data-label="{{ strtolower($meta['label'] ?? $type) }}">
                                <i class="bi {{ $meta['icon'] ?? 'bi-square' }} text-success"></i>
                                <div>
                                    <div class="fw-semibold">{{ $meta['label'] ?? $type }}</div>
                                    <div class="text-muted" style="font-size: 11px;">{{ $meta['category'] ?? 'Content' }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="tab-pane fade" id="vrTabTemplates">
                    <button type="button" class="btn btn-sm btn-outline-success w-100 mb-3" id="vrSaveTemplateBtn">
                        <i class="bi bi-bookmark-plus"></i> Save Page as Template
                    </button>
                    <div id="vrTemplatesList">
                        @forelse($templates as $tpl)
                            <div class="border rounded p-2 mb-2 bg-light">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-semibold small">{{ $tpl->name }}</span>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-success vr-btn-xs vr-apply-template" data-template='@json($tpl->content_json)'>Apply</button>
                                        <button type="button" class="btn btn-outline-danger vr-btn-xs vr-delete-template" data-id="{{ $tpl->id }}">&times;</button>
                                    </div>
                                </div>
                                @if($tpl->description)
                                    <div class="text-muted" style="font-size: 11px;">{{ $tpl->description }}</div>
                                @endif
                            </div>
                        @empty
                            <p class="text-muted small">No saved templates yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Center Panel: Live Real-Time Canvas --}}
        <div class="vr-panel-center">
            <div class="vr-canvas mode-desktop" id="vrCanvas"></div>
        </div>

        {{-- Right Panel: Dynamic Visual Settings --}}
        <div class="vr-panel-right">
            <div class="fw-semibold small text-uppercase text-muted mb-2">Block Customisation</div>
            <div id="vrSettingsPanel">
                <p class="text-muted small">Select a section on the canvas to edit its content and styling.</p>
            </div>
        </div>
    </div>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
(function() {
    const csrfToken = '{{ csrf_token() }}';
    const mediaBaseUrl = @json(rtrim(image_url(''), '/'));
    const routes = {
        draft: @json(route('admin.products.a-plus.draft', $product->slug)),
        publish: @json(route('admin.products.a-plus.publish', $product->slug)),
        upload: @json(route('admin.products.a-plus.upload', $product->slug)),
        restoreBase: @json(url('admin/products/' . $product->slug . '/a-plus-builder/versions')),
        storeTemplate: @json(route('admin.a-plus.templates.store')),
        deleteTemplateBase: @json(url('admin/a-plus-templates')),
    };

    const blockTypes = @json($blockTypes);
    let sections = @json($content->draft_json['sections'] ?? $content->published_json['sections'] ?? []);
    if (!Array.isArray(sections)) sections = [];

    let selectedIndex = sections.length ? 0 : -1;
    let historyStack = [JSON.stringify(sections)];
    let historyPointer = 0;

    const canvasEl = document.getElementById('vrCanvas');
    const settingsEl = document.getElementById('vrSettingsPanel');

    const urlMap = {};
    function resolveImg(path) {
        if (!path) return '';
        if (urlMap[path]) return urlMap[path];
        if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('/')) return path;
        return mediaBaseUrl ? (mediaBaseUrl + '/' + path.replace(/^\/+/, '')) : path;
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
    }

    function pushHistory() {
        const snap = JSON.stringify(sections);
        if (historyStack[historyPointer] === snap) return;
        historyStack = historyStack.slice(0, historyPointer + 1);
        historyStack.push(snap);
        historyPointer = historyStack.length - 1;
    }

    function defaultDataFor(type) {
        switch (type) {
            case 'banner': return { heading: 'Pure Botanical Care', subtitle: 'Crafted in small batches for daily wellness.', cta_text: 'Shop Now', cta_url: '#product-top', desktop_image: '', mobile_image: '', height: '340px', overlay_color: '#000000', overlay_opacity: '0.35', text_color: '#ffffff', align: 'center' };
            case 'rich_text': return { heading: 'Why Choose VANRITI', heading_tag: 'h2', body: '<p>100% natural, ethically sourced botanicals with zero synthetic additives.</p>', align: 'left', text_color: '#1f2937' };
            case 'image_text': return { layout: 'image_left', image: '', heading: 'Pure & Unrefined', body: '<p>Carefully shade-dried and finely milled to preserve natural potency.</p>', cta_text: '', cta_url: '' };
            case 'feature_cards': return { columns: '3', cards: [{ title: '100% Natural', description: 'Zero fillers or preservatives.', image: '' }, { title: 'Lab Tested', description: 'Quality checked in every batch.', image: '' }, { title: 'Cruelty Free', description: 'Ethically sourced ingredients.', image: '' }] };
            case 'image_slider': return { autoplay: true, speed: 4000, slides: [{ image: '', caption: 'Slide 1' }] };
            case 'video': return { heading: 'See It In Action', description: '', video_url: '', poster_image: '' };
            case 'ingredients': return { heading: 'Key Botanical Ingredients', items: [{ name: 'Pure Herb Extract', image: '', benefits: 'Supports natural nourishment and balance.' }] };
            case 'how_to_use': return { heading: 'How to Use', layout: 'horizontal', steps: [{ title: 'Step 1: Mix', description: 'Take 1-2 teaspoons with rose water or plain water.', image: '' }] };
            case 'comparison_table': return { heading: 'Compare & Choose', columns: ['Feature', 'VANRITI', 'Others'], highlight_col: 1, rows: [['100% Pure', 'Yes', 'No'], ['No Fillers', 'Yes', 'No']] };
            case 'faq': return { heading: 'Frequently Asked Questions', default_open: false, items: [{ question: 'Is this suitable for daily use?', answer: 'Yes, it is gentle and formulated for regular use.' }] };
            case 'testimonials': return { heading: 'Customer Stories', items: [{ name: 'Verified Buyer', quote: 'Amazing quality and packaging!', image: '' }] };
            case 'spacer': return { height: '32px', show_divider: true, divider_color: '#e5e2dc', divider_thickness: '1px', divider_width: '100%' };
            case 'custom_html': return { html: '<div class="p-3 bg-light rounded">Custom HTML Block</div>' };
            default: return {};
        }
    }

    function addBlock(type) {
        sections.push({
            id: 'sec_' + Date.now() + '_' + Math.random().toString(36).slice(2, 6),
            type: type,
            hidden: false,
            locked: false,
            visibility: 'all',
            padding_top: '24px',
            padding_bottom: '24px',
            bg_color: '#ffffff',
            data: defaultDataFor(type),
        });
        selectedIndex = sections.length - 1;
        pushHistory();
        render();
    }

    function renderBlockPreview(sec) {
        const d = sec.data || {};
        switch (sec.type) {
            case 'banner': {
                const bgImg = resolveImg(d.desktop_image);
                const align = d.align || 'center';
                const justify = align === 'left' ? 'justify-content-start' : (align === 'right' ? 'justify-content-end' : 'justify-content-center');
                return `
                    <div class="position-relative overflow-hidden rounded-3 d-flex align-items-center ${justify} text-${align}" style="min-height:${escapeHtml(d.height || '320px')};background-color:#263D25;">
                        ${bgImg ? `<img src="${escapeHtml(bgImg)}" class="position-absolute top-0 start-0 w-100 h-100 object-fit-cover" alt="">` : ''}
                        <div class="position-absolute top-0 start-0 w-100 h-100" style="background:${escapeHtml(d.overlay_color || '#000')};opacity:${escapeHtml(d.overlay_opacity || '0.35')};"></div>
                        <div class="position-relative p-4" style="color:${escapeHtml(d.text_color || '#fff')};z-index:2;max-width:640px;">
                            ${d.heading ? `<h2 class="fw-bold mb-2">${escapeHtml(d.heading)}</h2>` : ''}
                            ${d.subtitle ? `<p class="mb-3 opacity-90">${escapeHtml(d.subtitle)}</p>` : ''}
                            ${d.cta_text ? `<span class="btn btn-light btn-sm fw-semibold px-3">${escapeHtml(d.cta_text)}</span>` : ''}
                        </div>
                    </div>`;
            }
            case 'rich_text': {
                const tag = ['h1','h2','h3','h4','h5','h6'].includes(d.heading_tag) ? d.heading_tag : 'h2';
                return `
                    <div class="text-${escapeHtml(d.align || 'left')}" style="color:${escapeHtml(d.text_color || '#1f2937')};">
                        ${d.heading ? `<${tag} class="fw-bold mb-2">${escapeHtml(d.heading)}</${tag}>` : ''}
                        <div>${d.body || ''}</div>
                    </div>`;
            }
            case 'image_text': {
                const img = resolveImg(d.image);
                const rev = d.layout === 'image_right' ? 'flex-row-reverse' : '';
                return `
                    <div class="row align-items-center g-3 ${rev}">
                        <div class="col-md-6">
                            ${img ? `<img src="${escapeHtml(img)}" class="img-fluid rounded-3 w-100" alt="">` : `<div class="bg-light border rounded-3 d-flex align-items-center justify-content-center text-muted" style="height:180px;">Upload Image</div>`}
                        </div>
                        <div class="col-md-6">
                            ${d.heading ? `<h4 class="fw-bold mb-2">${escapeHtml(d.heading)}</h4>` : ''}
                            <div class="small mb-2">${d.body || ''}</div>
                            ${d.cta_text ? `<span class="btn btn-outline-dark btn-sm">${escapeHtml(d.cta_text)}</span>` : ''}
                        </div>
                    </div>`;
            }
            case 'feature_cards': {
                const cols = parseInt(d.columns || 3, 10);
                const colCls = cols === 2 ? 'col-md-6' : (cols === 4 ? 'col-md-3' : 'col-md-4');
                const cards = Array.isArray(d.cards) ? d.cards : [];
                return `<div class="row g-2">${cards.map(c => `
                    <div class="${colCls}">
                        <div class="border rounded-3 p-3 h-100 bg-light">
                            ${c.image ? `<img src="${escapeHtml(resolveImg(c.image))}" class="img-fluid rounded mb-2" style="max-height:110px;object-fit:cover;">` : ''}
                            <div class="fw-semibold small">${escapeHtml(c.title || '')}</div>
                            <div class="text-muted" style="font-size:12px;">${escapeHtml(c.description || '')}</div>
                        </div>
                    </div>`).join('')}</div>`;
            }
            case 'image_slider': {
                const slides = Array.isArray(d.slides) ? d.slides : [];
                const first = slides[0] || {};
                const img = resolveImg(first.image);
                return `
                    <div class="border rounded-3 overflow-hidden bg-light text-center p-2">
                        ${img ? `<img src="${escapeHtml(img)}" class="img-fluid rounded" style="max-height:260px;object-fit:cover;">` : `<div class="py-5 text-muted small"><i class="bi bi-images fs-3 d-block"></i>Slider (${slides.length} slide${slides.length === 1 ? '' : 's'}) — Upload images on the right</div>`}
                        ${first.caption ? `<div class="small text-muted mt-1">${escapeHtml(first.caption)}</div>` : ''}
                    </div>`;
            }
            case 'video': {
                const vUrl = resolveImg(d.video_url);
                return `
                    <div class="text-center">
                        ${d.heading ? `<h5 class="fw-bold mb-1">${escapeHtml(d.heading)}</h5>` : ''}
                        ${d.description ? `<p class="small text-muted mb-2">${escapeHtml(d.description)}</p>` : ''}
                        ${vUrl ? `<video controls class="w-100 rounded-3" style="max-height:280px;"><source src="${escapeHtml(vUrl)}"></video>` : `<div class="bg-light border rounded-3 py-4 text-muted small"><i class="bi bi-play-btn fs-3 d-block"></i>Upload or paste Video URL</div>`}
                    </div>`;
            }
            case 'ingredients': {
                const items = Array.isArray(d.items) ? d.items : [];
                return `
                    ${d.heading ? `<h5 class="fw-bold mb-2">${escapeHtml(d.heading)}</h5>` : ''}
                    <div class="row g-2">${items.map(it => `
                        <div class="col-md-4">
                            <div class="border rounded-3 p-2 h-100 bg-light">
                                ${it.image ? `<img src="${escapeHtml(resolveImg(it.image))}" class="img-fluid rounded mb-2" style="max-height:90px;object-fit:cover;">` : ''}
                                <div class="fw-semibold small">${escapeHtml(it.name || '')}</div>
                                <div class="text-muted" style="font-size:11px;">${escapeHtml(it.benefits || '')}</div>
                            </div>
                        </div>`).join('')}</div>`;
            }
            case 'how_to_use': {
                const steps = Array.isArray(d.steps) ? d.steps : [];
                const cls = d.layout === 'vertical' ? 'col-12' : 'col-md-4';
                return `
                    ${d.heading ? `<h5 class="fw-bold mb-2">${escapeHtml(d.heading)}</h5>` : ''}
                    <div class="row g-2">${steps.map((st, i) => `
                        <div class="${cls}">
                            <div class="border rounded-3 p-2 h-100">
                                <span class="badge bg-success mb-1">Step ${i + 1}</span>
                                <div class="fw-semibold small">${escapeHtml(st.title || '')}</div>
                                <div class="text-muted" style="font-size:11px;">${escapeHtml(st.description || '')}</div>
                            </div>
                        </div>`).join('')}</div>`;
            }
            case 'comparison_table': {
                const cols = Array.isArray(d.columns) ? d.columns : [];
                const rows = Array.isArray(d.rows) ? d.rows : [];
                const hi = parseInt(d.highlight_col ?? -1, 10);
                return `
                    ${d.heading ? `<h5 class="fw-bold mb-2">${escapeHtml(d.heading)}</h5>` : ''}
                    <table class="table table-sm table-bordered mb-0 small">
                        <thead><tr>${cols.map((c, ci) => `<th class="${ci === hi ? 'bg-success text-white' : ''}">${escapeHtml(c)}</th>`).join('')}</tr></thead>
                        <tbody>${rows.map(r => `<tr>${r.map((cell, ci) => `<td class="${ci === hi ? 'bg-success bg-opacity-10 fw-semibold' : ''}">${escapeHtml(cell)}</td>`).join('')}</tr>`).join('')}</tbody>
                    </table>`;
            }
            case 'faq': {
                const items = Array.isArray(d.items) ? d.items : [];
                return `
                    ${d.heading ? `<h5 class="fw-bold mb-2">${escapeHtml(d.heading)}</h5>` : ''}
                    ${items.map(it => `<div class="border rounded p-2 mb-1 bg-light"><div class="fw-semibold small">${escapeHtml(it.question || '')}</div><div class="text-muted" style="font-size:12px;">${escapeHtml(it.answer || '')}</div></div>`).join('')}`;
            }
            case 'testimonials': {
                const items = Array.isArray(d.items) ? d.items : [];
                return `
                    ${d.heading ? `<h5 class="fw-bold mb-2">${escapeHtml(d.heading)}</h5>` : ''}
                    <div class="row g-2">${items.map(it => `
                        <div class="col-md-4"><div class="border rounded-3 p-2 bg-white shadow-sm h-100">
                            <div class="fst-italic small mb-1">"${escapeHtml(it.quote || '')}"</div>
                            <div class="fw-semibold" style="font-size:11px;">— ${escapeHtml(it.name || '')}</div>
                        </div></div>`).join('')}</div>`;
            }
            case 'spacer':
                return `<div style="height:${escapeHtml(d.height || '32px')};" class="d-flex align-items-center">${d.show_divider ? `<hr style="width:${escapeHtml(d.divider_width || '100%')};border-top:${escapeHtml(d.divider_thickness || '1px')} solid ${escapeHtml(d.divider_color || '#e5e2dc')};opacity:1;margin:0 auto;">` : ''}</div>`;
            case 'custom_html':
                return d.html || '<div class="text-muted small">Empty HTML Block</div>';
            default:
                return `<div class="text-muted small">${escapeHtml(sec.type)}</div>`;
        }
    }

    function renderCanvas() {
        if (!sections.length) {
            canvasEl.innerHTML = '<div class="text-center text-muted py-5"><i class="bi bi-layers fs-1 d-block mb-2"></i>Click any block on the left to start building A+ Content.</div>';
            return;
        }
        canvasEl.innerHTML = sections.map((sec, idx) => {
            const label = (blockTypes[sec.type] && blockTypes[sec.type].label) || sec.type;
            return `
                <div class="vr-section-card ${idx === selectedIndex ? 'selected' : ''} ${sec.hidden ? 'is-hidden' : ''}" data-idx="${idx}">
                    <div class="vr-section-toolbar">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-light text-dark border">${escapeHtml(label)}</span>
                            ${sec.locked ? '<i class="bi bi-lock-fill text-warning" title="Locked"></i>' : ''}
                            ${sec.hidden ? '<i class="bi bi-eye-slash text-muted" title="Hidden"></i>' : ''}
                        </div>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-outline-secondary vr-btn-xs vr-act-up" data-idx="${idx}" title="Move Up"><i class="bi bi-arrow-up"></i></button>
                            <button type="button" class="btn btn-outline-secondary vr-btn-xs vr-act-down" data-idx="${idx}" title="Move Down"><i class="bi bi-arrow-down"></i></button>
                            <button type="button" class="btn btn-outline-secondary vr-btn-xs vr-act-dup" data-idx="${idx}" title="Duplicate"><i class="bi bi-files"></i></button>
                            <button type="button" class="btn btn-outline-secondary vr-btn-xs vr-act-hide" data-idx="${idx}" title="Hide/Show"><i class="bi bi-eye"></i></button>
                            <button type="button" class="btn btn-outline-secondary vr-btn-xs vr-act-lock" data-idx="${idx}" title="Lock/Unlock"><i class="bi bi-lock"></i></button>
                            <button type="button" class="btn btn-outline-danger vr-btn-xs vr-act-del" data-idx="${idx}" title="Delete"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>
                    <div style="background:${escapeHtml(sec.bg_color || '#ffffff')};padding-top:${escapeHtml(sec.padding_top || '12px')};padding-bottom:${escapeHtml(sec.padding_bottom || '12px')};">
                        ${renderBlockPreview(sec)}
                    </div>
                </div>`;
        }).join('');
    }

    function inputField(label, key, val, type = 'text') {
        return `<div class="mb-2"><label class="form-label small fw-semibold mb-1">${label}</label><input type="${type}" class="form-control form-control-sm vr-data-input" data-key="${key}" value="${escapeHtml(val ?? '')}"></div>`;
    }

    function colorField(label, key, val, isSec = false) {
        const cls = isSec ? 'vr-sec-input' : 'vr-data-input';
        const attr = isSec ? `data-sec-key="${key}"` : `data-key="${key}"`;
        return `<div class="mb-2"><label class="form-label small fw-semibold mb-1">${label}</label><div class="input-group input-group-sm"><input type="color" class="form-control form-control-color ${cls}" ${attr} value="${escapeHtml(val || '#ffffff')}" style="max-width:42px;"><input type="text" class="form-control ${cls}" ${attr} value="${escapeHtml(val || '')}"></div></div>`;
    }

    function selectField(label, key, val, options, isSec = false) {
        const cls = isSec ? 'vr-sec-input' : 'vr-data-input';
        const attr = isSec ? `data-sec-key="${key}"` : `data-key="${key}"`;
        return `<div class="mb-2"><label class="form-label small fw-semibold mb-1">${label}</label><select class="form-select form-select-sm ${cls}" ${attr}>${options.map(([v, t]) => `<option value="${v}" ${String(val) === String(v) ? 'selected' : ''}>${t}</option>`).join('')}</select></div>`;
    }

    function mediaField(label, key, val, accept = 'image/*') {
        return `<div class="mb-2"><label class="form-label small fw-semibold mb-1">${label}</label><div class="input-group input-group-sm"><input type="text" class="form-control vr-data-input" data-key="${key}" value="${escapeHtml(val ?? '')}"><label class="btn btn-outline-success mb-0">Upload <input type="file" class="d-none vr-upload-input" data-key="${key}" accept="${accept}"></label></div></div>`;
    }

    function renderRepeater(arrayKey, items, fields) {
        return `
            <div class="mt-3 pt-2 border-top">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-semibold text-uppercase text-muted">${arrayKey}</span>
                    <button type="button" class="btn btn-sm btn-outline-success vr-rep-add" data-array="${arrayKey}">+ Add</button>
                </div>
                ${items.map((item, i) => `
                    <div class="vr-repeater-item">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-secondary">#${i + 1}</span>
                            <button type="button" class="btn btn-outline-danger vr-btn-xs vr-rep-del" data-array="${arrayKey}" data-index="${i}">&times;</button>
                        </div>
                        ${fields.map(f => {
                            if (f.type === 'image') {
                                return `<div class="mb-1"><label class="form-label small mb-0">${f.label}</label><div class="input-group input-group-sm"><input type="text" class="form-control vr-rep-input" data-array="${arrayKey}" data-index="${i}" data-field="${f.key}" value="${escapeHtml(item[f.key] ?? '')}"><label class="btn btn-outline-success mb-0">Upload <input type="file" class="d-none vr-rep-upload" data-array="${arrayKey}" data-index="${i}" data-field="${f.key}" accept="image/*"></label></div></div>`;
                            }
                            if (f.type === 'textarea') {
                                return `<div class="mb-1"><label class="form-label small mb-0">${f.label}</label><textarea class="form-control form-control-sm vr-rep-input" rows="2" data-array="${arrayKey}" data-index="${i}" data-field="${f.key}">${escapeHtml(item[f.key] ?? '')}</textarea></div>`;
                            }
                            return `<div class="mb-1"><label class="form-label small mb-0">${f.label}</label><input type="text" class="form-control form-control-sm vr-rep-input" data-array="${arrayKey}" data-index="${i}" data-field="${f.key}" value="${escapeHtml(item[f.key] ?? '')}"></div>`;
                        }).join('')}
                    </div>
                `).join('')}
            </div>`;
    }

    function renderSettings() {
        if (selectedIndex < 0 || !sections[selectedIndex]) {
            settingsEl.innerHTML = '<p class="text-muted small">Select a section on the canvas to edit its content and styling.</p>';
            return;
        }
        const sec = sections[selectedIndex];
        if (sec.locked) {
            settingsEl.innerHTML = '<div class="alert alert-warning small py-2">This section is locked. Unlock it from the section toolbar to edit.</div>';
            return;
        }

        const d = sec.data || {};
        let html = `
            <div class="mb-3 pb-2 border-bottom">
                <div class="row g-2">
                    <div class="col-6">${inputField('Padding Top', 'padding_top', sec.padding_top || '24px').replace('vr-data-input" data-key=', 'vr-sec-input" data-sec-key=')}</div>
                    <div class="col-6">${inputField('Padding Bottom', 'padding_bottom', sec.padding_bottom || '24px').replace('vr-data-input" data-key=', 'vr-sec-input" data-sec-key=')}</div>
                </div>
                ${colorField('Section Background', 'bg_color', sec.bg_color || '#ffffff', true)}
                ${selectField('Device Visibility', 'visibility', sec.visibility || 'all', [['all','All Devices'],['desktop','Desktop Only'],['mobile','Mobile Only']], true)}
            </div>`;

        switch (sec.type) {
            case 'banner':
                html += mediaField('Desktop Banner Image', 'desktop_image', d.desktop_image)
                    + mediaField('Mobile Banner Image', 'mobile_image', d.mobile_image)
                    + inputField('Heading', 'heading', d.heading)
                    + inputField('Subtitle', 'subtitle', d.subtitle)
                    + inputField('Button Text', 'cta_text', d.cta_text)
                    + inputField('Button URL', 'cta_url', d.cta_url)
                    + inputField('Height (e.g. 380px)', 'height', d.height)
                    + selectField('Text Alignment', 'align', d.align || 'center', [['left','Left'],['center','Center'],['right','Right']])
                    + colorField('Text Color', 'text_color', d.text_color || '#ffffff')
                    + colorField('Overlay Color', 'overlay_color', d.overlay_color || '#000000')
                    + inputField('Overlay Opacity (0 - 1)', 'overlay_opacity', d.overlay_opacity || '0.35');
                break;
            case 'rich_text':
                html += inputField('Heading', 'heading', d.heading)
                    + selectField('Heading Tag', 'heading_tag', d.heading_tag || 'h2', [['h1','H1'],['h2','H2'],['h3','H3'],['h4','H4'],['h5','H5'],['h6','H6']])
                    + `<div class="mb-2"><label class="form-label small fw-semibold mb-1">Body Content (HTML allowed)</label><textarea class="form-control form-control-sm vr-data-input" rows="5" data-key="body">${escapeHtml(d.body ?? '')}</textarea></div>`
                    + selectField('Alignment', 'align', d.align || 'left', [['left','Left'],['center','Center'],['right','Right']])
                    + colorField('Text Color', 'text_color', d.text_color || '#1f2937');
                break;
            case 'image_text':
                html += selectField('Layout', 'layout', d.layout || 'image_left', [['image_left','Image Left, Text Right'],['image_right','Image Right, Text Left']])
                    + mediaField('Image', 'image', d.image)
                    + inputField('Heading', 'heading', d.heading)
                    + `<div class="mb-2"><label class="form-label small fw-semibold mb-1">Body</label><textarea class="form-control form-control-sm vr-data-input" rows="4" data-key="body">${escapeHtml(d.body ?? '')}</textarea></div>`
                    + inputField('CTA Text', 'cta_text', d.cta_text)
                    + inputField('CTA URL', 'cta_url', d.cta_url);
                break;
            case 'feature_cards':
                html += selectField('Cards per Row', 'columns', d.columns || '3', [['1','1 per Row'],['2','2 per Row'],['3','3 per Row'],['4','4 per Row'],['6','6 per Row']])
                    + selectField('Alignment', 'align', d.align || 'left', [['left','Left'],['center','Center'],['right','Right']])
                    + renderRepeater('cards', d.cards || [], [
                        { key: 'title', label: 'Card Title', type: 'text' },
                        { key: 'description', label: 'Description', type: 'textarea' },
                        { key: 'image', label: 'Image / Icon', type: 'image' },
                    ]);
                break;
            case 'image_slider':
                html += `<div class="form-check form-switch mb-2"><input class="form-check-input vr-data-input" type="checkbox" data-key="autoplay" ${d.autoplay ? 'checked' : ''}><label class="form-check-label small">Autoplay</label></div>`
                    + inputField('Autoplay Speed (ms)', 'speed', d.speed || 4000, 'number')
                    + renderRepeater('slides', d.slides || [], [
                        { key: 'image', label: 'Slide Image', type: 'image' },
                        { key: 'caption', label: 'Caption', type: 'text' },
                    ]);
                break;
            case 'video':
                html += inputField('Heading', 'heading', d.heading)
                    + inputField('Description', 'description', d.description)
                    + mediaField('Video File / URL', 'video_url', d.video_url, 'video/mp4,video/webm')
                    + mediaField('Poster Image', 'poster_image', d.poster_image);
                break;
            case 'ingredients':
                html += inputField('Section Heading', 'heading', d.heading)
                    + selectField('Cards per Row', 'columns', d.columns || '3', [['1','1 per Row'],['2','2 per Row'],['3','3 per Row'],['4','4 per Row'],['6','6 per Row']])
                    + selectField('Alignment', 'align', d.align || 'left', [['left','Left'],['center','Center'],['right','Right']])
                    + renderRepeater('items', d.items || [], [
                        { key: 'name', label: 'Ingredient Name', type: 'text' },
                        { key: 'image', label: 'Image', type: 'image' },
                        { key: 'benefits', label: 'Benefits / Usage', type: 'textarea' },
                    ]);
                break;
            case 'how_to_use':
                html += inputField('Section Heading', 'heading', d.heading)
                    + selectField('Layout', 'layout', d.layout || 'horizontal', [['horizontal','Horizontal'],['vertical','Vertical']])
                    + selectField('Cards per Row', 'columns', d.columns || '3', [['1','1 per Row'],['2','2 per Row'],['3','3 per Row'],['4','4 per Row'],['6','6 per Row']])
                    + selectField('Alignment', 'align', d.align || 'left', [['left','Left'],['center','Center'],['right','Right']])
                    + renderRepeater('steps', d.steps || [], [
                        { key: 'title', label: 'Step Title', type: 'text' },
                        { key: 'description', label: 'Description', type: 'textarea' },
                        { key: 'image', label: 'Step Image', type: 'image' },
                    ]);
                break;
            case 'comparison_table':
                html += inputField('Heading', 'heading', d.heading)
                    + inputField('Highlight Column Index (0, 1, 2...)', 'highlight_col', d.highlight_col ?? 1, 'number')
                    + `<div class="small text-muted mt-2">Columns: ${(d.columns || []).join(', ')}</div>`;
                break;
            case 'faq':
                html += inputField('Section Heading', 'heading', d.heading)
                    + `<div class="form-check form-switch mb-2"><input class="form-check-input vr-data-input" type="checkbox" data-key="default_open" ${d.default_open ? 'checked' : ''}><label class="form-check-label small">Open First Item by Default</label></div>`
                    + renderRepeater('items', d.items || [], [
                        { key: 'question', label: 'Question', type: 'text' },
                        { key: 'answer', label: 'Answer', type: 'textarea' },
                    ]);
                break;
            case 'testimonials':
                html += inputField('Section Heading', 'heading', d.heading)
                    + selectField('Cards per Row', 'columns', d.columns || '3', [['1','1 per Row'],['2','2 per Row'],['3','3 per Row'],['4','4 per Row'],['6','6 per Row']])
                    + selectField('Alignment', 'align', d.align || 'left', [['left','Left'],['center','Center'],['right','Right']])
                    + renderRepeater('items', d.items || [], [
                        { key: 'name', label: 'Customer Name', type: 'text' },
                        { key: 'quote', label: 'Quote', type: 'textarea' },
                        { key: 'image', label: 'Customer Photo', type: 'image' },
                    ]);
                break;
            case 'spacer':
                html += inputField('Height (e.g. 32px)', 'height', d.height || '32px')
                    + `<div class="form-check form-switch mb-2"><input class="form-check-input vr-data-input" type="checkbox" data-key="show_divider" ${d.show_divider ? 'checked' : ''}><label class="form-check-label small">Show Divider Line</label></div>`
                    + colorField('Divider Color', 'divider_color', d.divider_color || '#e5e2dc')
                    + inputField('Divider Thickness', 'divider_thickness', d.divider_thickness || '1px')
                    + inputField('Divider Width', 'divider_width', d.divider_width || '100%');
                break;
            case 'custom_html':
                html += `<div class="mb-2"><label class="form-label small fw-semibold mb-1">Custom HTML</label><textarea class="form-control form-control-sm font-monospace vr-data-input" rows="8" data-key="html">${escapeHtml(d.html ?? '')}</textarea></div>`;
                break;
        }

        settingsEl.innerHTML = html;
    }

    function render() {
        renderCanvas();
        renderSettings();
    }

    document.getElementById('vrBlockLibrary').addEventListener('click', e => {
        const item = e.target.closest('.vr-block-item');
        if (item) addBlock(item.dataset.blockType);
    });

    document.getElementById('vrBlockSearch').addEventListener('input', e => {
        const q = e.target.value.toLowerCase();
        document.querySelectorAll('#vrBlockLibrary .vr-block-item').forEach(el => {
            el.style.display = el.dataset.label.includes(q) ? 'flex' : 'none';
        });
    });

    canvasEl.addEventListener('click', e => {
        const btn = e.target.closest('button');
        const card = e.target.closest('.vr-section-card');
        if (!card) return;
        const idx = parseInt(card.dataset.idx, 10);

        if (btn) {
            e.preventDefault();
            e.stopPropagation();
            if (btn.classList.contains('vr-act-up') && idx > 0) {
                [sections[idx - 1], sections[idx]] = [sections[idx], sections[idx - 1]];
                selectedIndex = idx - 1;
                pushHistory();
            } else if (btn.classList.contains('vr-act-down') && idx < sections.length - 1) {
                [sections[idx + 1], sections[idx]] = [sections[idx], sections[idx + 1]];
                selectedIndex = idx + 1;
                pushHistory();
            } else if (btn.classList.contains('vr-act-dup')) {
                const clone = JSON.parse(JSON.stringify(sections[idx]));
                clone.id = 'sec_' + Date.now();
                sections.splice(idx + 1, 0, clone);
                selectedIndex = idx + 1;
                pushHistory();
            } else if (btn.classList.contains('vr-act-hide')) {
                sections[idx].hidden = !sections[idx].hidden;
                pushHistory();
            } else if (btn.classList.contains('vr-act-lock')) {
                sections[idx].locked = !sections[idx].locked;
                pushHistory();
            } else if (btn.classList.contains('vr-act-del')) {
                sections.splice(idx, 1);
                selectedIndex = Math.min(idx, sections.length - 1);
                pushHistory();
            }
            render();
            return;
        }

        selectedIndex = idx;
        render();
    });

    settingsEl.addEventListener('input', e => {
        if (selectedIndex < 0 || !sections[selectedIndex]) return;
        const sec = sections[selectedIndex];
        if (e.target.classList.contains('vr-data-input')) {
            const key = e.target.dataset.key;
            sec.data[key] = e.target.type === 'checkbox' ? e.target.checked : e.target.value;
            renderCanvas();
        } else if (e.target.classList.contains('vr-sec-input')) {
            sec[e.target.dataset.secKey] = e.target.value;
            renderCanvas();
        } else if (e.target.classList.contains('vr-rep-input')) {
            const arr = e.target.dataset.array;
            const i = parseInt(e.target.dataset.index, 10);
            const f = e.target.dataset.field;
            if (sec.data[arr] && sec.data[arr][i]) {
                sec.data[arr][i][f] = e.target.value;
                renderCanvas();
            }
        }
    });

    settingsEl.addEventListener('click', e => {
        if (selectedIndex < 0 || !sections[selectedIndex]) return;
        const sec = sections[selectedIndex];
        const addBtn = e.target.closest('.vr-rep-add');
        if (addBtn) {
            const arr = addBtn.dataset.array;
            if (!Array.isArray(sec.data[arr])) sec.data[arr] = [];
            sec.data[arr].push({});
            pushHistory();
            render();
            return;
        }
        const delBtn = e.target.closest('.vr-rep-del');
        if (delBtn) {
            const arr = delBtn.dataset.array;
            const i = parseInt(delBtn.dataset.index, 10);
            sec.data[arr].splice(i, 1);
            pushHistory();
            render();
        }
    });

    settingsEl.addEventListener('change', async e => {
        const isSingle = e.target.classList.contains('vr-upload-input');
        const isRep = e.target.classList.contains('vr-rep-upload');
        if (!isSingle && !isRep) return;
        const file = e.target.files[0];
        if (!file) return;
        const fd = new FormData();
        fd.append('file', file);
        const res = await fetch(routes.upload, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: fd
        });
        const data = await res.json();
        if (data.path || data.url) {
            const val = data.path || data.url;
            if (data.path && data.url) urlMap[data.path] = data.url;
            if (isSingle) {
                sections[selectedIndex].data[e.target.dataset.key] = val;
            } else {
                const arr = e.target.dataset.array;
                const i = parseInt(e.target.dataset.index, 10);
                const f = e.target.dataset.field;
                sections[selectedIndex].data[arr][i][f] = val;
            }
            pushHistory();
            render();
        } else {
            alert(data.message || 'Upload failed');
        }
    });

    document.querySelectorAll('[data-viewport]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-viewport]').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            canvasEl.className = 'vr-canvas mode-' + btn.dataset.viewport;
        });
    });

    document.getElementById('vrUndoBtn').addEventListener('click', () => {
        if (historyPointer > 0) {
            historyPointer--;
            sections = JSON.parse(historyStack[historyPointer]);
            render();
        }
    });
    document.getElementById('vrRedoBtn').addEventListener('click', () => {
        if (historyPointer < historyStack.length - 1) {
            historyPointer++;
            sections = JSON.parse(historyStack[historyPointer]);
            render();
        }
    });

    function showToast(msg, isError = false) {
        const el = document.getElementById('vrToastMsg');
        if (!el) return;
        el.textContent = msg;
        el.className = 'small fw-semibold ' + (isError ? 'text-danger' : 'text-success');
        el.style.display = 'inline';
        clearTimeout(el._timer);
        el._timer = setTimeout(() => { el.style.display = 'none'; }, 3500);
    }

    async function saveContent(url, isPublish = false) {
        showToast(isPublish ? 'Publishing...' : 'Saving...');
        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: JSON.stringify({
                    sections: sections,
                    layout_mode: document.getElementById('vrLayoutMode').value
                })
            });
            const data = await res.json();
            if (res.ok) {
                if (isPublish) {
                    const badge = document.getElementById('vrStatusBadge');
                    badge.className = 'badge bg-success';
                    badge.textContent = 'Published';
                }
                showToast(data.message || (isPublish ? 'Published!' : 'Draft saved!'));
            } else {
                showToast(data.message || 'Save failed', true);
            }
        } catch (err) {
            showToast('Network error: ' + err.message, true);
        }
    }

    document.getElementById('vrSaveDraftBtn').addEventListener('click', () => saveContent(routes.draft, false));
    document.getElementById('vrPublishBtn').addEventListener('click', () => saveContent(routes.publish, true));

    document.getElementById('vrSaveTemplateBtn').addEventListener('click', async () => {
        const name = prompt('Template name:');
        if (!name) return;
        const res = await fetch(routes.storeTemplate, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: JSON.stringify({ name, type: 'page', content_json: sections })
        });
        if (res.ok) location.reload();
    });

    document.querySelectorAll('.vr-apply-template').forEach(btn => {
        btn.addEventListener('click', () => {
            if (confirm('Replace current canvas sections with this template?')) {
                sections = JSON.parse(btn.dataset.template || '[]');
                selectedIndex = sections.length ? 0 : -1;
                pushHistory();
                render();
            }
        });
    });

    document.querySelectorAll('.vr-delete-template').forEach(btn => {
        btn.addEventListener('click', async () => {
            if (!confirm('Delete this template?')) return;
            await fetch(routes.deleteTemplateBase + '/' + btn.dataset.id, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            });
            location.reload();
        });
    });

    document.querySelectorAll('.vr-restore-version').forEach(btn => {
        btn.addEventListener('click', async () => {
            if (!confirm('Restore this version as draft?')) return;
            const res = await fetch(routes.restoreBase + '/' + btn.dataset.versionId + '/restore', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            });
            if (res.ok) location.reload();
        });
    });

    render();
})();
</script>
@endsection
