@extends('storefront.layouts.app')

@section('title', (string) (setting('meta_title') ?: (store_name() . ' - ' . setting('store_tagline', 'PURE BY NATURE'))))
@section('meta_description', (string) setting('meta_description', ''))
@section('og_title', (string) (setting('meta_title') ?: (store_name() . ' - ' . setting('store_tagline', 'PURE BY NATURE'))))
@section('canonical', route('home'))

@push('styles')
<link rel="stylesheet" href="{{ asset_version('css/vr-journal-premium.css') }}">
@endpush

@section('content')

@if ($banners->isNotEmpty())
    <section class="vr-hero py-2 py-md-3">
        <div class="container">
            <h1 class="visually-hidden">{{ store_name() }}{{ setting('store_tagline') ? ' — '.setting('store_tagline') : '' }}</h1>
            <div id="vrHeroCarousel" class="carousel slide carousel-fade vr-hero-carousel" data-bs-ride="carousel" data-bs-interval="6000">
                <div class="carousel-indicators">
                    @foreach ($banners as $i => $banner)
                        <button type="button" data-bs-target="#vrHeroCarousel" data-bs-slide-to="{{ $i }}" class="{{ $i === 0 ? 'active' : '' }}" aria-label="Slide {{ $i + 1 }}"></button>
                    @endforeach
                </div>
                <div class="carousel-inner">
                    @foreach ($banners as $i => $banner)
                        @php
                            $desktopImage = image_url($banner->image);
                            $mobileImage = $banner->mobile_image ? image_url($banner->mobile_image) : null;
                            $bannerAlt = store_name().' banner '.($i + 1);
                        @endphp
                        <div class="carousel-item {{ $i === 0 ? 'active' : '' }}">
                            @if ($banner->link)
                                <a href="{{ $banner->link }}" class="d-block w-100" aria-label="{{ $bannerAlt }}">
                                    <picture class="vr-hero-pic-wrap">
                                        @if ($mobileImage)
                                            <source media="(max-width: 767.98px)" srcset="{{ $mobileImage }}">
                                        @endif
                                        <img src="{{ $desktopImage }}" alt="{{ $bannerAlt }}" class="vr-hero-pic" decoding="async" width="1200" height="500" @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif>
                                    </picture>
                                </a>
                            @else
                                <picture class="vr-hero-pic-wrap">
                                    @if ($mobileImage)
                                        <source media="(max-width: 767.98px)" srcset="{{ $mobileImage }}">
                                    @endif
                                    <img src="{{ $desktopImage }}" alt="{{ $bannerAlt }}" class="vr-hero-pic" decoding="async" width="1200" height="500" @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif>
                                </picture>
                            @endif
                        </div>
                    @endforeach
                </div>
                <button class="carousel-control-prev" type="button" data-bs-target="#vrHeroCarousel" data-bs-slide="prev" aria-label="Previous slide">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Previous</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#vrHeroCarousel" data-bs-slide="next" aria-label="Next slide">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Next</span>
                </button>
            </div>
        </div>
    </section>
@else
    <section class="vr-hero py-2 py-md-3">
        <div class="container">
            <div class="vr-hero-img vr-hero-carousel" style="background:linear-gradient(120deg, #263D25 0%, #6F8736 100%);">
                <div class="d-flex align-items-center p-4 p-md-5" style="min-height:500px;">
                    <div>
                        <h1 class="hero-title mb-3" style="color:#fff;">{{ store_name() }}</h1>
                        <p class="lead mb-4" style="color:rgba(255,255,255,0.8);max-width:520px;">Handcrafted skincare, herbal teas and wellness essentials made with nature in mind.</p>
                        <a href="{{ route('shop.index') }}" class="btn btn-vr">
                            <i class="bi bi-bag me-2"></i>Shop Now
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endif

