@php
    $selectedSections = $profile ? ($profile->sections ?? []) : (old('sections', []));
    $selectedConcerns = $profile ? ($profile->concerns ?? []) : (old('concerns', []));
    $positioningValue = $profile ? ($profile->positioning ?? '') : old('positioning');
    $benefitsValue = $profile ? implode("\n", $profile->approved_benefits ?? []) : old('approved_benefits');
    $usageValue = $profile ? implode("\n", $profile->approved_usage_context ?? []) : old('approved_usage_context');
    $precautionsValue = $profile ? implode("\n", $profile->approved_precautions ?? []) : old('approved_precautions');
    $suitabilityValue = $profile ? implode("\n", $profile->suitability_notes ?? []) : old('suitability_notes');

    $concernsBySection = [];
    foreach ($concerns as $concern) {
        $concernsBySection[$concern->section()->value][] = $concern;
    }
@endphp

<div class="card mb-3">
    <div class="card-body">
        <h6 class="fw-bold mb-2">Sections</h6>
        <div class="d-flex flex-wrap gap-3">
            @php
                $dbCategories = \App\Models\Category::where('status', 'active')->orderBy('name')->get();
                $dbConcerns = \App\Models\DadiConcern::where('is_active', true)->orderBy('name')->get();
            @endphp
            @foreach ($dbCategories as $cat)
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="sections[]" value="{{ $cat->slug }}"
                           id="section_{{ $cat->slug }}"
                           {{ in_array($cat->slug, $selectedSections, true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="section_{{ $cat->slug }}">{{ $cat->name }}</label>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="fw-bold mb-0">Suitable Concerns</h6>
            <a href="{{ route('admin.dadi.concerns.index') }}" class="btn btn-sm btn-outline-primary">Manage Concerns</a>
        </div>
        <p class="text-muted small mb-3">Select all skin/hair concerns this product helps with.</p>
        <div class="d-flex flex-wrap gap-3">
            @forelse ($dbConcerns as $concern)
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="concerns[]" value="{{ $concern->slug }}"
                           id="concern_{{ $concern->slug }}"
                           {{ in_array($concern->slug, $selectedConcerns, true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="concern_{{ $concern->slug }}">{{ $concern->name }}</label>
                </div>
            @empty
                <span class="text-muted small">No concerns added yet. Click "Manage Concerns" to add them.</span>
            @endforelse
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <label class="form-label fw-semibold" for="positioning">Product Positioning</label>
        <p class="text-muted small">How Dadi should naturally describe the product. Not a medical claim.</p>
        <textarea class="form-control" id="positioning" name="positioning" rows="3">{{ $positioningValue }}</textarea>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <label class="form-label fw-semibold" for="approved_benefits">Approved Benefits <span class="text-muted fw-normal">(one per line)</span></label>
        <p class="text-muted small">Only human-approved benefit statements. Dadi never invents benefits.</p>
        <textarea class="form-control" id="approved_benefits" name="approved_benefits" rows="4">{{ $benefitsValue }}</textarea>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <label class="form-label fw-semibold" for="approved_usage_context">Approved Usage Context <span class="text-muted fw-normal">(one per line)</span></label>
        <textarea class="form-control" id="approved_usage_context" name="approved_usage_context" rows="3">{{ $usageValue }}</textarea>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <label class="form-label fw-semibold" for="approved_precautions">Approved Precautions <span class="text-muted fw-normal">(one per line)</span></label>
        <textarea class="form-control" id="approved_precautions" name="approved_precautions" rows="3">{{ $precautionsValue }}</textarea>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <label class="form-label fw-semibold" for="suitability_notes">Suitability Notes <span class="text-muted fw-normal">(one per line)</span></label>
        <p class="text-muted small">Human-authored notes about situations where the product may be considered.</p>
        <textarea class="form-control" id="suitability_notes" name="suitability_notes" rows="3">{{ $suitabilityValue }}</textarea>
    </div>
</div>

<div class="alert alert-info small mb-3">
    SKU, price, MRP, stock, inventory, discount, coupon, cart, checkout and order are never stored here. Those values
    always come live from the product catalogue.
</div>