<div class="card mb-3 border-success border-opacity-25" id="vrAdminAPlusCard">
    <div class="card-header fw-semibold d-flex justify-content-between align-items-center bg-light">
        <span class="d-flex align-items-center gap-2">
            <i class="bi bi-layout-text-window-reverse text-success fs-5"></i>
            <span>A+ Content Builder</span>
        </span>
        @if(isset($product) && $product->exists)
            <a href="{{ route('admin.products.a-plus.editor', $product->slug) }}" class="btn btn-sm btn-success fw-semibold d-inline-flex align-items-center gap-1">
                <i class="bi bi-layout-text-window-reverse"></i> Open Visual A+ Page Builder
            </a>
        @endif
    </div>
    <div class="card-body">
        @if(isset($product) && $product->exists)
            <p class="text-muted small mb-0">
                Design and manage this product's A+ Content using the 3-panel Visual Page Builder (banners, rich text, image &amp; text, feature cards, sliders, video, ingredients, how-to-use, comparison tables, FAQs, testimonials, and templates).
            </p>
        @else
            <p class="text-muted small mb-0">
                Save this product first to open the Visual A+ Page Builder.
            </p>
        @endif
    </div>
</div>