<section class="vr-trust py-4">
    <div class="container">
        <div class="row g-3 vr-stagger">
            <div class="col-6 col-lg-3">
                <div class="t-item">
                    <i class="bi bi-truck"></i>
                    <div>
                        <div class="t-title">Free Shipping</div>
                        <div class="t-sub">{{ (float) setting('free_shipping_threshold', 0) <= 0 ? 'On all orders' : 'On orders above ' . format_price(setting('free_shipping_threshold', 499)) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="t-item">
                    <i class="bi bi-cash-coin"></i>
                    <div>
                        <div class="t-title">COD Available</div>
                        <div class="t-sub">Pay at your doorstep</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="t-item">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    <div>
                        <div class="t-title">Easy Returns</div>
                        <div class="t-sub">{{ setting('return_window_days', 7) }}-day returns</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="t-item">
                    <i class="bi bi-shield-check"></i>
                    <div>
                        <div class="t-title">Cruelty-Free</div>
                        <div class="t-sub">Lab-tested &amp; authentic</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@include('storefront.partials.shop-by-ingredient')

@php
    $slot1Banner = $sectionBanners->get('home_slot_1') ?? $sectionBanners->get('after_featured');
    $slot2Banner = $sectionBanners->get('home_slot_2') ?? $sectionBanners->get('after_bestsellers');
    $slot3Banner = $sectionBanners->get('home_slot_3') ?? $sectionBanners->get('after_new_arrivals');
@endphp

{{-- 1. SEPARATE SLIDERS FOR BESTSELLERS, FEATURED, AND NEW ARRIVALS --}}
@if (isset($taggedProducts) && $taggedProducts->isNotEmpty())
    @php
        $homeProductSections = [
            [
                'title' => 'Our Bestsellers',
                'subtitle' => 'Most-loved botanicals by our community',
                'items' => $taggedProducts->where('is_bestseller', true),
                'url' => route('shop.index', ['is_bestseller' => 1]),
            ],
            [
                'title' => 'Featured Products',
                'subtitle' => 'Handpicked formulations for daily care',
                'items' => $taggedProducts->where('is_featured', true),
                'url' => route('shop.index', ['is_featured' => 1]),
            ],
            [
                'title' => 'New Arrivals',
                'subtitle' => 'Freshly crafted additions to our collection',
                'items' => $taggedProducts->where('is_new_arrival', true),
                'url' => route('shop.index', ['is_new_arrival' => 1]),
            ],
        ];
    @endphp
    @foreach ($homeProductSections as $sec)
        @if ($sec['items']->isNotEmpty())
        <section class="vr-section vr-section-featured py-4 py-md-5">
            <div class="container">
                <div class="d-flex align-items-end justify-content-between mb-3 mb-md-4 vr-animate-in">
                    <div>
                        <h2 class="vr-section-title mb-1">{{ $sec['title'] }}</h2>
                        <p class="vr-section-sub mb-0">{{ $sec['subtitle'] }}</p>
                    </div>
                    <a href="{{ $sec['url'] }}" class="vr-link-more">View all <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="vr-slider-wrapper position-relative">
                    <button type="button" class="vr-slider-nav prev js-slider-prev" aria-label="Previous products">
                        <i class="bi bi-chevron-left"></i>
                    </button>
                    <div class="vr-product-slider">
                        @foreach ($sec['items'] as $product)
                            <div class="vr-slider-item">
                                @include('storefront.partials.product-card', ['product' => $product])
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="vr-slider-nav next js-slider-next" aria-label="Next products">
                        <i class="bi bi-chevron-right"></i>
                    </button>
                </div>
            </div>
        </section>
        @endif
    @endforeach
@endif

{{-- BANNER SLOT 1: AFTER FEATURED / BESTSELLERS ROW --}}
@include('storefront.partials.section-banner', ['banner' => $slot1Banner])

@include('storefront.partials.shop-by-problem')

@if (isset($reels) && $reels->isNotEmpty())
    <section class="vr-section vr-section-reels py-5" id="vrReelsSection">
        <div class="container">
            <div class="text-center mb-4 vr-animate-in">
                <h2 class="vr-section-title-reels">Watch &amp; Shop</h2>
            </div>

            {{-- Horizontal Reel Carousel with Slider Navigation --}}
            <div class="vr-slider-wrapper position-relative">
                <button type="button" class="vr-slider-nav prev js-slider-prev" aria-label="Previous reels">
                    <i class="bi bi-chevron-left"></i>
                </button>
                <div class="vr-reels-carousel" id="vrReelsCarousel">
                    @foreach ($reels as $index => $reel)
                        @php
                            $taggedProduct = $reel->product;
                            $prodImg = $taggedProduct?->getPrimaryImage()?->image_path;
                            $likes = (int) ($reel->likes_count ?: 120);
                            $shares = (int) ($reel->shares_count ?: 45);
                            $views = $reel->views_count ?: '18.3K';
                        @endphp
                        <div class="vr-reel-card"
                             data-index="{{ $index }}"
                             data-id="{{ $reel->id }}"
                             data-title="{{ $reel->title ?: 'Vanriti Ayurvedic Ritual' }}"
                             data-caption="{{ $reel->caption }}"
                             data-video="{{ $reel->video_source }}"
                             data-instagram="{{ $reel->instagram_url }}"
                             data-poster="{{ $reel->poster }}"
                             data-views="{{ $views }}"
                             data-likes="{{ $likes }}"
                             data-shares="{{ $shares }}"
                             data-like-url="{{ route('reels.like', $reel) }}"
                             data-share-url="{{ route('reels.share', $reel) }}"
                             data-view-url="{{ route('reels.view', $reel) }}"
                             @if ($taggedProduct)
                                 data-has-product="true"
                                 data-product-name="{{ $taggedProduct->name }}"
                                 data-product-price="{{ format_price($taggedProduct->selling_price) }}"
                                 @if ($taggedProduct->mrp > $taggedProduct->selling_price)
                                     data-product-mrp="{{ format_price($taggedProduct->mrp) }}"
                                 @endif
                                 data-product-url="{{ route('product.show', $taggedProduct) }}"
                                 data-product-img="{{ $prodImg ? image_url($prodImg) : asset('images/placeholder.png') }}"
                                 data-product-id="{{ $taggedProduct->id }}"
                                 data-add-url="{{ route('cart.add', $taggedProduct) }}"
                             @else
                                 data-has-product="false"
                             @endif
                        >
                            {{-- 9:16 Auto-Playing Video Box --}}
                            <div class="vr-reel-video-wrap js-trigger-modal">
                                @if ($reel->video_source)
                                    <video class="vr-reel-inline-video"
                                           src="{{ $reel->video_source }}"
                                           poster="{{ $reel->poster }}"
                                           autoplay
                                           muted
                                           loop
                                           playsinline
                                           preload="auto"></video>
                                @else
                                    <img src="{{ $reel->poster }}" alt="{{ $reel->title }}" class="vr-reel-inline-video" style="object-fit:cover;" loading="lazy">
                                @endif

                                {{-- Floating Overlays inside Video at Bottom --}}
                                <div class="vr-reel-video-bottom-bar">
                                    <span class="vr-reel-views-pill">
                                        {{ $views }} Views
                                    </span>
                                    <div class="vr-reel-actions-badge">
                                        <button type="button" class="vr-reel-act-btn js-card-like-btn" data-id="{{ $reel->id }}" data-url="{{ route('reels.like', $reel) }}" title="Like" aria-label="Like reel: {{ $reel->title }}">
                                            <i class="bi bi-heart" aria-hidden="true"></i>
                                        </button>
                                        <button type="button" class="vr-reel-act-btn js-card-share-btn" data-id="{{ $reel->id }}" data-url="{{ route('reels.share', $reel) }}" data-share-url="{{ $reel->instagram_url ?: ($taggedProduct ? route('product.show', $taggedProduct) : route('home')) }}" data-title="{{ $reel->title }}" title="Share" aria-label="Share reel: {{ $reel->title }}">
                                            <i class="bi bi-send" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            {{-- Attached Product Block --}}
                            @if ($taggedProduct)
                                <div class="vr-reel-card-product">
                                    <a href="{{ route('product.show', $taggedProduct) }}" class="vr-reel-prod-details">
                                        <img src="{{ $prodImg ? image_url($prodImg) : asset('images/placeholder.png') }}" alt="{{ $taggedProduct->name }}" class="vr-reel-prod-img">
                                        <div class="vr-reel-prod-meta">
                                            <div class="vr-reel-prod-name" title="{{ $taggedProduct->name }}">{{ Str::limit($taggedProduct->name, 22) }}</div>
                                            <div class="vr-reel-prod-prices">
                                                <span class="vr-reel-prod-price">{{ format_price($taggedProduct->selling_price) }}</span>
                                                @if ($taggedProduct->mrp > $taggedProduct->selling_price)
                                                    <del class="vr-reel-prod-mrp">{{ format_price($taggedProduct->mrp) }}</del>
                                                @endif
                                            </div>
                                        </div>
                                    </a>
                                    <form method="POST" action="{{ route('cart.add', $taggedProduct) }}" class="m-0">
                                        @csrf
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit"
                                                class="btn vr-reel-card-buy-btn js-card-buy-now"
                                                data-product-id="{{ $taggedProduct->id }}"
                                                data-quantity="1"
                                                data-fallback-url="{{ route('fast-checkout.fallback', ['product_id' => $taggedProduct->id, 'quantity' => 1]) }}">
                                            Buy Now
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
                <button type="button" class="vr-slider-nav next js-slider-next" aria-label="Next reels">
                    <i class="bi bi-chevron-right"></i>
                </button>
            </div>
        </div>
    </section>

    {{-- Fullscreen Reel Video Modal Player (Exact match to Krishna Ayurved Screenshot 2) --}}
    <div class="vr-reel-modal" id="vrReelModal" tabindex="-1" aria-hidden="true">
        <div class="vr-reel-modal-backdrop" id="vrReelModalBackdrop"></div>

        {{-- Nav Buttons --}}
        <button type="button" class="vr-modal-nav-arrow prev" id="vrModalPrevBtn" aria-label="Previous reel">
            <i class="bi bi-chevron-left"></i>
        </button>
        <button type="button" class="vr-modal-nav-arrow next" id="vrModalNextBtn" aria-label="Next reel">
            <i class="bi bi-chevron-right"></i>
        </button>

        <div class="vr-reel-modal-dialog" id="vrModalDialog">
            {{-- Top Controls Bar --}}
            <div class="vr-modal-top-bar">
                <button type="button" class="vr-modal-ctrl-btn" id="vrModalFullscreenBtn" title="Fullscreen" aria-label="Toggle fullscreen">
                    <i class="bi bi-arrows-angle-expand" aria-hidden="true"></i>
                </button>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="vr-modal-ctrl-btn" id="vrModalSoundBtn" title="Sound toggle" aria-label="Toggle audio">
                        <i class="bi bi-volume-up-fill" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="vr-modal-ctrl-btn vr-modal-close" id="vrReelCloseBtn" title="Close" aria-label="Close reel player">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            {{-- Right-Side Vertical Floating Action Rail --}}
            <div class="vr-modal-action-rail">
                <div class="vr-rail-item">
                    <i class="bi bi-eye fs-5" aria-hidden="true"></i>
                    <span class="vr-rail-number" id="vrModalViewsText">18.3K</span>
                    <span class="vr-rail-sub">Views</span>
                </div>
                <button type="button" class="vr-rail-btn" id="vrModalLikeBtn" title="Like this reel" aria-label="Like this reel">
                    <i class="bi bi-heart fs-5" id="vrModalLikeIcon" aria-hidden="true"></i>
                    <span class="vr-rail-number" id="vrModalLikesCount">192</span>
                </button>
                <button type="button" class="vr-rail-btn" id="vrModalShareBtn" title="Share this reel" aria-label="Share this reel">
                    <i class="bi bi-send fs-5" aria-hidden="true"></i>
                    <span class="vr-rail-number" id="vrModalSharesCount">104</span>
                </button>
                <button type="button" class="vr-rail-btn" id="vrModalCartIconBtn" title="View Cart" aria-label="View Cart">
                    <i class="bi bi-cart3 fs-5" aria-hidden="true"></i>
                </button>
            </div>

            {{-- Video Element --}}
            <video id="vrReelVideo" class="vr-reel-video-element" playsinline loop preload="auto"></video>

            {{-- Play/Pause Indicator Overlay --}}
            <div class="vr-reel-play-overlay d-none" id="vrReelPlayOverlay">
                <i class="bi bi-play-circle-fill"></i>
            </div>

            {{-- Bottom Frosted Product Drawer --}}
            <div class="vr-modal-product-drawer d-none" id="vrModalProductDrawer">
                <div class="vr-modal-product-glass-card">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <img src="" alt="Product thumbnail" class="vr-modal-drawer-thumb" id="vrModalProductImg" width="60" height="60">
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="vr-modal-drawer-title" id="vrModalProductName"></span>
                                <a href="#" target="_blank" rel="noopener noreferrer" class="vr-modal-drawer-ext" id="vrModalProductExtLink" title="View product details" aria-label="View product details in new tab">
                                    <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                                </a>
                            </div>
                            <div class="d-flex align-items-center gap-1.5 mt-0.5">
                                <span class="vr-modal-drawer-price" id="vrModalProductPrice"></span>
                                <del class="vr-modal-drawer-mrp text-muted small d-none" id="vrModalProductMrp"></del>
                            </div>
                        </div>
                    </div>
                    <form method="POST" action="" id="vrModalCartForm" class="m-0">
                        @csrf
                        <input type="hidden" name="quantity" value="1">
                        <button type="submit" class="btn vr-modal-buy-now-btn" id="vrModalBuyBtn">
                            Buy Now
                        </button>
                    </form>
                </div>
            </div>

            {{-- Realtime Progress Bar --}}
            <div class="vr-reel-progress-bar">
                <div class="vr-reel-progress-fill" id="vrReelProgressFill"></div>
            </div>
        </div>
    </div>

    {{-- Toast Notification for Share / Copy --}}
    <div class="vr-reel-toast d-none" id="vrReelToast">Link copied to clipboard!</div>
@endif

{{-- BANNER SLOT 2: AFTER CATEGORY IMAGES SHOWCASE --}}
@include('storefront.partials.section-banner', ['banner' => $slot2Banner])
@include('storefront.partials.before-after-section')

{{-- 3. MULTIPLE SECTIONS FOR EACH CATEGORY WITH PRODUCT SLIDERS (LIKE KHETIKA) --}}
@if (isset($categorySections) && $categorySections->isNotEmpty())
    @foreach ($categorySections as $catSection)
        @if ($catSection->products->isNotEmpty())
            <section class="vr-section vr-category-shelf py-4 py-md-5">
                <div class="container">
                    <div class="d-flex align-items-end justify-content-between mb-3 mb-md-4 vr-animate-in">
                        <div>
                            <h2 class="vr-section-title mb-1">{{ $catSection->name }}</h2>
                            @if ($catSection->description)
                                <p class="vr-section-sub mb-0">{{ $catSection->description }}</p>
                            @endif
                        </div>
                        <a href="{{ route('shop.category', $catSection->slug) }}" class="vr-link-more">
                            View all <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                    <div class="vr-slider-wrapper position-relative">
                        <button type="button" class="vr-slider-nav prev js-slider-prev" aria-label="Previous products in {{ $catSection->name }}">
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        <div class="vr-product-slider">
                            @foreach ($catSection->products as $catProduct)
                                <div class="vr-slider-item">
                                    @include('storefront.partials.product-card', ['product' => $catProduct])
                                </div>
                            @endforeach
                        </div>
                        <button type="button" class="vr-slider-nav next js-slider-next" aria-label="Next products in {{ $catSection->name }}">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </section>
        @endif
    @endforeach
@endif

{{-- BANNER SLOT 3: BEFORE REVIEWS SECTION --}}
@include('storefront.partials.section-banner', ['banner' => $slot3Banner])

{{-- 2. 3-CATEGORY IMAGE SHOWCASE (KHETIKA-INSPIRED ALIGNED CARDS) --}}
@if (isset($showcaseCategories) && $showcaseCategories->isNotEmpty())
<section class="vr-home-cat-showcase py-4 py-md-5">
    <div class="container">
        <div class="mb-4 text-center vr-animate-in">
            <h2 class="vr-section-title mb-1">Shop by Category</h2>
            <p class="vr-section-sub mb-0">Browse essentials across haircare, skincare, and daily wellness</p>
        </div>
        <div class="vr-cat-showcase-row vr-stagger">
            @foreach ($showcaseCategories as $showCat)
                <div class="vr-cat-showcase-col">
                    <a href="{{ route('shop.category', $showCat->slug) }}" class="vr-cat-card-showcase" aria-label="Shop {{ $showCat->name }}">
                        <div class="vr-cat-img-box">
                            @if ($showCat->image)
                                <img src="{{ image_url($showCat->image) }}" alt="{{ $showCat->name }}" loading="lazy" class="vr-cat-pure-img">
                            @else
                                <div class="vr-cat-img-placeholder"><i class="bi bi-grid-3x3-gap"></i></div>
                            @endif
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- 4. REVIEWS SECTION WITH PRODUCT "SHOP NOW" (5 ON DESKTOP, 3 ON MOBILE, DISTINCT PRODUCTS) --}}
@if (isset($homepageReviews) && $homepageReviews->isNotEmpty())
<section class="vr-section vr-section-reviews">
    <div class="container">
        <div class="d-flex align-items-end justify-content-between mb-3 mb-md-4 vr-animate-in">
            <div>
                <h2 class="vr-section-title mb-1">Customer Reviews &amp; Stories</h2>
                <p class="vr-section-sub mb-0">Feedback from verified buyers</p>
            </div>
            <a href="{{ route('shop.index') }}" class="vr-link-more">Shop all products <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="vr-slider-wrapper position-relative">
            <button type="button" class="vr-slider-nav prev js-slider-prev" aria-label="Previous customer reviews">
                <i class="bi bi-chevron-left"></i>
            </button>
            <div class="vr-reviews-slider-track">
                @foreach ($homepageReviews as $rev)
                    @php
                        $revProduct = $rev->product;
                        $revThumb = $revProduct?->getPrimaryImage()?->image_path;
                        $revName = trim((string) ($rev->reviewer_name ?: 'Customer'));
                        $revParts = preg_split('/\s+/', $revName) ?: ['C'];
                        $revInitials = strtoupper(mb_substr($revParts[0], 0, 1) . (isset($revParts[1]) ? mb_substr($revParts[1], 0, 1) : ''));
                    @endphp
                    <div class="vr-review-card" style="cursor: pointer;" onclick="if (!event.target.closest('a, button')) { this.querySelector('.glightbox-review')?.click(); }">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white flex-shrink-0" style="width: 36px; height: 36px; background: var(--vr-green-dark); font-size: 0.78rem;">
                                    {{ $revInitials }}
                                </div>
                                <div class="min-w-0">
                                    <div class="vr-review-author text-truncate">{{ $revName }}</div>
                                    <div class="vr-review-verified">
                                        <i class="bi bi-patch-check-fill"></i> Verified Buyer
                                    </div>
                                </div>
                            </div>
                            <div class="vr-review-stars mb-2">
                                @for ($s = 1; $s <= 5; $s++)
                                    <i class="bi bi-star{{ $s <= (int) $rev->rating ? '-fill' : '' }}"></i>
                                @endfor
                            </div>
                            <div class="vr-review-comment">
                                &ldquo;{{ Str::limit($rev->comment, 200) }}&rdquo;
                            </div>
                            <a href="#vrFullReview{{ $rev->id }}"
                               class="glightbox-review d-inline-block mt-1 mb-2 small fw-bold text-decoration-none"
                               style="color: var(--vr-green-dark);"
                               data-gallery="home-reviews">Read more</a>
                        </div>

                        @if ($revProduct)
                            <div class="vr-review-product-box">
                                <a href="{{ route('product.show', $revProduct) }}" class="vr-review-prod-thumb-link">
                                    <img src="{{ $revThumb ? image_url($revThumb) : asset('images/placeholder.png') }}"
                                         alt="{{ $revProduct->name }}"
                                         class="vr-review-prod-thumb"
                                         loading="lazy">
                                </a>
                                <div class="vr-review-prod-details">
                                    <a href="{{ route('product.show', $revProduct) }}" class="vr-review-prod-title" title="{{ $revProduct->name }}">
                                        {{ $revProduct->name }}
                                    </a>
                                    <div class="vr-review-prod-price">
                                        {{ format_price($revProduct->selling_price) }}
                                    </div>
                                    <a href="{{ route('product.show', $revProduct) }}" class="vr-review-shop-btn" aria-label="Shop {{ $revProduct->name }}">
                                        Shop Now <i class="bi bi-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        @endif

                        {{-- Hidden full review card for GLightbox scroller --}}
                        <div id="vrFullReview{{ $rev->id }}" style="display: none;">
                            <div class="p-4 bg-white rounded-3 text-dark" style="max-width: 520px; margin: 0 auto;">
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white flex-shrink-0" style="width: 44px; height: 44px; background: #263D25; font-size: 0.9rem;">
                                        {{ $revInitials }}
                                    </div>
                                    <div>
                                        <div class="fw-bold">{{ $revName }}</div>
                                        <div class="small text-success fw-semibold"><i class="bi bi-patch-check-fill me-1"></i>Verified Buyer</div>
                                    </div>
                                    <div class="ms-auto small text-muted">{{ $rev->created_at?->format('d M Y') }}</div>
                                </div>
                                <div class="mb-2" style="color: #eab308;">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <i class="bi bi-star{{ $s <= (int) $rev->rating ? '-fill' : '' }}"></i>
                                    @endfor
                                </div>
                                @if ($rev->title)
                                    <div class="fw-semibold mb-1">{{ $rev->title }}</div>
                                @endif
                                <p class="text-muted mb-3" style="line-height: 1.6;">&ldquo;{{ $rev->comment }}&rdquo;</p>
                                @if ($revProduct)
                                    <div class="d-flex align-items-center justify-content-between gap-3 pt-3 border-top">
                                        <div class="d-flex align-items-center gap-2 min-w-0">
                                            <img src="{{ $revThumb ? image_url($revThumb) : asset('images/placeholder.png') }}" alt="{{ $revProduct->name }}" width="42" height="42" class="rounded flex-shrink-0" style="object-fit: cover;">
                                            <div class="min-w-0">
                                                <div class="small fw-semibold text-truncate">{{ $revProduct->name }}</div>
                                                <div class="small fw-bold" style="color: #263D25;">{{ format_price($revProduct->selling_price) }}</div>
                                            </div>
                                        </div>
                                        <a href="{{ route('product.show', $revProduct) }}" class="btn btn-vr btn-sm px-3 text-nowrap flex-shrink-0">Shop Now</a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <button type="button" class="vr-slider-nav next js-slider-next" aria-label="Next customer reviews">
                <i class="bi bi-chevron-right"></i>
            </button>
        </div>
    </div>
