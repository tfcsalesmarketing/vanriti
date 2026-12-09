@php
    $images = $product->images;
    $img = $product->getPrimaryImage()?->image_path;
    $secondaryImg = $images && $images->count() > 1 ? $images->where('image_path', '!=', $img)->first()?->image_path : null;
    $discount = $product->discountPercent();
    $reviewCount = $product->review_count;
    $reviewRating = $product->review_rating;
    $available = $product->getAvailableStock();
    $hasVariants = $product->activeVariants->isNotEmpty();
    $firstVariant = $hasVariants ? $product->activeVariants->first(fn ($v) => (int) $v->stock > 0) : null;
    $out = $available <= 0 || ($hasVariants && $firstVariant === null);
    $low = ! $out && $product->isLowStock();
    $productCategories = $product->categories;
    $childCategory = $productCategories->first(fn ($c) => $c->parent_id !== null);
    $rootCategory = $productCategories->first(fn ($c) => $c->parent_id === null);
    $mainCategory = $childCategory ? ($childCategory->parent ?? $rootCategory) : $rootCategory;
    if ($childCategory && $mainCategory && $mainCategory->id !== $childCategory->id) {
        $categoryLabel = $mainCategory->name . ' | ' . $childCategory->name;
    } elseif ($childCategory) {
        $categoryLabel = $childCategory->name;
    } elseif ($mainCategory) {
        $categoryLabel = $mainCategory->name;
    } else {
        $categoryLabel = null;
    }
    $wishlistService = app(App\Services\WishlistService::class);
    $liked = $wishlistService->has($product);
    $isNew = $product->is_new_arrival || ($product->created_at && $product->created_at->gte(now()->subDays(30)));
    $cartLineByProduct = $cartLineByProduct ?? collect();
    $cartLine = $cartLineByProduct->get($product->id);
    $cartQty = $cartLine?->quantity ?? 0;

    $cardFlag = $cardFlag ?? null;
    if (! $cardFlag) {
        if ($product->is_bestseller) {
            $cardFlag = 'bestseller';
        } elseif ($product->is_featured) {
            $cardFlag = 'featured';
        } elseif ($isNew) {
            $cardFlag = 'new_arrival';
        }
    }
    $rank = $rank ?? null;
@endphp

<div class="vr-card">
    <div class="img-wrap {{ $secondaryImg ? 'has-secondary' : '' }}">
        {{-- Badges Stack (Top Left) --}}
        <div class="vr-card-badges-stack">
            @if ($cardFlag === 'bestseller')
                <span class="vr-flag-badge vr-flag-bestseller">Best Selling</span>
            @elseif ($cardFlag === 'featured')
                <span class="vr-flag-badge vr-flag-featured">Featured</span>
            @elseif ($cardFlag === 'new_arrival')
                <span class="vr-flag-badge vr-flag-new">New Arrivals</span>
            @endif
        </div>

        {{-- Top-Right Action Icons: Wishlist + Add to Cart --}}
        <div class="vr-card-top-actions">
            <form method="POST" action="{{ route('wishlist.toggle', $product) }}" class="m-0 js-wishlist-form">
                @csrf
                <button type="submit" class="vr-wish-btn {{ $liked ? 'liked' : '' }}" title="{{ $liked ? 'Remove from wishlist' : 'Add to wishlist' }}" aria-label="{{ $liked ? 'Remove ' . $product->name . ' from wishlist' : 'Add ' . $product->name . ' to wishlist' }}">
                    <i class="bi {{ $liked ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
                </button>
            </form>

            <form method="POST" action="{{ route('cart.add', $product) }}" class="m-0">
                @csrf
                @if ($firstVariant)
                    <input type="hidden" name="variant_id" value="{{ $firstVariant->id }}">
                @endif
                <input type="hidden" name="quantity" value="1">
                <button type="submit"
                        class="vr-card-cart-btn js-add-cart"
                        title="{{ $out ? 'Out of stock' : 'Add to Cart' }}"
                        aria-label="Add {{ $product->name }} to cart"
                        {{ $out ? 'disabled' : '' }}>
                    <i class="bi {{ $cartQty > 0 ? 'bi-bag-check-fill' : 'bi-bag-plus' }}" aria-hidden="true"></i>
                    <span class="vr-card-cart-badge {{ $cartQty > 0 ? '' : 'd-none' }}">{{ $cartQty }}</span>
                </button>
            </form>
        </div>

        <a href="{{ route('product.show', $product) }}" class="vr-card-img-link d-block w-100 h-100 overflow-hidden" aria-label="{{ $product->name }}">
            @if ($img)
                <img src="{{ image_url($img) }}" alt="{{ $product->name }}" class="img-primary" loading="lazy" decoding="async">
                @if ($secondaryImg)
                    <img src="{{ image_url($secondaryImg) }}" alt="{{ $product->name }}" class="img-secondary" loading="lazy" decoding="async">
                @endif
            @else
                <div class="d-flex align-items-center justify-content-center h-100 w-100" style="background:var(--vr-green-soft);">
                    <i class="bi bi-image text-secondary display-4"></i>
                </div>
            @endif
        </a>
    </div>

    <div class="card-body">
        @if ($categoryLabel)
            <div class="cat-name" title="{{ $categoryLabel }}">{{ $categoryLabel }}</div>
        @endif

        <a href="{{ route('product.show', $product) }}" class="p-name mb-1" title="{{ $product->name }}">{{ $product->name }}</a>

        <div class="vr-card-tail mt-auto">
        @if ($reviewCount > 0)
            <div class="rating-stars small mb-1">
                @for ($i = 1; $i <= 5; $i++)
                    <i class="bi bi-star{{ $i <= (int) round($reviewRating) ? '-fill' : '' }} {{ $i <= (int) round($reviewRating) ? 'filled' : '' }}"></i>
                @endfor
                <span class="text-muted ms-1">({{ $reviewCount }})</span>
            </div>
        @else
            <div class="rating-stars small mb-1">
                @for ($i = 1; $i <= 5; $i++)
                    <i class="bi bi-star"></i>
                @endfor
                <span class="text-muted ms-1">New</span>
            </div>
        @endif

        <div class="vr-price mt-1">
            <span class="now">{{ format_price($product->selling_price) }}</span>
            @if ($product->mrp > $product->selling_price)
                <span class="mrp">{{ format_price($product->mrp) }}</span>
            @endif
        </div>

        @if ($out)
            <span class="vr-stock-label out mt-1">Out of stock</span>
        @elseif ($low)
            <span class="vr-stock-label in mt-1">Only {{ $available }} left</span>
        @endif

        <div class="vr-card-actions mt-2">
            <button type="button"
                    class="btn btn-vr vr-quick-add btn-vr-card-buy w-100 js-card-buy-now"
                    data-product-id="{{ $product->id }}"
                    data-variant-id="{{ $firstVariant ? $firstVariant->id : '' }}"
                    data-quantity="1"
                    data-fallback-url="{{ route('fast-checkout.fallback', array_filter(['product_id' => $product->id, 'variant_id' => $firstVariant?->id, 'quantity' => 1])) }}"
                    {{ $out ? 'disabled' : '' }}>
                <i class="bi bi-lightning-charge-fill me-1" aria-hidden="true"></i> Buy Now
            </button>
        </div>
        </div>
    </div>
</div>