@php
    $aPlus = old('a_plus_content', $product->a_plus_content ?? []);
    $modules = $aPlus['modules'] ?? [];
    $hasAPlus = old('has_a_plus', $product->has_a_plus ?? false);

    $apHero = collect($modules)->firstWhere('type', 'hero_banner') ?? [];
    $apFeatures = collect($modules)->firstWhere('type', 'features_grid') ?? [];
    $apStory = collect($modules)->firstWhere('type', 'split_story') ?? [];
    $apHerbs = collect($modules)->firstWhere('type', 'ingredients_spotlight') ?? [];
    $apRitual = collect($modules)->firstWhere('type', 'how_to_use_ritual') ?? [];
    $apStats = collect($modules)->firstWhere('type', 'clinical_stats') ?? [];

    $weightVal = (int) ($product->weight ?? 0);
    $unit = $product->unit ?? 'g';
    if ($unit === 'gm') {
        $unit = 'g';
    }
    $weightStr = $weightVal > 0 ? "{$weightVal}{$unit}" : '100g';
@endphp

<div class="card mb-3 border-success border-opacity-25" id="vrAdminAPlusCard">
    <div class="card-header fw-semibold d-flex justify-content-between align-items-center bg-light">
        <span class="d-flex align-items-center gap-2">
            <i class="bi bi-stars text-success fs-5"></i>
            <span>Amazon A+ Content Builder (Enhanced Brand Content)</span>
        </span>
        <div class="d-flex align-items-center gap-2">
            <div class="form-check form-switch mb-0">
                <input type="checkbox" name="has_a_plus" value="1" class="form-check-input" id="hasAPlusSwitch" {{ $hasAPlus ? 'checked' : '' }}>
                <label class="form-check-label small fw-semibold" for="hasAPlusSwitch">Enable Custom A+</label>
            </div>
        </div>
    </div>

    <div class="card-body">
        <p class="text-muted small mb-3">
            Transform this product page into a luxury visual storefront using modular Amazon A+ storytelling blocks. 
            When <strong>Enabled</strong>, the custom modules configured below will display. When disabled, the storefront automatically renders the elegant smart fallback.
        </p>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-primary" onclick="vrAddAPlusBlock('custom_banner')">
                    <i class="bi bi-image me-1"></i> + Add Banner
                </button>
                <button type="button" class="btn btn-sm btn-primary" onclick="vrAddAPlusBlock('custom_cards')">
                    <i class="bi bi-grid-3x3-gap me-1"></i> + Add Cards Grid
                </button>
                <button type="button" class="btn btn-sm btn-primary" onclick="vrAddAPlusBlock('custom_slider')">
                    <i class="bi bi-images me-1"></i> + Add Slider
                </button>
                <button type="button" class="btn btn-sm btn-primary" onclick="vrAddAPlusBlock('custom_paragraph')">
                    <i class="bi bi-text-paragraph me-1"></i> + Add Paragraph / Text
                </button>
            </div>
            <button type="button" class="btn btn-sm btn-outline-success" id="btnAutoDraftAPlus">
                <i class="bi bi-magic me-1"></i> Auto-Draft Template from Product Details
            </button>
        </div>

        @php
            $customBlocks = collect($modules)->filter(fn ($m) => in_array($m['type'] ?? '', ['custom_banner', 'custom_cards', 'custom_slider', 'custom_paragraph'], true))->values()->all();
        @endphp
        <div id="vrAPlusDynamicBlocks" class="d-flex flex-column gap-3 mb-4"></div>

        <script>
        (function () {
            var container = document.getElementById('vrAPlusDynamicBlocks');
            if (!container) return;
            var blockCounter = 0;

            function esc(str) {
                return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            }

            function renderBlockWrapper(idx, title, bodyHtml) {
                var card = document.createElement('div');
                card.className = 'card border shadow-xs vr-aplus-dyn-block';
                card.innerHTML = `
                    <div class="card-header bg-light py-2 px-3 d-flex align-items-center justify-content-between">
                        <span class="fw-semibold small text-dark">${title}</span>
                        <div class="d-flex align-items-center gap-1">
                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" onclick="vrMoveAPlusBlock(this, -1)" title="Move Up">&uarr;</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" onclick="vrMoveAPlusBlock(this, 1)" title="Move Down">&darr;</button>
                            <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2" onclick="this.closest('.vr-aplus-dyn-block').remove()" title="Remove">&times;</button>
                        </div>
                    </div>
                    <div class="card-body p-3">${bodyHtml}</div>
                `;
                return card;
            }

            window.vrMoveAPlusBlock = function (btn, dir) {
                var block = btn.closest('.vr-aplus-dyn-block');
                if (!block) return;
                if (dir < 0 && block.previousElementSibling) {
                    container.insertBefore(block, block.previousElementSibling);
                } else if (dir > 0 && block.nextElementSibling) {
                    container.insertBefore(block.nextElementSibling, block);
                }
            };

            window.vrAddCardItem = function (btn, bIdx) {
                var list = btn.closest('.vr-cards-wrap').querySelector('.vr-cards-list');
                var cIdx = list.children.length;
                var row = document.createElement('div');
                row.className = 'border rounded p-2 bg-light position-relative';
                row.innerHTML = `
                    <button type="button" class="btn btn-xs btn-outline-danger position-absolute top-0 end-0 m-1 py-0 px-1" onclick="this.parentElement.remove()">&times;</button>
                    <div class="row g-2">
                        <div class="col-md-4"><input type="file" name="a_plus_block_files[${bIdx}][cards][${cIdx}][image]" class="form-control form-control-sm" accept="image/*"><input type="text" name="a_plus_blocks[${bIdx}][cards][${cIdx}][image]" class="form-control form-control-sm mt-1" placeholder="Or image URL/S3 key"></div>
                        <div class="col-md-4"><input type="text" name="a_plus_blocks[${bIdx}][cards][${cIdx}][title]" class="form-control form-control-sm" placeholder="Card Title"></div>
                        <div class="col-md-4"><textarea name="a_plus_blocks[${bIdx}][cards][${cIdx}][text]" rows="2" class="form-control form-control-sm" placeholder="Card description..."></textarea></div>
                    </div>
                `;
                list.appendChild(row);
            };

            window.vrAddSlideItem = function (btn, bIdx) {
                var list = btn.closest('.vr-slides-wrap').querySelector('.vr-slides-list');
                var sIdx = list.children.length;
                var row = document.createElement('div');
                row.className = 'border rounded p-2 bg-light position-relative';
                row.innerHTML = `
                    <button type="button" class="btn btn-xs btn-outline-danger position-absolute top-0 end-0 m-1 py-0 px-1" onclick="this.parentElement.remove()">&times;</button>
                    <div class="row g-2">
                        <div class="col-md-4"><input type="file" name="a_plus_block_files[${bIdx}][slides][${sIdx}][image]" class="form-control form-control-sm" accept="image/*"><input type="text" name="a_plus_blocks[${bIdx}][slides][${sIdx}][image]" class="form-control form-control-sm mt-1" placeholder="Or slide image URL/S3 key"></div>
                        <div class="col-md-4"><input type="text" name="a_plus_blocks[${bIdx}][slides][${sIdx}][title]" class="form-control form-control-sm" placeholder="Slide Title (optional)"></div>
                        <div class="col-md-4"><input type="text" name="a_plus_blocks[${bIdx}][slides][${sIdx}][caption]" class="form-control form-control-sm" placeholder="Slide Caption (optional)"></div>
                    </div>
                `;
                list.appendChild(row);
            };

            window.vrAddAPlusBlock = function (type, data) {
                data = data || {};
                var idx = blockCounter++;
                var html = `<input type="hidden" name="a_plus_blocks[${idx}][type]" value="${type}">`;
                var title = 'Block';

                if (type === 'custom_banner') {
                    title = 'Banner Block';
                    html += `
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Upload Banner Image (S3)</label>
                                <input type="file" name="a_plus_block_files[${idx}][image]" class="form-control form-control-sm" accept="image/*">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Or Image URL / S3 Path</label>
                                <input type="text" name="a_plus_blocks[${idx}][image]" class="form-control form-control-sm" value="${esc(data.image)}" placeholder="a-plus/... or https://...">
                            </div>
                            <div class="col-md-6"><input type="text" name="a_plus_blocks[${idx}][title]" class="form-control form-control-sm" value="${esc(data.title)}" placeholder="Banner Heading (optional)"></div>
                            <div class="col-md-6"><input type="text" name="a_plus_blocks[${idx}][subtitle]" class="form-control form-control-sm" value="${esc(data.subtitle)}" placeholder="Banner Subtitle (optional)"></div>
                            <div class="col-md-6"><input type="text" name="a_plus_blocks[${idx}][link_text]" class="form-control form-control-sm" value="${esc(data.link_text)}" placeholder="Button Text (optional)"></div>
                            <div class="col-md-6"><input type="text" name="a_plus_blocks[${idx}][link_url]" class="form-control form-control-sm" value="${esc(data.link_url)}" placeholder="Button URL (optional)"></div>
                        </div>
                    `;
                } else if (type === 'custom_paragraph') {
                    title = 'Paragraph / Text Block';
                    html += `
                        <div class="row g-2">
                            <div class="col-md-8"><input type="text" name="a_plus_blocks[${idx}][heading]" class="form-control form-control-sm" value="${esc(data.heading)}" placeholder="Section Heading (optional)"></div>
                            <div class="col-md-4">
                                <select name="a_plus_blocks[${idx}][align]" class="form-select form-select-sm">
                                    <option value="left" ${data.align === 'center' ? '' : 'selected'}>Align Left</option>
                                    <option value="center" ${data.align === 'center' ? 'selected' : ''}>Align Center</option>
                                </select>
                            </div>
                            <div class="col-12"><textarea name="a_plus_blocks[${idx}][body]" rows="4" class="form-control form-control-sm" placeholder="Write paragraph or HTML content...">${esc(data.body)}</textarea></div>
                        </div>
                    `;
                } else if (type === 'custom_cards') {
                    title = 'Cards Grid Block';
                    var cards = Array.isArray(data.cards) && data.cards.length ? data.cards : [{}, {}, {}];
                    var cardsHtml = cards.map(function (c, cIdx) {
                        return `
                            <div class="border rounded p-2 bg-light position-relative">
                                <button type="button" class="btn btn-xs btn-outline-danger position-absolute top-0 end-0 m-1 py-0 px-1" onclick="this.parentElement.remove()">&times;</button>
                                <div class="row g-2">
                                    <div class="col-md-4"><input type="file" name="a_plus_block_files[${idx}][cards][${cIdx}][image]" class="form-control form-control-sm" accept="image/*"><input type="text" name="a_plus_blocks[${idx}][cards][${cIdx}][image]" class="form-control form-control-sm mt-1" value="${esc(c.image)}" placeholder="Or image URL/S3 key"></div>
                                    <div class="col-md-4"><input type="text" name="a_plus_blocks[${idx}][cards][${cIdx}][title]" class="form-control form-control-sm" value="${esc(c.title)}" placeholder="Card Title"></div>
                                    <div class="col-md-4"><textarea name="a_plus_blocks[${idx}][cards][${cIdx}][text]" rows="2" class="form-control form-control-sm" placeholder="Card description...">${esc(c.text)}</textarea></div>
                                </div>
                            </div>
                        `;
                    }).join('');
                    html += `
                        <div class="vr-cards-wrap">
                            <div class="row g-2 mb-2">
                                <div class="col-md-8"><input type="text" name="a_plus_blocks[${idx}][heading]" class="form-control form-control-sm" value="${esc(data.heading)}" placeholder="Cards Section Heading (optional)"></div>
                                <div class="col-md-4">
                                    <select name="a_plus_blocks[${idx}][columns]" class="form-select form-select-sm">
                                        <option value="2" ${Number(data.columns) === 2 ? 'selected' : ''}>2 Columns</option>
                                        <option value="3" ${!data.columns || Number(data.columns) === 3 ? 'selected' : ''}>3 Columns</option>
                                        <option value="4" ${Number(data.columns) === 4 ? 'selected' : ''}>4 Columns</option>
                                    </select>
                                </div>
                            </div>
                            <div class="vr-cards-list d-flex flex-column gap-2 mb-2">${cardsHtml}</div>
                            <button type="button" class="btn btn-xs btn-outline-primary" onclick="vrAddCardItem(this, ${idx})">+ Add Card</button>
                        </div>
                    `;
                } else if (type === 'custom_slider') {
                    title = 'Image Slider Block';
                    var slides = Array.isArray(data.slides) && data.slides.length ? data.slides : [{}, {}];
                    var slidesHtml = slides.map(function (s, sIdx) {
                        return `
                            <div class="border rounded p-2 bg-light position-relative">
                                <button type="button" class="btn btn-xs btn-outline-danger position-absolute top-0 end-0 m-1 py-0 px-1" onclick="this.parentElement.remove()">&times;</button>
                                <div class="row g-2">
                                    <div class="col-md-4"><input type="file" name="a_plus_block_files[${idx}][slides][${sIdx}][image]" class="form-control form-control-sm" accept="image/*"><input type="text" name="a_plus_blocks[${idx}][slides][${sIdx}][image]" class="form-control form-control-sm mt-1" value="${esc(s.image)}" placeholder="Or slide image URL/S3 key"></div>
                                    <div class="col-md-4"><input type="text" name="a_plus_blocks[${idx}][slides][${sIdx}][title]" class="form-control form-control-sm" value="${esc(s.title)}" placeholder="Slide Title (optional)"></div>
                                    <div class="col-md-4"><input type="text" name="a_plus_blocks[${idx}][slides][${sIdx}][caption]" class="form-control form-control-sm" value="${esc(s.caption)}" placeholder="Slide Caption (optional)"></div>
                                </div>
                            </div>
                        `;
                    }).join('');
                    html += `
                        <div class="vr-slides-wrap">
                            <input type="text" name="a_plus_blocks[${idx}][heading]" class="form-control form-control-sm mb-2" value="${esc(data.heading)}" placeholder="Slider Heading (optional)">
                            <div class="vr-slides-list d-flex flex-column gap-2 mb-2">${slidesHtml}</div>
                            <button type="button" class="btn btn-xs btn-outline-primary" onclick="vrAddSlideItem(this, ${idx})">+ Add Slide</button>
                        </div>
                    `;
                }

                container.appendChild(renderBlockWrapper(idx, title, html));
            };

            var initialBlocks = @json($customBlocks);
            if (Array.isArray(initialBlocks)) {
                initialBlocks.forEach(function (b) {
                    if (b && b.type) vrAddAPlusBlock(b.type, b);
                });
            }
        })();
        </script>

        <div class="accordion" id="vrAPlusModulesAccordion">
            <!-- MODULE 1: Cinematic Brand Hero Banner -->
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed py-2" type="button" data-bs-toggle="collapse" data-bs-target="#collapseModHero">
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 me-2">Module 1</span>
                        <strong>Cinematic Brand Hero Banner</strong>
                    </button>
                </h2>
                <div id="collapseModHero" class="accordion-collapse collapse" data-bs-parent="#vrAPlusModulesAccordion">
                    <div class="accordion-body bg-light bg-opacity-25">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Eyebrow Tag</label>
                                <input type="text" name="a_plus_modules[hero_banner][eyebrow]" class="form-control form-control-sm" value="{{ $apHero['eyebrow'] ?? 'Traditional Botanical Care' }}" placeholder="e.g. Traditional Botanical Care">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Hero Headline</label>
                                <input type="text" name="a_plus_modules[hero_banner][title]" class="form-control form-control-sm" value="{{ $apHero['title'] ?? '' }}" placeholder="e.g. {{ $product->name ?? 'Pure Botanical Care' }}">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-semibold">Hero Description Narrative</label>
                                <textarea name="a_plus_modules[hero_banner][description]" class="form-control form-control-sm" rows="2" placeholder="Concise customer-focused narrative explaining product format and benefits...">{{ $apHero['description'] ?? '' }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Banner Image URL</label>
                                <input type="text" name="a_plus_modules[hero_banner][image]" class="form-control form-control-sm" value="{{ $apHero['image'] ?? '' }}" placeholder="https://... or /images/...">
                                @if (!empty($apHero['image']))
                                    <div class="mt-2 d-flex align-items-center gap-2">
                                        <img src="{{ image_url($apHero['image'], 'favicon.ico') }}" alt="Hero Preview" class="img-thumbnail" style="max-height: 70px; max-width: 140px; object-fit: cover;">
                                        <span class="text-muted small">Current Hero Image</span>
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Or Upload Banner File</label>
                                <input type="file" name="a_plus_hero_file" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                                <div class="form-text">Recommended: 1464 &times; 600 px (JPEG / PNG / WebP, 16:9 or panoramic banner)</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MODULE 2: 4-Column Ayurvedic Value Pillars -->
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed py-2" type="button" data-bs-toggle="collapse" data-bs-target="#collapseModPillars">
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 me-2">Module 2</span>
                        <strong>4-Column Ayurvedic Value Pillars</strong>
                    </button>
                </h2>
                <div id="collapseModPillars" class="accordion-collapse collapse" data-bs-parent="#vrAPlusModulesAccordion">
                    <div class="accordion-body bg-light bg-opacity-25">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Section Heading</label>
                                <input type="text" name="a_plus_modules[features_grid][title]" class="form-control form-control-sm" value="{{ $apFeatures['title'] ?? 'Botanical Standards & Product Attributes' }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Section Subtitle</label>
                                <input type="text" name="a_plus_modules[features_grid][subtitle]" class="form-control form-control-sm" value="{{ $apFeatures['subtitle'] ?? 'Factual, transparent product attributes for mindful home care routines.' }}">
                            </div>
                        </div>

                        <div class="row g-2">
                            @php
                                $defaultIcons = ['ri-leaf-line', 'ri-drop-line', 'ri-scales-3-line', 'ri-shield-check-line'];
                                $defaultTitles = ['Traditional Botanicals', 'Fresh Powder Format', 'Declared Net Weight', 'External Personal Care'];
                                $defaultDescs = [
                                    'Formulated with dried plant botanicals traditionally utilized in hair and skincare routines.',
                                    'Clean, dry powder format allowing fresh custom preparation with water or oils right before use.',
                                    'Packaged in sealed ' . $weightStr . ' packaging to preserve botanical freshness and purity.',
                                    'Formulated specifically for topical cosmetic application on hair, scalp, or skin.',
                                ];
                            @endphp
                            @for ($i = 0; $i < 4; $i++)
                                @php
                                    $item = $apFeatures['items'][$i] ?? [];
                                @endphp
                                <div class="col-md-6 col-lg-3">
                                    <div class="border rounded p-2 bg-white h-100 d-flex flex-column">
                                        <div class="fw-semibold small text-muted mb-2">Card #{{ $i + 1 }}</div>
                                        <div class="mb-2">
                                            <input type="text" name="a_plus_modules[features_grid][items][{{ $i }}][icon]" class="form-control form-control-sm mb-1" value="{{ $item['icon'] ?? ($defaultIcons[$i] ?? 'ri-leaf-line') }}" placeholder="Icon class (e.g. ri-leaf-line)">
                                            <input type="text" name="a_plus_modules[features_grid][items][{{ $i }}][title]" class="form-control form-control-sm fw-semibold" value="{{ $item['title'] ?? ($defaultTitles[$i] ?? '') }}" placeholder="Card Title">
                                        </div>
                                        <textarea name="a_plus_modules[features_grid][items][{{ $i }}][description]" class="form-control form-control-sm flex-grow-1" rows="2" placeholder="Description...">{{ $item['description'] ?? ($defaultDescs[$i] ?? '') }}</textarea>
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>
                </div>
            </div>

            <!-- MODULE 3: Alternating Split Story Block -->
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed py-2" type="button" data-bs-toggle="collapse" data-bs-target="#collapseModStory">
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 me-2">Module 3</span>
                        <strong>Split Story Block (Botanical Care &amp; Narrative)</strong>
                    </button>
                </h2>
                <div id="collapseModStory" class="accordion-collapse collapse" data-bs-parent="#vrAPlusModulesAccordion">
                    <div class="accordion-body bg-light bg-opacity-25">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Eyebrow Tag</label>
                                <input type="text" name="a_plus_modules[split_story][subtitle]" class="form-control form-control-sm" value="{{ $apStory['subtitle'] ?? 'Traditional Botanical Heritage' }}" placeholder="e.g. Traditional Botanical Heritage">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Story Title</label>
                                <input type="text" name="a_plus_modules[split_story][title]" class="form-control form-control-sm" value="{{ $apStory['title'] ?? 'Time-Honored Botanical Care' }}" placeholder="Story Title">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-semibold">Story Narrative Content</label>
                                <textarea name="a_plus_modules[split_story][content]" class="form-control form-control-sm" rows="3" placeholder="Explain the botanical origin, traditional beauty uses, or ingredient synergy...">{{ $apStory['content'] ?? '' }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Story Image URL</label>
                                <input type="text" name="a_plus_modules[split_story][image]" class="form-control form-control-sm" value="{{ $apStory['image'] ?? '' }}" placeholder="https://... or /images/...">
                                @if (!empty($apStory['image']))
                                    <div class="mt-2 d-flex align-items-center gap-2">
                                        <img src="{{ image_url($apStory['image'], 'favicon.ico') }}" alt="Story Preview" class="img-thumbnail" style="max-height: 70px; max-width: 140px; object-fit: cover;">
                                        <span class="text-muted small">Current Story Image</span>
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Or Upload Story Image</label>
                                <input type="file" name="a_plus_story_file" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                                <div class="form-text">Recommended: 800 &times; 800 px (Square or 4:3 botanical photography)</div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-semibold">Key Bullet Points (one per line)</label>
                                @php
                                    $bulletsStr = !empty($apStory['bullets']) && is_array($apStory['bullets']) ? implode("\n", $apStory['bullets']) : '';
                                @endphp
                                <textarea name="a_plus_modules[split_story][bullets_raw]" class="form-control form-control-sm" rows="3" placeholder="Dry powder format allows fresh preparation without synthetic liquid preservatives&#10;Traditional plant ingredients suitable for DIY masks, pastes, and rinses&#10;Intended strictly for topical personal care and external cosmetic use">{{ $bulletsStr }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MODULE 4: Hero Botanical Ingredients Spotlight -->
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed py-2" type="button" data-bs-toggle="collapse" data-bs-target="#collapseModHerbs">
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 me-2">Module 4</span>
                        <strong>Hero Botanical Ingredients Spotlight</strong>
                    </button>
                </h2>
                <div id="collapseModHerbs" class="accordion-collapse collapse" data-bs-parent="#vrAPlusModulesAccordion">
                    <div class="accordion-body bg-light bg-opacity-25">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Section Heading</label>
                                <input type="text" name="a_plus_modules[ingredients_spotlight][title]" class="form-control form-control-sm" value="{{ $apHerbs['title'] ?? 'Featured Botanical Ingredients' }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Section Subtitle</label>
                                <input type="text" name="a_plus_modules[ingredients_spotlight][subtitle]" class="form-control form-control-sm" value="{{ $apHerbs['subtitle'] ?? 'Selected plant actives present in this formulation.' }}">
                            </div>
                        </div>

                        <div class="row g-2">
                            @for ($k = 0; $k < 3; $k++)
                                @php
                                    $herb = $apHerbs['items'][$k] ?? [];
                                @endphp
                                <div class="col-md-4">
                                    <div class="border rounded p-2 bg-white h-100 d-flex flex-column">
                                        <div class="fw-semibold small text-muted mb-2">Herb #{{ $k + 1 }}</div>
                                        <input type="text" name="a_plus_modules[ingredients_spotlight][items][{{ $k }}][name]" class="form-control form-control-sm mb-1 fw-semibold" value="{{ $herb['name'] ?? '' }}" placeholder="Herb Name (e.g. Amla)">
                                        <input type="text" name="a_plus_modules[ingredients_spotlight][items][{{ $k }}][botanical]" class="form-control form-control-sm mb-1" value="{{ $herb['botanical'] ?? '' }}" placeholder="Botanical / Latin Name">
                                        <textarea name="a_plus_modules[ingredients_spotlight][items][{{ $k }}][benefit]" class="form-control form-control-sm mb-1 flex-grow-1" rows="2" placeholder="Cosmetic Benefit...">{{ $herb['benefit'] ?? '' }}</textarea>
                                        <input type="text" name="a_plus_modules[ingredients_spotlight][items][{{ $k }}][image]" class="form-control form-control-sm" value="{{ $herb['image'] ?? '' }}" placeholder="Herb Image URL">
                                        <div class="form-text" style="font-size: 0.72rem;">Recommended: 300 &times; 300 px</div>
                                        @if (!empty($herb['image']))
                                            <div class="mt-1 d-flex align-items-center gap-1">
                                                <img src="{{ image_url($herb['image'], 'favicon.ico') }}" alt="Herb Preview" class="img-thumbnail" style="max-height: 40px; max-width: 40px; object-fit: cover;">
                                                <span class="text-muted" style="font-size: 0.72rem;">Current Image</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>
                </div>
            </div>

            <!-- MODULE 5: 3-Step Ayurvedic Daily Ritual -->
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed py-2" type="button" data-bs-toggle="collapse" data-bs-target="#collapseModRitual">
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 me-2">Module 5</span>
                        <strong>3-Step Ayurvedic Daily Ritual (How to Use)</strong>
                    </button>
                </h2>
                <div id="collapseModRitual" class="accordion-collapse collapse" data-bs-parent="#vrAPlusModulesAccordion">
                    <div class="accordion-body bg-light bg-opacity-25">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Ritual Title</label>
                                <input type="text" name="a_plus_modules[how_to_use_ritual][title]" class="form-control form-control-sm" value="{{ $apRitual['title'] ?? 'Three-Step Application Ritual' }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Ayurvedic Tip / Advisory</label>
                                <input type="text" name="a_plus_modules[how_to_use_ritual][tip]" class="form-control form-control-sm" value="{{ $apRitual['tip'] ?? 'Always perform a 24-hour patch test before full application. For external cosmetic use only.' }}">
                            </div>
                        </div>

                        <div class="row g-2">
                            @php
                                $stepDefaults = [
                                    ['title' => 'Check Label Directions', 'desc' => 'Review package instructions for recommended quantity and mixing liquid.'],
                                    ['title' => 'Mix Fresh Paste', 'desc' => 'Blend the dry powder gradually in a non-metallic bowl until smooth and lump-free.'],
                                    ['title' => 'Apply & Rinse', 'desc' => 'Apply smoothly to targeted area, then rinse thoroughly with running water.'],
                                ];
                            @endphp
                            @for ($s = 0; $s < 3; $s++)
                                @php
                                    $step = $apRitual['steps'][$s] ?? [];
                                @endphp
                                <div class="col-md-4">
                                    <div class="border rounded p-2 bg-white h-100 d-flex flex-column">
                                        <div class="fw-semibold small text-muted mb-2">STEP 0{{ $s + 1 }}</div>
                                        <input type="text" name="a_plus_modules[how_to_use_ritual][steps][{{ $s }}][title]" class="form-control form-control-sm mb-1 fw-semibold" value="{{ $step['title'] ?? ($stepDefaults[$s]['title'] ?? '') }}" placeholder="Step Title">
                                        <textarea name="a_plus_modules[how_to_use_ritual][steps][{{ $s }}][desc]" class="form-control form-control-sm mb-1 flex-grow-1" rows="2" placeholder="Step description...">{{ $step['desc'] ?? ($stepDefaults[$s]['desc'] ?? '') }}</textarea>
                                        <input type="text" name="a_plus_modules[how_to_use_ritual][steps][{{ $s }}][image]" class="form-control form-control-sm" value="{{ $step['image'] ?? '' }}" placeholder="Step Image URL (Optional)">
                                        <div class="form-text" style="font-size: 0.72rem;">Optional: 400 &times; 300 px</div>
                                        @if (!empty($step['image']))
                                            <div class="mt-1 d-flex align-items-center gap-1">
                                                <img src="{{ image_url($step['image'], 'favicon.ico') }}" alt="Step Preview" class="img-thumbnail" style="max-height: 40px; max-width: 40px; object-fit: cover;">
                                                <span class="text-muted" style="font-size: 0.72rem;">Current Image</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>
                </div>
            </div>

            <!-- MODULE 6: Clinical Results & Social Proof Counter -->
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed py-2" type="button" data-bs-toggle="collapse" data-bs-target="#collapseModStats">
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 me-2">Module 6</span>
                        <strong>Clinical Results &amp; Social Proof Counter</strong>
                    </button>
                </h2>
                <div id="collapseModStats" class="accordion-collapse collapse" data-bs-parent="#vrAPlusModulesAccordion">
                    <div class="accordion-body bg-light bg-opacity-25">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Banner Heading</label>
                                <input type="text" name="a_plus_modules[clinical_stats][title]" class="form-control form-control-sm" value="{{ $apStats['title'] ?? 'Botanical Standards & Declarations' }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Banner Subtitle</label>
                                <input type="text" name="a_plus_modules[clinical_stats][subtitle]" class="form-control form-control-sm" value="{{ $apStats['subtitle'] ?? 'Factual product specifications for transparent consumer trust.' }}">
                            </div>
                        </div>

                        <div class="row g-2">
                            @php
                                $statDefaults = [
                                    ['number' => $weightStr, 'label' => 'Declared Net Weight', 'sub' => 'Net quantity as declared on packaging'],
                                    ['number' => 'Botanical', 'label' => 'Plant-Based Powder', 'sub' => 'Traditional personal care botanicals'],
                                    ['number' => 'Cosmetic', 'label' => 'External Use Only', 'sub' => 'Formulated for topical hair & skin care'],
                                ];
                            @endphp
                            @for ($m = 0; $m < 3; $m++)
                                @php
                                    $stat = $apStats['stats'][$m] ?? [];
                                @endphp
                                <div class="col-md-4">
                                    <div class="border rounded p-2 bg-white h-100 d-flex flex-column">
                                        <div class="fw-semibold small text-muted mb-2">Metric #{{ $m + 1 }}</div>
                                        <input type="text" name="a_plus_modules[clinical_stats][stats][{{ $m }}][number]" class="form-control form-control-sm mb-1 fw-bold text-success fs-6" value="{{ $stat['number'] ?? ($statDefaults[$m]['number'] ?? '') }}" placeholder="e.g. 100g">
                                        <input type="text" name="a_plus_modules[clinical_stats][stats][{{ $m }}][label]" class="form-control form-control-sm mb-1 fw-semibold" value="{{ $stat['label'] ?? ($statDefaults[$m]['label'] ?? '') }}" placeholder="Metric Label">
                                        <input type="text" name="a_plus_modules[clinical_stats][stats][{{ $m }}][sub]" class="form-control form-control-sm" value="{{ $stat['sub'] ?? ($statDefaults[$m]['sub'] ?? '') }}" placeholder="Supporting Subtitle">
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