</section>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox@3.3.0/dist/css/glightbox.min.css">
<script src="https://cdn.jsdelivr.net/npm/glightbox@3.3.0/dist/js/glightbox.min.js" nonce="{{ $cspNonce }}"></script>
<script nonce="{{ $cspNonce }}">
document.addEventListener('DOMContentLoaded', function () {
    if (typeof GLightbox === 'function') {
        GLightbox({
            selector: '.glightbox-review',
            touchNavigation: true,
            loop: true
        });
    }
});
</script>
@endif

@if (isset($recentBlogs) && $recentBlogs->isNotEmpty())
    <section class="vr-section vr-section-journal py-5">
        <div class="container">
            <div class="d-flex align-items-end justify-content-between mb-4 vr-animate-in">
                <div>
                    <h2 class="vr-section-title mb-1">The {{ store_name() }} Journal</h2>
                    <p class="vr-section-sub mb-0">Practical guides, recipes, and everyday care tips</p>
                </div>
                <a href="{{ route('blog.index') }}" class="vr-link-more">
                    View all stories <i class="bi bi-arrow-right"></i>
                </a>
            </div>

            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-2 g-md-3 g-lg-3 vr-stagger vr-home-blogs-grid">
                @foreach ($recentBlogs as $post)
                    <div class="col {{ $loop->iteration > 2 ? 'd-none d-md-flex' : 'd-flex' }}">
                        <article class="vr-journal-card w-100">
                            <div class="vr-journal-card-img">
                                <a href="{{ route('blog.show', $post->slug) }}" class="d-block w-100 h-100" aria-label="{{ $post->title }}">
                                    @if ($post->featured_image)
                                        <img src="{{ image_url($post->featured_image) }}" alt="{{ $post->title }}" loading="lazy" width="300" height="180">
                                    @else
                                        <div class="w-100 h-100 d-flex align-items-center justify-content-center bg-light text-muted">
                                            <i class="ri-article-line fs-1 opacity-25"></i>
                                        </div>
                                    @endif
                                </a>
                                @if ($post->category)
                                    <a href="{{ route('blog.index', ['category' => $post->category->slug]) }}" class="vr-journal-card-cat text-decoration-none">
                                        {{ $post->category->name }}
                                    </a>
                                @endif
                            </div>

                            <div class="vr-journal-card-body">
                                <div class="vr-journal-card-meta">
                                    <span>{{ $post->published_at ? $post->published_at->format('M d, Y') : '' }}</span>
                                    <span>&middot;</span>
                                    <span><i class="ri-time-line me-1" aria-hidden="true"></i>{{ $post->readingTime() }} min read</span>
                                </div>

                                <a href="{{ route('blog.show', $post->slug) }}" class="text-decoration-none" title="{{ $post->title }}">
                                    <h3 class="vr-journal-card-title">{{ Str::limit($post->title, 50) }}</h3>
                                </a>

                                <p class="vr-journal-card-excerpt">
                                    {{ $post->excerpt ? Str::limit($post->excerpt, 75) : Str::limit(strip_tags($post->content), 75) }}
                                </p>

                                <div class="vr-journal-card-footer">
                                    <span class="vr-journal-card-author text-truncate" style="max-width: 110px;">By {{ $post->author_name }}</span>
                                    <a href="{{ route('blog.show', $post->slug) }}" class="vr-journal-card-link" aria-label="Read story: {{ $post->title }}">
                                        Read <i class="ri-arrow-right-line" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif

<section class="vr-section pt-0">
    <div class="container">
        <div class="vr-cta-band p-4 p-md-5 text-center vr-animate-in">
            <div class="cta-inner">
                <h2 class="vr-section-title mb-2">Stay updated with {{ store_name() }}</h2>
                <p class="vr-section-sub mx-auto mb-4" style="max-width:520px;">Get product launch updates, skincare guides and subscriber-only offers in your inbox.</p>
                <form class="mx-auto d-flex gap-2" style="max-width:460px;" action="{{ route('newsletter.subscribe') }}" method="POST" novalidate>
                    @csrf
                    <div class="flex-grow-1">
                        <label for="vrNewsletterEmail" class="visually-hidden">Your email address</label>
                        <input type="email" id="vrNewsletterEmail" name="email" class="form-control" placeholder="Your email address" aria-label="Your email address" autocomplete="email">
                        <div class="invalid-feedback"></div>
                    </div>
                    <button type="submit" class="btn btn-vr text-nowrap">
                        <i class="bi bi-send me-1" aria-hidden="true"></i>Subscribe
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script nonce="{{ $cspNonce }}">
(function () {
    // 0. Initialize horizontal carousels and sliders
    var sliderWrappers = document.querySelectorAll('.vr-slider-wrapper');
    sliderWrappers.forEach(function (wrapper) {
        var slider = wrapper.querySelector('.vr-product-slider, .vr-reels-carousel, .vr-reviews-slider-track');
        var prevBtn = wrapper.querySelector('.js-slider-prev');
        var nextBtn = wrapper.querySelector('.js-slider-next');

        if (!slider || !prevBtn || !nextBtn) return;

        function getCardStep() {
            var card = slider.querySelector('.vr-slider-item, .vr-reel-card, .vr-review-card');
            if (!card) return 320;
            var gap = 16;
            var width = card.offsetWidth;
            var multiplier = window.innerWidth >= 992 ? 2 : 1;
            return (width + gap) * multiplier;
        }

        prevBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (slider.scrollLeft <= 2) {
                slider.scrollTo({ left: Math.max(0, slider.scrollWidth - slider.clientWidth), behavior: 'smooth' });
            } else {
                slider.scrollBy({ left: -getCardStep(), behavior: 'smooth' });
            }
        });

        nextBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (slider.scrollLeft + slider.clientWidth >= slider.scrollWidth - 2) {
                slider.scrollTo({ left: 0, behavior: 'smooth' });
            } else {
                slider.scrollBy({ left: getCardStep(), behavior: 'smooth' });
            }
        });

        // Mouse Drag to Scroll for Desktop
        var isDown = false;
        var startX = 0;
        var scrollLeft = 0;
        var dragMoved = false;

        slider.addEventListener('mousedown', function (e) {
            if (e.target.closest('a, button, form, input, .vr-reel-act-btn')) return;
            isDown = true;
            dragMoved = false;
            startX = e.pageX - slider.offsetLeft;
            scrollLeft = slider.scrollLeft;
        });

        window.addEventListener('mouseup', function () {
            if (isDown) {
                isDown = false;
                slider.style.cursor = '';
                setTimeout(function () { dragMoved = false; }, 80);
            }
        });

        slider.addEventListener('mousemove', function (e) {
            if (!isDown) return;
            var x = e.pageX - slider.offsetLeft;
            var walk = (x - startX);
            if (Math.abs(walk) > 6) {
                dragMoved = true;
                slider.style.cursor = 'grabbing';
                e.preventDefault();
                slider.scrollLeft = scrollLeft - (walk * 1.3);
            }
        });

        function updateArrows() {
            var items = slider.querySelectorAll('.vr-slider-item, .vr-reel-card, .vr-review-card');
            var maxScroll = slider.scrollWidth - slider.clientWidth;
            var desktopSlots = slider.classList.contains('vr-product-slider') ? 4 : 5;
            var canScroll = maxScroll > 8 || items.length > desktopSlots;

            if (!canScroll) {
                prevBtn.style.opacity = '0';
                prevBtn.style.pointerEvents = 'none';
                nextBtn.style.opacity = '0';
                nextBtn.style.pointerEvents = 'none';
                return;
            }

            // Prev button visibility
            if (slider.scrollLeft <= 8) {
                prevBtn.style.opacity = '0';
                prevBtn.style.pointerEvents = 'none';
            } else {
                prevBtn.style.opacity = '1';
                prevBtn.style.pointerEvents = 'auto';
            }

            // Next button visibility
            if (slider.scrollLeft >= maxScroll - 8) {
                nextBtn.style.opacity = '0';
                nextBtn.style.pointerEvents = 'none';
            } else {
                nextBtn.style.opacity = '1';
                nextBtn.style.pointerEvents = 'auto';
            }
        }

        slider.addEventListener('scroll', updateArrows, { passive: true });
        window.addEventListener('resize', updateArrows, { passive: true });
        window.addEventListener('load', updateArrows);
        [100, 300, 700, 1500].forEach(function (ms) {
            setTimeout(updateArrows, ms);
        });
        updateArrows();
    });

    var carousel = document.getElementById('vrReelsCarousel');
    var modal = document.getElementById('vrReelModal');
    var backdrop = document.getElementById('vrReelModalBackdrop');
    var closeBtn = document.getElementById('vrReelCloseBtn');
    var video = document.getElementById('vrReelVideo');
    var playOverlay = document.getElementById('vrReelPlayOverlay');
    var soundBtn = document.getElementById('vrModalSoundBtn');
    var fullscreenBtn = document.getElementById('vrModalFullscreenBtn');
    var progressFill = document.getElementById('vrReelProgressFill');
    var modalPrevBtn = document.getElementById('vrModalPrevBtn');
    var modalNextBtn = document.getElementById('vrModalNextBtn');
    var toast = document.getElementById('vrReelToast');
    var csrfToken = '{{ csrf_token() }}';

    // Modal Rail Elements
    var modalViews = document.getElementById('vrModalViewsText');
    var modalLikeBtn = document.getElementById('vrModalLikeBtn');
    var modalLikeIcon = document.getElementById('vrModalLikeIcon');
    var modalLikesCount = document.getElementById('vrModalLikesCount');
    var modalShareBtn = document.getElementById('vrModalShareBtn');
    var modalSharesCount = document.getElementById('vrModalSharesCount');
    var modalCartIconBtn = document.getElementById('vrModalCartIconBtn');

    // Product Drawer Elements
    var drawer = document.getElementById('vrModalProductDrawer');
    var drawerImg = document.getElementById('vrModalProductImg');
    var drawerName = document.getElementById('vrModalProductName');
    var drawerPrice = document.getElementById('vrModalProductPrice');
    var drawerMrp = document.getElementById('vrModalProductMrp');
    var drawerExtLink = document.getElementById('vrModalProductExtLink');
    var cartForm = document.getElementById('vrModalCartForm');
    var buyBtn = document.getElementById('vrModalBuyBtn');

    if (!carousel) return;

    // 1. Ensure all inline videos in the carousel play muted simultaneously
    var inlineVideos = carousel.querySelectorAll('.vr-reel-inline-video');
    inlineVideos.forEach(function (v) {
        if (v.tagName === 'VIDEO') {
            v.muted = true;
            v.play().catch(function () {});
        }
    });

    var cards = Array.from(carousel.querySelectorAll('.vr-reel-card'));
    var currentIndex = 0;

    function showToast(msg) {
        if (!toast) return;
        toast.textContent = msg;
        toast.classList.remove('d-none');
        setTimeout(function () {
            toast.classList.add('d-none');
        }, 2500);
    }

    function isReelLiked(id) {
        return localStorage.getItem('vanriti_reel_liked_' + id) === '1';
    }

    function setReelLiked(id) {
        localStorage.setItem('vanriti_reel_liked_' + id, '1');
    }

    function updateSoundIcon(isMuted) {
        if (!soundBtn) return;
        soundBtn.innerHTML = isMuted ? '<i class="bi bi-volume-mute-fill"></i>' : '<i class="bi bi-volume-up-fill"></i>';
    }

    function loadReel(index) {
        if (index < 0 || index >= cards.length) return;
        currentIndex = index;
        var card = cards[index];

        var viewUrl = card.getAttribute('data-view-url');
        if (viewUrl) {
            fetch(viewUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            }).then(function (r) { return r.json(); })
              .then(function (data) {
                  if (data && data.success && data.views) {
                      card.setAttribute('data-views', data.views);
                      var pill = card.querySelector('.vr-reel-views-pill');
                      if (pill) pill.textContent = data.views + ' Views';
                      if (cards[currentIndex] === card && viewsText) {
                          viewsText.textContent = data.views;
                      }
                  }
              }).catch(function () {});
        }

        var reelId = card.getAttribute('data-id');
        var videoSrc = card.getAttribute('data-video');
        var instaUrl = card.getAttribute('data-instagram') || '#';
        var poster = card.getAttribute('data-poster') || '';
        var views = card.getAttribute('data-views') || '18.3K';
        var likes = parseInt(card.getAttribute('data-likes'), 10) || 0;
        var shares = parseInt(card.getAttribute('data-shares'), 10) || 0;
        var hasProduct = card.getAttribute('data-has-product') === 'true';

        progressFill.style.width = '0%';
        modalViews.textContent = views;
        modalLikesCount.textContent = likes;
        modalSharesCount.textContent = shares;

        // Check liked state
        if (isReelLiked(reelId)) {
            modalLikeIcon.className = 'bi bi-heart-fill text-danger fs-5';
            modalLikeBtn.classList.add('liked');
        } else {
            modalLikeIcon.className = 'bi bi-heart fs-5';
            modalLikeBtn.classList.remove('liked');
        }

        if (videoSrc) {
            video.classList.remove('d-none');
            video.poster = poster;
            video.src = videoSrc;
            video.muted = false; // Play with sound by default when clicked!
            updateSoundIcon(false);

            var playPromise = video.play();
            if (playPromise !== undefined) {
                playPromise.then(function () {
                    playOverlay.classList.add('d-none');
                }).catch(function () {
                    // If browser blocked unmuted autoplay, mute and resume
                    video.muted = true;
                    updateSoundIcon(true);
                    video.play().catch(function () {});
                });
            }
        } else {
            video.pause();
            video.src = '';
            video.poster = poster;
            playOverlay.classList.remove('d-none');
        }

        if (hasProduct) {
            drawer.classList.remove('d-none');
            drawerImg.src = card.getAttribute('data-product-img') || '';
            drawerName.textContent = card.getAttribute('data-product-name') || '';
            drawerPrice.textContent = card.getAttribute('data-product-price') || '';
            var mrp = card.getAttribute('data-product-mrp');
            if (mrp) {
                drawerMrp.textContent = mrp;
                drawerMrp.classList.remove('d-none');
            } else {
                drawerMrp.classList.add('d-none');
            }
            if (drawerExtLink) drawerExtLink.href = card.getAttribute('data-product-url') || '#';
            cartForm.action = card.getAttribute('data-add-url') || '';
        } else {
            drawer.classList.add('d-none');
        }

        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        modal.classList.remove('active');
        document.body.style.overflow = '';
        if (video) {
            video.pause();
            video.src = '';
        }
        progressFill.style.width = '0%';
    }

    // Card Trigger (click on video box opens modal)
    cards.forEach(function (card) {
        card.addEventListener('click', function (e) {
            // If clicked on like or share button, product link, buy now, form, don't open modal
            if (e.target.closest('.vr-reel-act-btn, .vr-reel-card-product, a, button, form, input')) return;
            var idx = parseInt(card.getAttribute('data-index'), 10) || 0;
            loadReel(idx);
        });

        // Inline Card Like Button
        var cardLikeBtn = card.querySelector('.js-card-like-btn');
        if (cardLikeBtn) {
            var reelId = card.getAttribute('data-id');
            if (isReelLiked(reelId)) {
                cardLikeBtn.classList.add('liked');
                cardLikeBtn.innerHTML = '<i class="bi bi-heart-fill"></i>';
            }
            cardLikeBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                handleLike(card);
            });
        }

        // Inline Card Share Button
        var cardShareBtn = card.querySelector('.js-card-share-btn');
        if (cardShareBtn) {
            cardShareBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                handleShare(card);
            });
        }
    });

    function handleLike(card) {
        var reelId = card.getAttribute('data-id');
        var likeUrl = card.getAttribute('data-like-url');
        var currentLikes = parseInt(card.getAttribute('data-likes'), 10) || 0;

        if (isReelLiked(reelId)) {
            showToast('You already liked this ritual!');
            return;
        }

        setReelLiked(reelId);
        var newLikes = currentLikes + 1;
        card.setAttribute('data-likes', newLikes);

        // Update card button
        var cardBtn = card.querySelector('.js-card-like-btn');
        if (cardBtn) {
            cardBtn.classList.add('liked');
            cardBtn.innerHTML = '<i class="bi bi-heart-fill"></i>';
        }

        // Update modal if currently viewing this reel
        if (currentIndex === parseInt(card.getAttribute('data-index'), 10)) {
            modalLikesCount.textContent = newLikes;
            modalLikeIcon.className = 'bi bi-heart-fill text-danger fs-5';
            modalLikeBtn.classList.add('liked');
        }

        // Send to server
        if (likeUrl) {
            fetch(likeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            }).catch(function () {});
        }
    }

    function handleShare(card) {
        var reelId = card.getAttribute('data-id');
        var shareUrl = card.getAttribute('data-share-url');
        var targetLink = card.getAttribute('data-instagram') || card.getAttribute('data-product-url') || window.location.href;
        var reelTitle = card.getAttribute('data-title') || 'Vanriti Ayurvedic Care';

        var currentShares = parseInt(card.getAttribute('data-shares'), 10) || 0;
        var newShares = currentShares + 1;
        card.setAttribute('data-shares', newShares);

        if (currentIndex === parseInt(card.getAttribute('data-index'), 10)) {
            modalSharesCount.textContent = newShares;
        }

        // Ping share endpoint
        if (shareUrl) {
            fetch(shareUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            }).catch(function () {});
        }

        if (navigator.share) {
            navigator.share({
                title: reelTitle,
                text: 'Check out this Ayurvedic ritual on Vanriti!',
                url: targetLink
            }).catch(function () {});
        } else if (navigator.clipboard) {
            navigator.clipboard.writeText(targetLink).then(function () {
                showToast('Link copied to clipboard!');
            }).catch(function () {
                showToast('Link: ' + targetLink);
            });
        } else {
            showToast('Link: ' + targetLink);
        }
    }

    // Modal Action Buttons
    if (modalLikeBtn) {
        modalLikeBtn.addEventListener('click', function () {
            handleLike(cards[currentIndex]);
        });
    }

    if (modalShareBtn) {
        modalShareBtn.addEventListener('click', function () {
            handleShare(cards[currentIndex]);
        });
    }

    if (modalCartIconBtn && buyBtn) {
        modalCartIconBtn.addEventListener('click', function () {
            buyBtn.click();
        });
    }

    if (soundBtn) {
        soundBtn.addEventListener('click', function () {
            if (!video) return;
            video.muted = !video.muted;
            updateSoundIcon(video.muted);
        });
    }

    if (fullscreenBtn) {
        fullscreenBtn.addEventListener('click', function () {
            var dialog = document.getElementById('vrModalDialog');
            if (!dialog) return;
            if (!document.fullscreenElement) {
                if (dialog.requestFullscreen) dialog.requestFullscreen();
                else if (dialog.webkitRequestFullscreen) dialog.webkitRequestFullscreen();
            } else {
                if (document.exitFullscreen) document.exitFullscreen();
            }
        });
    }

    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (backdrop) backdrop.addEventListener('click', closeModal);

    if (video) {
        video.addEventListener('timeupdate', function () {
            if (video.duration) {
                var pct = (video.currentTime / video.duration) * 100;
                progressFill.style.width = pct + '%';
            }
        });

        video.addEventListener('click', function () {
            if (video.paused) {
                video.play();
                playOverlay.classList.add('d-none');
            } else {
                video.pause();
                playOverlay.classList.remove('d-none');
            }
        });
    }

    if (modalPrevBtn) {
        modalPrevBtn.addEventListener('click', function () {
            if (currentIndex > 0) {
                loadReel(currentIndex - 1);
            } else {
                loadReel(cards.length - 1);
            }
        });
    }

    if (modalNextBtn) {
        modalNextBtn.addEventListener('click', function () {
            if (currentIndex < cards.length - 1) {
                loadReel(currentIndex + 1);
            } else {
                loadReel(0);
            }
        });
    }

    // Touch swipe support for switching reels in modal
    var touchStartX = 0;
    var dialog = document.getElementById('vrModalDialog');
    if (dialog) {
        dialog.addEventListener('touchstart', function (e) {
            touchStartX = e.changedTouches[0].clientX;
        }, { passive: true });
        dialog.addEventListener('touchend', function (e) {
            var touchEndX = e.changedTouches[0].clientX;
            var diff = touchEndX - touchStartX;
            if (diff < -50) {
                if (modalNextBtn) modalNextBtn.click();
            } else if (diff > 50) {
                if (modalPrevBtn) modalPrevBtn.click();
            }
        }, { passive: true });
    }

    document.addEventListener('keydown', function (e) {
        if (!modal.classList.contains('active')) return;
        if (e.key === 'Escape') closeModal();
        if (e.key === 'ArrowRight' && modalNextBtn) modalNextBtn.click();
        if (e.key === 'ArrowLeft' && modalPrevBtn) modalPrevBtn.click();
    });
})();
</script>
@endpush

@endsection