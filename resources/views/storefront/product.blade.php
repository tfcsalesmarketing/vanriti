@extends('storefront.layouts.app')

@section('title', (string) ($product->meta_title ?: $product->name))
@section('meta_description', (string) ($product->meta_description ?: $product->short_description ?: setting('meta_description', '')))
@section('meta_keywords', (string) ($product->meta_keywords ?: setting('meta_keywords', '')))
@section('og_title', (string) ($product->meta_title ?: $product->name))
@section('og_description', (string) ($product->meta_description ?: $product->short_description ?: setting('meta_description', '')))
@section('og_type', 'product')
@section('og_image', $product->getPrimaryImage()
    ? image_url($product->getPrimaryImage()?->image_path, 'favicon.ico')
    : image_url(null, 'favicon.ico'))
@section('og_image_alt', $product->name)
@section('canonical', route('product.show', $product))

@section('content')

@php
    $img = $product->getPrimaryImage()?->image_path;
    $gallery = $product->images;
    $videoSrc = $product->videoSrc();
    $videoProvider = $product->videoProvider();
    $videoEmbedId = $product->videoEmbedId();
    $videoIsOnlyItem = false;
    $galleryItems = $gallery->map(function ($image) {
        return [
            'kind' => 'image',
            'path' => $image->image_path,
            'url' => image_url($image->image_path),
            'alt' => $image->alt_text ?: null,
        ];
    })->values();

    if ($videoSrc) {
        $videoItem = [
            'kind' => 'video',
            'url' => $videoSrc,
            'provider' => $videoProvider,
            'embed_id' => $videoEmbedId,
            'poster' => $img ? image_url($img) : null,
        ];
        if ($galleryItems->isNotEmpty()) {
            $galleryItems = $galleryItems->slice(0, 1)->push($videoItem)->concat($galleryItems->slice(1))->values();
        } elseif ($img) {
            $galleryItems = collect([[
                'kind' => 'image',
                'path' => $img,
                'url' => image_url($img),
                'alt' => null,
            ], $videoItem]);
        } else {
            $galleryItems = collect([$videoItem]);
            $videoIsOnlyItem = true;
        }
    } elseif ($galleryItems->isEmpty() && $img) {
        $galleryItems = collect([[
            'kind' => 'image',
            'path' => $img,
            'url' => image_url($img),
            'alt' => null,
        ]]);
    }
    $available = $product->getAvailableStock();
    $out = $available <= 0;
    $low = ! $out && $product->isLowStock();
    $category = $product->categories->first();
    $reviews = $product->reviews;
    $reviewCount = $reviews->count();
    $reviewAvg = $reviewCount ? round((float) $reviews->avg('rating'), 1) : 0;
    $discount = $product->discountPercent();
    $wishlistService = app(App\Services\WishlistService::class);
    $liked = $wishlistService->has($product);
    $firstInStockVariant = $product->activeVariants->first(fn ($v) => (int) $v->stock > 0);
    $viewItemPayload = app(App\Services\Analytics\EcommerceDataService::class)->viewItem($product, $firstInStockVariant, 1);
    app(App\Services\Analytics\AnalyticsEventRecorder::class)->viewItem($product, $firstInStockVariant);

    $cartLinesByVariant = [];
    foreach (app(App\Services\CartService::class)->items() as $_line) {
        if ((int) $_line->product_id !== (int) $product->id) {
            continue;
        }
        $cartLinesByVariant[$_line->product_variant_id ? (string) $_line->product_variant_id : '__default__'] = [
            'id' => $_line->id,
            'qty' => (int) $_line->quantity,
        ];
    }
    $_pdpKey = $firstInStockVariant ? (string) $firstInStockVariant->id : '__default__';
    $_pdpLine = $cartLinesByVariant[$_pdpKey] ?? null;
    $_pdpInCart = (bool) $_pdpLine;
@endphp

<div class="container py-4">
    <nav class="vr-breadcrumb mb-4" aria-label="breadcrumb">
        <ol class="breadcrumb mb-0 flex-nowrap flex-lg-wrap overflow-hidden">
            <li class="breadcrumb-item flex-shrink-0"><a href="{{ route('home') }}">Home</a></li>
            @if ($category)
                <li class="breadcrumb-item flex-shrink-0"><a href="{{ route('shop.category', $category->slug) }}">{{ $category->name }}</a></li>
            @endif
            <li class="breadcrumb-item active text-truncate" aria-current="page" title="{{ $product->name }}">
                <span class="d-none d-lg-inline">{{ $product->name }}</span>
                <span class="d-inline d-lg-none">{{ \Illuminate\Support\Str::words($product->name, 3, '...') }}</span>
            </li>
        </ol>
    </nav>

    <div class="row g-4 g-lg-5">
        <div class="col-lg-5">
            <div class="d-flex gap-3 align-items-stretch position-relative" id="vrGalleryColumn" style="margin-bottom: 10px; z-index: 50;">
                <style>
                    #vrThumbUp, #vrThumbDown { display: none !important; }
                    #vrThumbColWrap { height: auto !important; }
                    #vrThumbsTrack { height: auto !important; max-height: none !important; overflow: visible !important; }
                    #vrThumbsTrack .vr-gallery-thumb { flex: 0 0 82px !important; width: 82px !important; height: 82px !important; aspect-ratio: 1 / 1 !important; border-radius: 10px; }
                    #vrThumbsTrack .vr-gallery-thumb img { width: 100% !important; height: 100% !important; object-fit: contain !important; }
                </style>
                <div class="d-none d-lg-flex flex-column align-items-center justify-content-between" id="vrThumbColWrap" style="flex: 0 0 auto; width: 82px;">
                    <button type="button" class="btn btn-sm d-flex align-items-center justify-content-center mb-1 p-0" id="vrThumbUp" aria-label="Scroll thumbnails up" style="width:32px;height:32px;background:#263D25;color:#ffffff;border-radius:6px;border:0;">
                        <i class="bi bi-chevron-up"></i>
                    </button>
                    <div class="d-flex flex-column gap-2 vr-gallery-thumbs-vertical w-100" id="vrThumbsTrack"
                         style="height: 360px; max-height: 360px; overflow-y: auto !important; scrollbar-width: none; scroll-snap-type: y mandatory;">
                    @foreach ($galleryItems as $index => $item)
                        @if ($item['kind'] === 'video')
                            <div class="vr-gallery-thumb vr-gallery-thumb-video {{ $index === 0 ? 'active' : '' }}" data-gallery-index="{{ $index }}" data-video data-video-url="{{ $item['url'] }}" data-video-provider="{{ $item['provider'] }}" data-video-embed-id="{{ $item['embed_id'] }}" role="button" aria-label="Play product video" style="scroll-snap-align: start; width: 100%; aspect-ratio: 1/1; display: flex; align-items: center; justify-content: center; background: #ffffff;">
                                @if ($item['poster'])
                                    <img src="{{ $item['poster'] }}" alt="{{ $product->name }} video" class="img-fluid" style="max-width: 100%; max-height: 100%; width: auto; height: auto; object-fit: contain; padding: 0;">
                                @else
                                    <span class="d-flex align-items-center justify-content-center h-100 w-100" style="aspect-ratio:1/1;background:#f7f4ea;"><i class="bi bi-play-circle fs-4"></i></span>
                                @endif
                                <span class="vr-gallery-thumb-play"><i class="bi bi-play-fill"></i></span>
                            </div>
                        @else
                            <div class="vr-gallery-thumb {{ $index === 0 ? 'active' : '' }}" data-gallery-index="{{ $index }}" data-image="{{ $item['url'] }}" style="scroll-snap-align: start; width: 100%; aspect-ratio: 1/1; display: flex; align-items: center; justify-content: center; background: #ffffff;">
                                <img src="{{ $item['url'] }}" alt="{{ $item['alt'] ?: $product->name }}" class="img-fluid" style="max-width: 100%; max-height: 100%; width: auto; height: auto; object-fit: contain; padding: 0;">
                            </div>
                        @endif
                    @endforeach
                    </div>
                    <button type="button" class="btn btn-sm d-flex align-items-center justify-content-center mt-1 p-0" id="vrThumbDown" aria-label="Scroll thumbnails down" style="width:32px;height:32px;background:#263D25;color:#ffffff;border-radius:6px;border:0;">
                        <i class="bi bi-chevron-down"></i>
                    </button>
                </div>
                <script nonce="{{ $cspNonce ?? '' }}">
                    (function() {
                        const track = document.getElementById('vrThumbsTrack');
                        const up = document.getElementById('vrThumbUp');
                        const down = document.getElementById('vrThumbDown');
                        const mainBox = document.getElementById('vrZoomContainer');
                        const colWrap = document.getElementById('vrThumbColWrap');
                        function syncThumbHeight() {
                            if (track && colWrap && mainBox && mainBox.offsetHeight > 0) {
                                colWrap.style.height = mainBox.offsetHeight + 'px';
                                const h = Math.max(180, mainBox.offsetHeight - 72);
                                track.style.height = h + 'px';
                                track.style.maxHeight = h + 'px';
                            }
                        }
                        if (track) {
                            syncThumbHeight();
                            window.addEventListener('resize', syncThumbHeight);
                            let animating = false;
                            if (up) up.addEventListener('click', () => {
                                const items = track.querySelectorAll('.vr-gallery-thumb');
                                if (items.length <= 4 || animating) return;
                                animating = true;
                                track.insertBefore(items[items.length - 1], items[0]);
                                track.querySelectorAll('.vr-gallery-thumb').forEach(el => {
                                    el.style.transition = 'none';
                                    el.style.transform = 'translateY(-90px)';
                                });
                                requestAnimationFrame(() => requestAnimationFrame(() => {
                                    track.querySelectorAll('.vr-gallery-thumb').forEach(el => {
                                        el.style.transition = '';
                                        el.style.transform = 'translateY(0)';
                                    });
                                    setTimeout(() => { animating = false; }, 290);
                                }));
                            });
                            if (down) down.addEventListener('click', () => {
                                const items = track.querySelectorAll('.vr-gallery-thumb');
                                if (items.length <= 4 || animating) return;
                                animating = true;
                                items.forEach(el => { el.style.transform = 'translateY(-90px)'; });
                                setTimeout(() => {
                                    track.appendChild(items[0]);
                                    track.querySelectorAll('.vr-gallery-thumb').forEach(el => {
                                        el.style.transition = 'none';
                                        el.style.transform = 'translateY(0)';
                                    });
                                    requestAnimationFrame(() => {
                                        track.querySelectorAll('.vr-gallery-thumb').forEach(el => { el.style.transition = ''; });
                                        animating = false;
                                    });
                                }, 280);
                            });
                        }
                    })();
                </script>

                <div class="vr-zoom-container flex-grow-1 position-relative" id="vrZoomContainer" style="width: 100%; aspect-ratio: 1 / 1; max-height: 560px; overflow: visible;">
                    <div id="vrMainImageWrap" class="vr-zoom d-block position-relative {{ $videoIsOnlyItem ? 'd-none' : '' }}" style="width: 100%; height: 100%;">
                        @if ($img)
                            <a href="#" class="d-flex align-items-center justify-content-center h-100 w-100 position-relative" role="button" aria-label="Zoom product image" data-vr-lightbox-open style="overflow: hidden; border-radius: var(--vr-radius); background: #ffffff;">
                                <img id="vrMainImage" src="{{ image_url($img) }}" alt="{{ $product->name }}" class="img-fluid rounded-3 vr-zoom-image" style="max-width: 100%; max-height: 100%; width: auto; height: auto; object-fit: contain; padding: 0;" fetchpriority="high">
                                <span class="vr-main-zoom-badge" aria-hidden="true"><i class="bi bi-arrows-fullscreen"></i></span>
                            </a>
                        @else
                            <a href="#" class="d-flex align-items-center justify-content-center h-100 w-100 position-relative" role="button" aria-label="Zoom product image" data-vr-lightbox-open style="overflow: hidden; border-radius: var(--vr-radius); background: #ffffff;">
                                <div id="vrMainImage" class="bg-light rounded-3 d-flex align-items-center justify-content-center w-100 h-100">
                                    <i class="bi bi-image text-secondary display-4"></i>
                                </div>
                            </a>
                        @endif
                    </div>

                    @if ($videoSrc)
                        <div id="vrStageVideo" class="vr-pdp-video {{ $videoIsOnlyItem ? '' : 'd-none' }} h-100"
                             data-video-url="{{ $videoSrc }}"
                             data-video-provider="{{ $videoProvider }}"
                             data-video-embed-id="{{ $videoEmbedId }}"
                             @if ($img) data-video-poster="{{ image_url($img) }}" @endif>
                            @if ($videoProvider && $videoEmbedId)
                                <div id="vrPdpVideo" class="vr-pdp-video-embed h-100" data-plyr-provider="{{ $videoProvider }}" data-plyr-embed-id="{{ $videoEmbedId }}" @if ($img) data-poster="{{ image_url($img) }}" @endif></div>
                            @else
                                <video id="vrPdpVideo" class="vr-pdp-video-el w-100 h-100" playsinline controls preload="metadata" @if ($img) poster="{{ image_url($img) }}" @endif>
                                    <source src="{{ $videoSrc }}" type="{{ video_mime($videoSrc) }}">
                                    Your browser does not support the video tag.
                                </video>
                            @endif
                        </div>
                    @endif

                    <div class="vr-zoom-lens" id="vrZoomLens"></div>
                    <div class="vr-zoom-result" id="vrZoomResult"></div>

                    @if ($galleryItems->count() > 1)
                        <style>
                            .vr-mob-slider-btn {
                                position: absolute;
                                top: 50%;
                                transform: translateY(-50%);
                                z-index: 8;
                                width: 36px;
                                height: 36px;
                                border-radius: 50%;
                                border: 1px solid rgba(28, 60, 36, 0.14);
                                background: rgba(255, 255, 255, 0.9);
                                color: #1c3c24;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                box-shadow: 0 3px 10px rgba(0, 0, 0, 0.14);
                                backdrop-filter: blur(4px);
                                padding: 0;
                                transition: background 0.15s ease, transform 0.15s ease;
                            }
                            .vr-mob-slider-btn:active {
                                transform: translateY(-50%) scale(0.92);
                                background: #ffffff;
                            }
                            .vr-mob-slider-prev { left: 10px; }
                            .vr-mob-slider-next { right: 10px; }
                            .vr-mob-slider-dots {
                                position: absolute;
                                left: 50%;
                                bottom: 12px;
                                transform: translateX(-50%);
                                z-index: 8;
                                display: flex;
                                align-items: center;
                                gap: 6px;
                                padding: 5px 10px;
                                border-radius: 999px;
                                background: rgba(28, 60, 36, 0.48);
                                backdrop-filter: blur(4px);
                            }
                            .vr-mob-slider-dot {
                                width: 7px;
                                height: 7px;
                                border-radius: 999px;
                                border: 0;
                                padding: 0;
                                background: rgba(255, 255, 255, 0.55);
                                transition: width 0.2s ease, background 0.2s ease;
                            }
                            .vr-mob-slider-dot.active {
                                width: 20px;
                                background: #ffffff;
                            }
                        </style>
                        <button type="button" class="vr-mob-slider-btn vr-mob-slider-prev d-lg-none" aria-label="Previous image">
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        <button type="button" class="vr-mob-slider-btn vr-mob-slider-next d-lg-none" aria-label="Next image">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                        <div class="vr-mob-slider-dots d-lg-none" role="tablist" aria-label="Product images">
                            @foreach ($galleryItems as $index => $item)
                                <button type="button"
                                        class="vr-mob-slider-dot {{ $index === 0 ? 'active' : '' }}"
                                        data-gallery-index="{{ $index }}"
                                        aria-label="Go to {{ $item['kind'] === 'video' ? 'video' : 'image ' . ($index + 1) }}"></button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-7 position-relative">
            <div class="d-flex flex-column align-items-center gap-2 position-absolute top-0 end-0" style="z-index: 2;">
                @include('storefront.partials.share', ['product' => $product])
                <form method="POST" action="{{ route('wishlist.toggle', $product) }}" class="m-0 js-wishlist-form">
                    @csrf
                    <button type="submit"
                            class="vr-wish-btn vr-pdp-wish-btn {{ $liked ? 'liked' : '' }}"
                            title="{{ $liked ? 'Remove from wishlist' : 'Add to wishlist' }}"
                            aria-label="{{ $liked ? 'Remove from wishlist' : 'Add to wishlist' }}">
                        <i class="bi {{ $liked ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
            @if ($category)
                <a href="{{ route('shop.category', $category->slug) }}" class="cat-name text-uppercase text-decoration-none d-inline-block mb-1 pe-5">{{ $category->name }}</a>
            @endif
            <h1 class="h4 fw-bold mb-1 pe-5" style="font-size: 1.35rem; line-height: 1.3;">{{ $product->name }}</h1>

            @php
                $boughtLast30 = (int) ($product->bought_last_30_days ?? 0);
            @endphp
            @if ($reviewCount > 0 || $boughtLast30 > 0)
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    @if ($reviewCount > 0)
                        <a href="#vrCustomerReviews" class="rating-stars small d-inline-flex align-items-center text-decoration-none" style="cursor: pointer;">
                            @for ($i = 1; $i <= 5; $i++)
                                <i class="bi bi-star{{ $i <= (int) round($reviewAvg) ? '-fill filled' : '' }}"></i>
                            @endfor
                            <span class="text-muted ms-1">{{ $reviewAvg }} · {{ $reviewCount }} review{{ $reviewCount === 1 ? '' : 's' }}</span>
                        </a>
                    @endif
                    @if ($boughtLast30 > 0)
                        @if ($reviewCount > 0)
                            <span class="text-muted opacity-50 small" aria-hidden="true">|</span>
                        @endif
                        <span class="vr-pdp-bought-badge">
                            <i class="bi bi-fire" aria-hidden="true"></i>
                            <span><strong>{{ number_format($boughtLast30) }}+</strong> bought in last 30 days</span>
                        </span>
                    @endif
                </div>
                @if ($boughtLast30 > 0)
                    <style>
                        .vr-pdp-bought-badge {
                            display: inline-flex;
                            align-items: center;
                            gap: 5px;
                            padding: 3px 10px;
                            border-radius: 999px;
                            background: #ecfdf5;
                            border: 1px solid #bbf7d0;
                            color: #166534;
                            font-size: 0.78rem;
                            line-height: 1.25;
                            white-space: nowrap;
                        }
                        .vr-pdp-bought-badge i {
                            color: #ea580c;
                            font-size: 0.86rem;
                        }
                    </style>
                @endif
            @endif

            <div class="vr-price mb-3">
                <span class="now fs-3" id="vrNowPrice">{{ format_price($product->selling_price) }}</span>
                <span class="mrp fs-6" id="vrMrpPrice" @if ($product->mrp <= $product->selling_price) style="display:none;" @endif>{{ format_price($product->mrp) }}</span>
                @if ($discount > 0)
                    <span class="small fw-bold" style="color:var(--vr-green);" id="vrDiscPct">{{ (int) round($discount) }}% OFF</span>
                @endif
            </div>

            @if ($product->short_description)
                <p class="text-muted mb-3">{{ $product->short_description }}</p>
            @endif

            @php
                $productProblems = $product->problems()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get();
                $productIngredients = $product->ingredients()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get();
            @endphp
            @if($productProblems->isNotEmpty())
                <style>
                    .vr-pdp-prob-wrap { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
                    .vr-pdp-prob-pill {
                        display: inline-flex;
                        align-items: center;
                        gap: 6px;
                        padding: 4px 12px 4px 5px;
                        border-radius: 999px;
                        background: #f4f7f2;
                        border: 1px solid #d5e1d1;
                        color: #1e351e;
                        font-size: 0.78rem;
                        font-weight: 600;
                        line-height: 1.2;
                        cursor: default;
                        user-select: none;
                    }
                    .vr-pdp-prob-pill.no-img { padding-left: 12px; }
                    .vr-pdp-prob-pill img {
                        width: 22px;
                        height: 22px;
                        border-radius: 50%;
                        object-fit: cover;
                        border: 1px solid #c9d8c4;
                        flex-shrink: 0;
                    }
                </style>
                <div class="mb-3" id="vrPdpProblems">
                    <div class="small fw-semibold text-muted mb-2">Helps With:</div>
                    <div class="vr-pdp-prob-wrap">
                        @foreach($productProblems as $prob)
                            <span class="vr-pdp-prob-pill {{ $prob->image ? '' : 'no-img' }}" @if($prob->subtitle) title="{{ $prob->subtitle }}" @endif>
                                @if($prob->image)
                                    <img src="{{ image_url($prob->image) }}" alt="{{ $prob->name }}" loading="lazy">
                                @endif
                                <span>{{ $prob->name }}</span>
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif
            @if($productIngredients->isNotEmpty())
                <style>
                    .vr-pdp-ing-track { display: flex; gap: 14px; overflow-x: auto; padding: 4px 2px 8px; scrollbar-width: none; }
                    .vr-pdp-ing-track::-webkit-scrollbar { display: none; }
                    .vr-pdp-ing-item { flex: 0 0 auto; width: 82px; text-align: center; text-decoration: none; color: #1f2937; cursor: default; user-select: none; }
                    .vr-pdp-ing-circle { width: 66px; height: 66px; margin: 0 auto 6px; border-radius: 50%; overflow: hidden; border: 2px solid #e5e2dc; background: #faf8f4; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
                    .vr-pdp-ing-circle img { width: 100%; height: 100%; object-fit: cover; display: block; }
                    .vr-pdp-ing-name { font-size: 0.78rem; font-weight: 600; line-height: 1.2; }
                </style>
                <div class="mb-3" id="vrPdpIngredients">
                    <div class="small fw-semibold text-muted mb-2">Made with these pure ingredients:</div>
                    <div class="vr-pdp-ing-track">
                        @foreach($productIngredients as $ing)
                            <div class="vr-pdp-ing-item">
                                <div class="vr-pdp-ing-circle">
                                    @if($ing->image)
                                        <img src="{{ image_url($ing->image) }}" alt="{{ $ing->name }}" loading="lazy">
                                    @endif
                                </div>
                                <div class="vr-pdp-ing-name">{{ $ing->name }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('cart.add', $product) }}" id="addToCartForm" class="js-add-to-cart-form" data-variant-cart="{{ json_encode($cartLinesByVariant, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}" data-stock="{{ min(5, max(1, $available)) }}">
                @csrf
                <input type="hidden" name="buy_now" value="0">

                @if ($product->activeVariants->isNotEmpty())
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Select Option</label>
                        <div class="d-grid gap-2" id="vrVariantList">
                            @foreach ($product->activeVariants as $v)
                                @php $vOut = (int) $v->stock <= 0; @endphp
                                <label class="vr-variant-option border rounded-3 p-2 d-flex align-items-center gap-2 {{ $vOut ? 'is-out' : '' }} {{ $firstInStockVariant && $firstInStockVariant->id === $v->id ? 'is-selected' : '' }}"
                                       data-price="{{ $v->selling_price }}"
                                       data-price-fmt="{{ format_price($v->selling_price) }}"
                                       data-mrp="{{ $v->mrp }}"
                                       data-mrp-fmt="{{ format_price($v->mrp) }}"
                                       data-instock="{{ $vOut ? 0 : (int) $v->stock }}">
                                    <input type="radio" name="variant_id" value="{{ $v->id }}" class="form-check-input mt-0"
                                           @checked($firstInStockVariant && $firstInStockVariant->id === $v->id)
                                           {{ $vOut ? 'disabled' : '' }}>
                                    <span class="small flex-grow-1">{{ $v->name }}</span>
                                    <span class="small fw-semibold">{{ format_price($v->selling_price) }}</span>
                                    @if ($v->mrp > $v->selling_price)
                                        <span class="small text-muted text-decoration-line-through">{{ format_price($v->mrp) }}</span>
                                    @endif
                                    @if ($vOut)
                                        <span class="vr-stock-label out">Out of stock</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                    <input type="hidden" name="quantity" value="1" id="vrBuyQty">
                    <div class="js-pdp-add-wrap flex-grow-1 {{ $_pdpInCart ? 'd-none' : '' }}">
                        <button type="submit" class="btn btn-vr btn-lg w-100 js-pdp-add" {{ $out ? 'disabled' : '' }}>
                            <i class="bi bi-bag me-2"></i> Add to Cart
                        </button>
                    </div>
                    <div class="js-pdp-qty-wrap flex-grow-1 {{ $_pdpInCart ? '' : 'd-none' }}">
                        <div class="js-pdp-qty-form m-0"
                              data-cart-item="{{ $_pdpLine['id'] ?? '' }}"
                              data-update-url="{{ route('cart.update', '__ITEM__') }}"
                              data-remove-url="{{ route('cart.remove', '__ITEM__') }}">
                            <div class="vr-card-qty vr-pdp-qty">
                                <button type="button" class="vr-card-qty-btn vr-card-qty-minus" data-step="-1" aria-label="Decrease quantity"><i class="bi bi-dash"></i></button>
                                <input type="number" name="quantity" value="{{ $_pdpLine['qty'] ?? 1 }}" min="1" max="5" readonly aria-label="Quantity in cart">
                                <button type="button" class="vr-card-qty-btn vr-card-qty-plus" data-step="1" aria-label="Increase quantity"><i class="bi bi-plus"></i></button>
                            </div>
                        </div>
                    </div>
                    <button type="submit" name="buy_now" value="1" class="btn btn-vr-outline btn-lg flex-grow-1 js-pdp-buy" style="border-width: 2px; border-color: #162615;" {{ $out ? 'disabled' : '' }}>
                        <i class="bi bi-lightning-charge me-2"></i> Buy Now
                    </button>
                </div>
            </form>

            {{-- Alternative Marketplace Purchase Links (Amazon & Flipkart) --}}
            @if ($product->hasMarketplaceLinks())
                @php
                    $amazonUrl = $product->amazon_url ?: (setting('amazon_store_url') ?: 'https://www.amazon.in/s?k=' . rawurlencode('VANRITI ' . $product->name));
                    $flipkartUrl = $product->flipkart_url ?: (setting('flipkart_store_url') ?: 'https://www.flipkart.com/search?q=' . rawurlencode('VANRITI ' . $product->name));
                @endphp
                <div class="vr-pdp-marketplaces">
                    <div class="vr-pdp-marketplaces-header">
                        <span class="vr-pdp-marketplaces-title">
                            <i class="ri-store-2-line"></i> Also Available On
                        </span>
                        <span class="vr-pdp-marketplaces-badge">
                            <i class="ri-shield-check-fill"></i> Verified Store
                        </span>
                    </div>

                    <div class="vr-mkt-row">
                        <!-- Amazon Button -->
                        <a href="{{ $amazonUrl }}" target="_blank" rel="noopener noreferrer nofollow" class="vr-mkt-btn vr-mkt-amazon js-marketplace-click" data-mkt="amazon" title="Buy {{ $product->name }} on Amazon India">
                            <span class="vr-mkt-label">Buy on</span>
                            <img src="{{ asset('images/marketplaces/amazon-logo.png') }}" alt="Amazon" class="vr-mkt-brand-img vr-mkt-amazon-img" width="76" height="22" loading="lazy">
                            <i class="bi bi-arrow-up-right vr-mkt-arrow"></i>
                        </a>

                        <!-- Flipkart Button -->
                        <a href="{{ $flipkartUrl }}" target="_blank" rel="noopener noreferrer nofollow" class="vr-mkt-btn vr-mkt-flipkart js-marketplace-click" data-mkt="flipkart" title="Buy {{ $product->name }} on Flipkart">
                            <span class="vr-mkt-label">Buy on</span>
                            <img src="{{ asset('images/marketplaces/flipkart-logo.svg') }}" alt="Flipkart" class="vr-mkt-brand-img vr-mkt-flipkart-img" width="82" height="22" loading="lazy">
                            <i class="bi bi-arrow-up-right vr-mkt-arrow"></i>
                        </a>
                    </div>

                    <div class="vr-pdp-marketplaces-trust">
                        <span><i class="ri-shield-star-line text-success"></i> 100% Authentic Formulations</span>
                        <span>&bull;</span>
                        <span><i class="ri-truck-line text-success"></i> Prime &amp; Assured Delivery Available</span>
                    </div>
                </div>
            @endif

            <div class="mb-3">
                @if ($out)
                    <div class="p-3 rounded-3 border mb-3" style="background: #fdf2f2; border-color: #fecaca !important;">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="vr-stock-label out">Currently Sold Out</span>
                        </div>
                        <p class="small text-muted mb-2">
                            This Ayurvedic formulation is crafted in fresh authentic batches. Leave your WhatsApp number to receive an instant alert as soon as it's restocked.
                        </p>
                        <form id="vrStockNotifyForm" class="d-flex flex-column gap-2">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <input type="hidden" name="product_variant_id" id="vrStockNotifyVariantId" value="{{ $firstInStockVariant?->id }}">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="bi bi-whatsapp text-success"></i></span>
                                <input type="tel" name="phone" id="vrStockNotifyPhone" class="form-control" placeholder="10-digit WhatsApp number" maxlength="10" required>
                                <button type="submit" class="btn btn-sm btn-dark px-3" id="vrStockNotifySubmit">Notify Me</button>
                            </div>
                        </form>
                        <div class="small mt-1.5 d-none fw-semibold" id="vrStockNotifyMsg"></div>
                    </div>
                @elseif ($low)
                    <span class="vr-stock-label in d-inline-block mb-2">Only {{ $available }} left in stock</span>
                @endif
            </div>

            {{-- Pincode Delivery & COD Estimator (hidden)
            <div class="vr-pdp-check-card" id="vrPdpPincodeCard" style="background: #f9faef; border: 1.5px solid #96a47d; border-radius: 14px;">
                <div class="vr-pdp-check-header">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 w-100">
                        <label for="pdpPincodeInput" class="vr-pdp-check-title mb-0">
                            <i class="ri-map-pin-range-line"></i>
                            <span>Delivery &amp; COD Availability</span>
                        </label>
                        <span class="d-inline-flex align-items-center gap-1">
                            <span class="vr-pdp-result-date small fw-semibold text-success" id="vrPdpDeliveryDate"></span>
                            <span class="vr-pdp-location-pill" id="vrPdpPincodeLocation"></span>
                        </span>
                    </div>
                </div>

                <div class="vr-pdp-input-capsule">
                    <i class="ri-search-line vr-pdp-capsule-icon"></i>
                    <input type="text"
                           class="form-control vr-pdp-capsule-input"
                           id="pdpPincodeInput"
                           placeholder="Enter 6-digit Pincode"
                           maxlength="6"
                           inputmode="numeric"
                           pattern="[0-9]{6}"
                           value="{{ session('delivery_pincode', '') }}"
                           autocomplete="postal-code">
                    <button class="btn vr-pdp-capsule-btn" type="button" id="pdpPincodeCheckBtn">Check</button>
                </div>

                <div class="vr-pdp-check-error d-none" id="vrPdpPincodeError"></div>
            </div>
            --}}

            {{-- Free Delivery Animated Banner --}}
            <style>
                @keyframes vrFreeDeliveryMarquee {
                    0% { transform: translateX(0); }
                    100% { transform: translateX(-50%); }
                }
                .vr-fd-banner {
                    background: #f9faef;
                    border: 1.5px solid #263D25;
                    border-radius: 8px;
                    height: 46px;
                    overflow: hidden;
                    display: flex;
                    align-items: center;
                }
                .vr-fd-track {
                    display: flex;
                    align-items: center;
                    width: max-content;
                    animation: vrFreeDeliveryMarquee 18s linear infinite;
                }
                .vr-fd-banner:hover .vr-fd-track {
                    animation-play-state: paused;
                }
                .vr-fd-item {
                    display: inline-flex;
                    align-items: center;
                    gap: 14px;
                    padding-right: 36px;
                    white-space: nowrap;
                    font-size: 0.85rem;
                    color: #263D25;
                }
                .vr-fd-badge {
                    background: #263D25;
                    color: #ffffff;
                    font-weight: 700;
                    padding: 3px 10px;
                    border-radius: 4px;
                    font-size: 0.8rem;
                    letter-spacing: 0.2px;
                }
            </style>
            <div class="vr-pdp-trust-banner vr-fd-banner mt-2 w-100">
                <div class="vr-fd-track">
                    @for($i = 0; $i < 4; $i++)
                        <div class="vr-fd-item">
                            <i class="ri-truck-fill fs-5"></i>
                            <span class="vr-fd-badge">Free Delivery</span>
                            <span>on all orders, across India</span>
                            <span class="opacity-50">|</span>
                            <i class="ri-map-pin-2-fill"></i>
                            <span>Fast &amp; Reliable Nationwide Shipping</span>
                            <span class="opacity-50">|</span>
                            <i class="ri-verified-badge-fill"></i>
                            <span>100% Pure &amp; Natural</span>
                        </div>
                    @endfor
                </div>
            </div>
        </div>
    </div>

    {{-- Amazon-style A+ Content (Enhanced Brand Content) --}}
    @include('storefront.products.a-plus.index')

    <div class="vr-accordion accordion mt-5" id="vrProductAccordion">
        <div class="accordion-item">
            <h2 class="accordion-header">
                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-description">Description</button>
            </h2>
            <div id="collapse-description" class="accordion-collapse collapse show" data-bs-parent="#vrProductAccordion">
                <div class="accordion-body">
                    <div>{!! $product->description ? clean_html($product->description) : 'No description available.' !!}</div>
                    @if ($product->sku || $product->weight || $product->country_of_origin || $product->shelf_life)
                        <div class="row g-3 mt-3 small">
                            @if ($product->sku)
                                <div class="col-6 col-md-3"><div class="text-muted">SKU</div><div class="fw-semibold">{{ $product->sku }}</div></div>
                            @endif
                            @if ($product->weight)
                                <div class="col-6 col-md-3"><div class="text-muted">Weight / Quantity</div><div class="fw-semibold">{{ $product->weight }} {{ $product->unit }}</div></div>
                            @endif
                            @if ($product->country_of_origin)
                                <div class="col-6 col-md-3"><div class="text-muted">Country of Origin</div><div class="fw-semibold">{{ $product->country_of_origin }}</div></div>
                            @endif
                            @if ($product->shelf_life)
                                <div class="col-6 col-md-3"><div class="text-muted">Shelf Life</div><div class="fw-semibold">{{ $product->shelf_life }}</div></div>
                            @endif
                            @if ($product->manufacturer)
                                <div class="col-6 col-md-3"><div class="text-muted">Manufacturer</div><div class="fw-semibold">{{ $product->manufacturer }}</div></div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if ($product->highlights)
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-highlights">Highlights</button>
                </h2>
                <div id="collapse-highlights" class="accordion-collapse collapse" data-bs-parent="#vrProductAccordion">
                    <div class="accordion-body">
                        @if (Str::contains($product->highlights, ['<p', '<ul', '<ol', '<li', '<b', '<strong', '<div']))
                            {!! clean_html($product->highlights) !!}
                        @else
                            <ul class="mb-0 ps-3">
                                @foreach (preg_split('/\R/', (string) $product->highlights) as $line)
                                    @if (trim($line) !== '')
                                        <li class="mb-1">{{ $line }}</li>
                                    @endif
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        @if ($product->ingredients)
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-ingredients">Ingredients</button>
                </h2>
                <div id="collapse-ingredients" class="accordion-collapse collapse" data-bs-parent="#vrProductAccordion">
                    <div class="accordion-body">
                        {!! Str::contains($product->ingredients, ['<p', '<ul', '<ol', '<li', '<b', '<strong', '<div']) ? clean_html($product->ingredients) : nl2br(e($product->ingredients)) !!}
                    </div>
                </div>
            </div>
        @endif

        @if ($product->how_to_use)
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-usage">How to Use</button>
                </h2>
                <div id="collapse-usage" class="accordion-collapse collapse" data-bs-parent="#vrProductAccordion">
                    <div class="accordion-body">
                        {!! Str::contains($product->how_to_use, ['<p', '<ul', '<ol', '<li', '<b', '<strong', '<div']) ? clean_html($product->how_to_use) : nl2br(e($product->how_to_use)) !!}
                    </div>
                </div>
            </div>
        @endif

        @if ($product->benefits)
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-benefits">Benefits</button>
                </h2>
                <div id="collapse-benefits" class="accordion-collapse collapse" data-bs-parent="#vrProductAccordion">
                    <div class="accordion-body">
                        @if (Str::contains($product->benefits, ['<p', '<ul', '<ol', '<li', '<b', '<strong', '<div']))
                            {!! clean_html($product->benefits) !!}
                        @else
                            <ul class="mb-0 ps-3">
                                @foreach (preg_split('/\R/', (string) $product->benefits) as $line)
                                    @if (trim($line) !== '')
                                        <li class="mb-1">{{ $line }}</li>
                                    @endif
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        @if ($product->directions)
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-directions">Directions</button>
                </h2>
                <div id="collapse-directions" class="accordion-collapse collapse" data-bs-parent="#vrProductAccordion">
                    <div class="accordion-body">
                        {!! Str::contains($product->directions, ['<p', '<ul', '<ol', '<li', '<b', '<strong', '<div']) ? clean_html($product->directions) : nl2br(e($product->directions)) !!}
                    </div>
                </div>
            </div>
        @endif

        {{-- Warnings section hidden on storefront product detail page --}}

        @if ($product->precautions)
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-precautions">Precautions</button>
                </h2>
                <div id="collapse-precautions" class="accordion-collapse collapse" data-bs-parent="#vrProductAccordion">
                    <div class="accordion-body">
                        {!! Str::contains($product->precautions, ['<p', '<ul', '<ol', '<li', '<b', '<strong', '<div']) ? clean_html($product->precautions) : nl2br(e($product->precautions)) !!}
                    </div>
                </div>
            </div>
        @endif

        @if ($product->disclaimer)
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-disclaimer">Disclaimer</button>
                </h2>
                <div id="collapse-disclaimer" class="accordion-collapse collapse" data-bs-parent="#vrProductAccordion">
                    <div class="accordion-body">
                        {!! Str::contains($product->disclaimer, ['<p', '<ul', '<ol', '<li', '<b', '<strong', '<div']) ? clean_html($product->disclaimer) : '<em class="small text-muted">' . nl2br(e($product->disclaimer)) . '</em>' !!}
                    </div>
                </div>
            </div>
        @endif

        @if (setting('return_policy'))
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-shipping">Shipping &amp; Returns</button>
                </h2>
                <div id="collapse-shipping" class="accordion-collapse collapse" data-bs-parent="#vrProductAccordion">
                    <div class="accordion-body">{!! setting('return_policy') !!}</div>
                </div>
            </div>
        @endif
    </div>

    <section class="mt-5 vr-animate-in" id="vrCustomerReviews">
        <h2 class="h5 fw-bold mb-3" style="color:var(--vr-green-dark);">Customer Reviews</h2>
        @if ($reviewCount > 0)
            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="text-center pe-3" style="border-right:1px solid var(--vr-border);">
                    <div class="fs-3 fw-bold" style="color:var(--vr-green-dark);">{{ $reviewAvg }}</div>
                    <div class="rating-stars small">
                        @for ($i = 1; $i <= 5; $i++)
                            <i class="bi bi-star{{ $i <= (int) round($reviewAvg) ? '-fill filled' : '' }}"></i>
                        @endfor
                    </div>
                    <div class="small text-muted mt-1">{{ $reviewCount }} review{{ $reviewCount === 1 ? '' : 's' }}</div>
                </div>
            </div>
            <div class="d-grid gap-3" id="vrReviewsList">
                @foreach ($reviews as $revIndex => $review)
                    <div class="p-3 js-vr-review-item {{ $revIndex >= 10 ? 'd-none' : '' }}" style="border-radius:var(--vr-radius);background:#fff;box-shadow:var(--vr-shadow-xs);">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="fw-semibold small">{{ $review->reviewer_name }}</span>
                            @if ($review->is_verified_purchase)
                                <span class="vr-pill-badge ps-paid" style="font-size:0.62rem;">Verified Purchase</span>
                            @endif
                            <span class="small text-muted ms-auto">{{ $review->created_at?->format('d M Y') }}</span>
                        </div>
                        <div class="rating-stars small mb-1">
                            @for ($i = 1; $i <= 5; $i++)
                                <i class="bi bi-star{{ $i <= (int) $review->rating ? '-fill filled' : '' }}"></i>
                            @endfor
                        </div>
                        @if ($review->title)
                            <div class="fw-semibold small">{{ $review->title }}</div>
                        @endif
                        @if ($review->comment)
                            <p class="small text-muted mb-0 mt-1">{{ $review->comment }}</p>
                        @endif
                        @if ($review->images->isNotEmpty())
                            <div class="vr-review-gallery mt-2">
                                @foreach ($review->images as $image)
                                    <a href="{{ image_url($image->path) }}"
                                       class="vr-review-gallery__thumb glightbox"
                                       data-gallery="review-{{ $review->id }}"
                                       data-title="Photo by {{ $review->reviewer_name }}">
                                        <img src="{{ image_url($image->path) }}" alt="Photo from {{ $review->reviewer_name }}" loading="lazy">
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($reviewCount > 10)
                <div class="text-center mt-3" id="vrShowMoreReviewsWrap">
                    <button type="button" class="btn btn-vr-outline btn-sm px-4 py-2 d-inline-flex align-items-center gap-2" id="vrShowMoreReviewsBtn">
                        <span class="spinner-border spinner-border-sm d-none" id="vrReviewsLoader" role="status" aria-hidden="true"></span>
                        <span id="vrShowMoreReviewsText">Show More Reviews</span>
                    </button>
                </div>
                <script nonce="{{ $cspNonce }}">
                (function () {
                    var btn = document.getElementById('vrShowMoreReviewsBtn');
                    var wrap = document.getElementById('vrShowMoreReviewsWrap');
                    var loader = document.getElementById('vrReviewsLoader');
                    var label = document.getElementById('vrShowMoreReviewsText');
                    if (!btn) return;
                    btn.addEventListener('click', function () {
                        btn.disabled = true;
                        if (loader) loader.classList.remove('d-none');
                        if (label) label.textContent = 'Loading...';
                        setTimeout(function () {
                            var hidden = document.querySelectorAll('#vrReviewsList .js-vr-review-item.d-none');
                            for (var i = 0; i < 10 && i < hidden.length; i++) {
                                hidden[i].classList.remove('d-none');
                            }
                            if (loader) loader.classList.add('d-none');
                            if (label) label.textContent = 'Show More Reviews';
                            btn.disabled = false;
                            if (document.querySelectorAll('#vrReviewsList .js-vr-review-item.d-none').length === 0 && wrap) {
                                wrap.classList.add('d-none');
                            }
                        }, 180);
                    });
                })();
                </script>
            @endif

            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox@3.3.0/dist/css/glightbox.min.css">
            <script src="https://cdn.jsdelivr.net/npm/glightbox@3.3.0/dist/js/glightbox.min.js" nonce="{{ $cspNonce }}"></script>
            <script nonce="{{ $cspNonce }}">
            document.addEventListener('DOMContentLoaded', function () {
                if (typeof GLightbox === 'function') {
                    GLightbox({
                        selector: '.glightbox',
                        touchNavigation: true,
                        loop: true,
                        zoomable: true
                    });
                }
            });
            </script>
        @else
            <div class="vr-empty bg-white rounded-4" style="box-shadow:var(--vr-shadow-xs);">
                <i class="bi bi-chat-left-text"></i>
                <p class="mt-2 mb-0">No reviews yet. Be the first to review this product.</p>
            </div>
        @endif
    </section>

    @if ($related->isNotEmpty())
        <section class="vr-section pt-3">
            <div class="d-flex align-items-end justify-content-between mb-4 vr-animate-in">
                <div>
                    <h2 class="vr-section-title mb-1">You may also like</h2>
                    <p class="vr-section-sub mb-0">More from our collection</p>
                </div>
            </div>
            <div class="row g-4 vr-stagger">
                @foreach ($related as $relatedProduct)
                    <div class="col-6 col-xl-3">
                        @include('storefront.partials.product-card', ['product' => $relatedProduct])
                    </div>
                @endforeach
            </div>

            @if ($reviewCount > 10)
                <div class="text-center mt-3" id="vrShowMoreReviewsWrap">
                    <button type="button" class="btn btn-vr-outline btn-sm px-4 py-2 d-inline-flex align-items-center gap-2" id="vrShowMoreReviewsBtn">
                        <span class="spinner-border spinner-border-sm d-none" id="vrReviewsLoader" role="status" aria-hidden="true"></span>
                        <span id="vrShowMoreReviewsText">Show More Reviews</span>
                    </button>
                </div>
                <script nonce="{{ $cspNonce }}">
                (function () {
                    var btn = document.getElementById('vrShowMoreReviewsBtn');
                    var wrap = document.getElementById('vrShowMoreReviewsWrap');
                    var loader = document.getElementById('vrReviewsLoader');
                    var label = document.getElementById('vrShowMoreReviewsText');
                    if (!btn) return;
                    btn.addEventListener('click', function () {
                        btn.disabled = true;
                        if (loader) loader.classList.remove('d-none');
                        if (label) label.textContent = 'Loading...';
                        setTimeout(function () {
                            var hidden = document.querySelectorAll('#vrReviewsList .js-vr-review-item.d-none');
                            for (var i = 0; i < 10 && i < hidden.length; i++) {
                                hidden[i].classList.remove('d-none');
                            }
                            if (loader) loader.classList.add('d-none');
                            if (label) label.textContent = 'Show More Reviews';
                            btn.disabled = false;
                            if (document.querySelectorAll('#vrReviewsList .js-vr-review-item.d-none').length === 0 && wrap) {
                                wrap.classList.add('d-none');
                            }
                        }, 180);
                    });
                })();
                </script>
            @endif
        </section>
    @endif
</div>

<div class="modal fade vr-lightbox" id="vrLightbox" tabindex="-1" role="dialog" aria-modal="true" aria-label="{{ $product->name }} media viewer">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-body text-center position-relative">
                <button type="button" class="btn-close vr-lightbox-close" data-bs-dismiss="modal" aria-label="Close"></button>
                <button type="button" class="btn vr-lightbox-nav vr-lightbox-prev" aria-label="Previous media" title="Previous (Left arrow)"><i class="bi bi-chevron-left"></i></button>
                <button type="button" class="btn vr-lightbox-nav vr-lightbox-next" aria-label="Next media" title="Next (Right arrow)"><i class="bi bi-chevron-right"></i></button>
                <div id="vrLightboxStage" class="vr-lightbox-stage"></div>
                <div class="d-flex align-items-center justify-content-center mt-2">
                    <span id="vrLightboxCounter" class="vr-lightbox-counter badge bg-dark bg-opacity-75 px-3 py-2 small fw-semibold"></span>
                </div>
                @if ($galleryItems->count() > 1)
                    <div id="vrLightboxThumbs" class="vr-lightbox-thumbs">
                        @foreach ($galleryItems as $index => $item)
                            <div class="vr-lightbox-thumb {{ $index === 0 ? 'active' : '' }}" data-lightbox-index="{{ $index }}" role="button" aria-label="View media {{ $index + 1 }}">
                                @if ($item['kind'] === 'video')
                                    <div class="position-relative w-100 h-100 d-flex align-items-center justify-content-center bg-dark">
                                        @if ($item['poster'])
                                            <img src="{{ $item['poster'] }}" alt="{{ $product->name }}" style="object-fit: cover;">
                                        @else
                                            <i class="bi bi-play-circle text-white"></i>
                                        @endif
                                        <i class="bi bi-play-fill position-absolute text-white" style="font-size: 0.9rem;"></i>
                                    </div>
                                @else
                                    <img src="{{ $item['url'] }}" alt="{{ $item['alt'] ?: $product->name }}" style="object-fit: cover; width: 100%; height: 100%; padding: 0;">
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script id="vrGalleryData" type="application/json">
{!! json_encode($galleryItems->values()->all(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
</script>

<div class="vr-mobile-bar d-lg-none" id="vrMobileBar">
    <div class="container d-flex align-items-center gap-2">
        <input type="hidden" value="1" id="vrBarQty">
        <button type="button" class="btn btn-vr-outline flex-grow-1 js-bar-btn js-bar-add {{ $_pdpInCart ? 'd-none' : '' }}" {{ $out ? 'disabled' : '' }}>
            <i class="bi bi-bag-plus me-1"></i> Add
        </button>
        <div class="js-bar-qty-wrap flex-grow-1 {{ $_pdpInCart ? '' : 'd-none' }}">
            <div class="js-pdp-qty-form m-0"
                  data-cart-item="{{ $_pdpLine['id'] ?? '' }}"
                  data-update-url="{{ route('cart.update', '__ITEM__') }}"
                  data-remove-url="{{ route('cart.remove', '__ITEM__') }}">
                <div class="vr-card-qty vr-bar-qty">
                    <button type="button" class="vr-card-qty-btn vr-card-qty-minus" data-step="-1" aria-label="Decrease quantity"><i class="bi bi-dash"></i></button>
                    <input type="number" name="quantity" value="{{ $_pdpLine['qty'] ?? 1 }}" min="1" max="5" readonly aria-label="Quantity in cart">
                    <button type="button" class="vr-card-qty-btn vr-card-qty-plus" data-step="1" aria-label="Increase quantity"><i class="bi bi-plus"></i></button>
                </div>
            </div>
        </div>
        <button type="button" class="btn btn-vr flex-grow-1 js-bar-btn js-bar-buy" {{ $out ? 'disabled' : '' }}>
            <i class="bi bi-lightning-charge me-1"></i> Buy Now
        </button>
    </div>
</div>

@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}" type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "BreadcrumbList",
    "itemListElement": [
        {
            "@@type": "ListItem",
            "position": 1,
            "name": {!! json_encode(store_name(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            "item": {!! json_encode(route('home'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
        },
        @if ($category)
        {
            "@@type": "ListItem",
            "position": 2,
            "name": {!! json_encode($category->name, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            "item": {!! json_encode(route('shop.category', $category->slug), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
        },
        {
            "@@type": "ListItem",
            "position": 3,
            "name": {!! json_encode($product->name, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            "item": {!! json_encode(route('product.show', $product), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
        }
        @else
        {
            "@@type": "ListItem",
            "position": 2,
            "name": {!! json_encode($product->name, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            "item": {!! json_encode(route('product.show', $product), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
        }
        @endif
    ]
}
</script>
<script nonce="{{ $cspNonce }}" type="application/ld+json">
{!! json_encode((function () use ($product, $img, $gallery, $out) {
    $images = $gallery->pluck('image_path')->filter()->map(fn ($path) => image_url($path))->values()->all();
    if ($images === [] && $img) {
        $images = [image_url($img)];
    }
    $days = preg_split('/\D+/', (string) setting('estimated_days', '3-7')) ?: [];
    $days = array_values(array_filter($days, fn ($d) => $d !== ''));
    $transitMin = (int) ($days[0] ?? 3);
    $transitMax = (int) ($days[1] ?? $transitMin);
    $returnDays = max(1, (int) setting('return_window_days', 7));
    $shipRate = number_format((float) setting('shipping_charge', 0), 2, '.', '');
    // Availability and price must describe what a customer can actually buy.
    // Product::getAvailableStock() sums the *unfiltered* variants relation, so it
    // reports InStock for a product whose only in-stock variant is disabled. The
    // buyable set is activeVariants() - the same set the page renders options from.
    $activeVariants = $product->activeVariants;
    $hasVariants = $activeVariants->isNotEmpty() || $product->variants()->exists();
    $inStock = $hasVariants
        ? $activeVariants->contains(fn ($v) => (int) $v->stock > 0)
        : ! $out;
    $variantPrices = $activeVariants->map(fn ($v) => (float) $v->selling_price)->unique();

    $buildOffer = function ($price, bool $available) use ($product, $shipRate, $transitMin, $transitMax, $returnDays) {
        return [
            '@' . 'type' => 'Offer',
            'url' => route('product.show', $product),
            'priceCurrency' => 'INR',
            'price' => number_format((float) $price, 2, '.', ''),
            'priceValidUntil' => now()->addYear()->toDateString(),
            'availability' => $available ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
            'seller' => [
                '@' . 'type' => 'Organization',
                'name' => store_name(),
            ],
            'shippingDetails' => [
                '@' . 'type' => 'OfferShippingDetails',
                'shippingRate' => [
                    '@' . 'type' => 'MonetaryAmount',
                    'value' => $shipRate,
                    'currency' => 'INR',
                ],
                'shippingDestination' => [
                    '@' . 'type' => 'DefinedRegion',
                    'addressCountry' => 'IN',
                ],
                'deliveryTime' => [
                    '@' . 'type' => 'ShippingDeliveryTime',
                    'handlingTime' => [
                        '@' . 'type' => 'QuantitativeValue',
                        'minValue' => 1,
                        'maxValue' => 2,
                        'unitCode' => 'DAY',
                    ],
                    'transitTime' => [
                        '@' . 'type' => 'QuantitativeValue',
                        'minValue' => $transitMin,
                        'maxValue' => $transitMax,
                        'unitCode' => 'DAY',
                    ],
                ],
            ],
            'hasMerchantReturnPolicy' => [
                '@' . 'type' => 'MerchantReturnPolicy',
                'applicableCountry' => 'IN',
                'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                'merchantReturnDays' => $returnDays,
                'returnMethod' => 'https://schema.org/ReturnByMail',
                'returnFees' => 'https://schema.org/FreeReturn',
            ],
        ];
    };

    $data = [
        '@' . 'context' => 'https://schema.org',
        '@' . 'type' => 'Product',
        'name' => $product->name,
        'url' => route('product.show', $product),
        'description' => strip_tags((string) ($product->description ?: $product->short_description ?: $product->meta_description)),
        'brand' => [
            '@' . 'type' => 'Brand',
            'name' => store_name(),
        ],
    ];

    // Differently priced active variants cannot be described by a single Offer:
    // the base row price is not necessarily a price the customer can pay.
    if ($activeVariants->isNotEmpty() && $variantPrices->count() > 1) {
        $data['offers'] = [
            '@' . 'type' => 'AggregateOffer',
            'priceCurrency' => 'INR',
            'lowPrice' => number_format($variantPrices->min(), 2, '.', ''),
            'highPrice' => number_format($variantPrices->max(), 2, '.', ''),
            'offerCount' => $activeVariants->count(),
            'offers' => $activeVariants
                ->map(fn ($v) => $buildOffer($v->selling_price, (int) $v->stock > 0))
                ->values()
                ->all(),
        ];
    } else {
        $data['offers'] = $buildOffer(
            $activeVariants->isNotEmpty() ? $activeVariants->first()->selling_price : $product->selling_price,
            $inStock
        );
    }

    if ($images !== []) {
        $data['image'] = $images;
    }
    if ($product->sku) {
        $data['sku'] = $product->sku;
        $data['mpn'] = $product->sku;
    }
    if ($product->barcode) {
        $data['gtin'] = $product->barcode;
    }
    if ((int) $product->review_count > 0) {
        $data['aggregateRating'] = [
            '@' . 'type' => 'AggregateRating',
            'ratingValue' => (string) $product->review_rating,
            'reviewCount' => (string) $product->review_count,
        ];
    }

    return $data;
})(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
</script>
@endpush

@push('scripts')
<script nonce="{{ $cspNonce }}">
window.dataLayer.push({!! json_encode($viewItemPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!});
</script>
@endpush

@php
    $_metaViewItem = $viewItemPayload['ecommerce']['items'][0] ?? null;
    $_metaViewContent = null;
    if ($_metaViewItem && ! empty($_metaViewItem['item_id'])) {
        $_metaViewContent = [
            'content_ids' => [(string) $_metaViewItem['item_id']],
            'content_type' => 'product',
            'content_name' => (string) ($_metaViewItem['item_name'] ?? ''),
            'value' => (float) $_metaViewItem['price'],
            'currency' => 'INR',
            'contents' => [[
                'id' => (string) $_metaViewItem['item_id'],
                'quantity' => 1,
                'item_price' => (float) $_metaViewItem['price'],
            ]],
        ];
    }
@endphp
@if ($_metaViewContent && setting('meta_pixel_id'))
    @push('scripts')
    <script nonce="{{ $cspNonce }}">
    window.vrMeta.track('ViewContent', {!! json_encode($_metaViewContent, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!});
    window.vrPdpAddToCartMeta = function (analytics) {
        window.vrMeta.trackAddToCartFromGa4(analytics);
        if (window.vrOpenAi) {
            window.vrOpenAi.trackAddToCartFromGa4(analytics);
        }
    };
    </script>
    @endpush
@endif

@php
    $_openAiPixelId = trim((string) (setting('openai_pixel_id') ?: config('openai_ads.pixel_id', '')));
    $_openAiViewPayload = $_openAiPixelId !== ''
        ? app(\App\Services\Analytics\OpenAiEcommercePayloadService::class)->contentsViewed($product, $firstInStockVariant)
        : null;
@endphp
@if ($_openAiViewPayload)
    @push('scripts')
    <script nonce="{{ $cspNonce }}">
    if (window.vrOpenAi) {
        window.vrOpenAi.fire('contents_viewed', {!! json_encode($_openAiViewPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!});
    }
    </script>
    @endpush
@endif

@push('scripts')
<script nonce="{{ $cspNonce }}">
(function () {
    var form = document.getElementById('addToCartForm');
    if (!form) return;

    var MAX_QTY = 5;

    function guestMeta() { return document.querySelector('meta[name="vr-is-guest"]'); }
    function isGuest() { var m = guestMeta(); return !!(m && m.getAttribute('content') === '1'); }
    function csrfToken() { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.getAttribute('content') : ''; }
    function setCartCount(count) {
        document.querySelectorAll('.js-cart-count').forEach(function (b) {
            b.textContent = count;
            b.classList.toggle('d-none', count <= 0);
        });
    }
    function toast(msg, type) { if (window.vrToast) window.vrToast(msg, type); }

    var buyNowInput = form.querySelector('input[name="buy_now"]');
    var mainQty = document.getElementById('vrBuyQty');
    var barQty = document.getElementById('vrBarQty');

    var addWrap = document.querySelector('.js-pdp-add-wrap');
    var qtyWrap = document.querySelector('.js-pdp-qty-wrap');
    var barAdd = document.querySelector('.js-bar-add');
    var barQtyWrap = document.querySelector('.js-bar-qty-wrap');

    var variantCart = {};
    try { variantCart = JSON.parse(form.dataset.variantCart || '{}') || {}; } catch (err) { variantCart = {}; }

    function currentKey() {
        var r = form.querySelector('input[name="variant_id"]:checked');
        return r ? String(r.value) : '__default__';
    }

    function currentStock() {
        var r = form.querySelector('input[name="variant_id"]:checked');
        var label = r ? r.closest('.vr-variant-option') : null;
        if (label && label.dataset && label.dataset.instock) {
            return Math.max(1, parseInt(label.dataset.instock, 10) || 1);
        }
        return Math.max(1, parseInt(form.dataset.stock || '1', 10) || 1);
    }

    function stockLimit() { return Math.max(1, Math.min(MAX_QTY, currentStock())); }

    function setFormState(f, itemId, qty) {
        if (!f) return;
        if (itemId) f.dataset.cartItem = itemId;
        var input = f.querySelector('input[name="quantity"]');
        if (input) input.value = qty;
        var plus = f.querySelector('.vr-card-qty-plus');
        if (plus) plus.disabled = qty >= stockLimit();
        var minus = f.querySelector('.vr-card-qty-minus');
        if (minus) minus.disabled = false;
    }

    function renderPdpLine(syncQty) {
        var ukey = currentKey();
        var line = variantCart[ukey] || null;
        var inCart = !!(line && line.id);
        var qty = line ? (parseInt(line.qty, 10) || 1) : 1;

        if (addWrap) addWrap.classList.toggle('d-none', inCart);
        if (qtyWrap) qtyWrap.classList.toggle('d-none', !inCart);
        if (barAdd) barAdd.classList.toggle('d-none', inCart);
        if (barQtyWrap) barQtyWrap.classList.toggle('d-none', !inCart);

        document.querySelectorAll('.js-pdp-qty-form').forEach(function (f) {
            setFormState(f, line && line.id, qty);
        });

        if (inCart) {
            if (mainQty) mainQty.value = qty;
            if (barQty) barQty.value = qty;
        } else if (syncQty) {
            if (mainQty) mainQty.value = '1';
            if (barQty) barQty.value = '1';
        }
    }

    function stepPdp(btn, step) {
        var f = btn.closest('.js-pdp-qty-form');
        var input = f ? f.querySelector('input[name="quantity"]') : null;
        var ukey = currentKey();
        var itemId = f ? f.dataset.cartItem : '';
        if (!f || !input || !itemId) return;

        var cur = parseInt(input.value || '1', 10) || 1;
        var next = cur + step;
        var limit = stockLimit();

        if (next < 1) { removePdpLine(f, btn); return; }
        if (next > limit) {
            if (cur >= limit) { toast('Only ' + limit + ' unit(s) available in stock.', 'error'); return; }
            next = limit;
        }

        btn.disabled = true;
        var url = f.dataset.updateUrl.replace('__ITEM__', itemId);
        var fd = new FormData(form);
        fd.set('quantity', String(next));

        fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken(), 'Accept': 'application/json' },
            body: fd
        }).then(function (r) { return r.json().catch(function () { return { success: false, message: 'Something went wrong.' }; }); })
          .then(function (data) {
              btn.disabled = false;
              if (!data.success) { toast(data.message || 'Could not update quantity.', 'error'); return; }
              if (!variantCart[ukey]) variantCart[ukey] = { id: itemId, qty: next };
              variantCart[ukey].qty = next;
              if (typeof data.cartCount !== 'undefined') setCartCount(data.cartCount);
              renderPdpLine(true);
          }).catch(function () {
              btn.disabled = false;
              toast('Could not update quantity.', 'error');
          });
    }

    function removePdpLine(f, btn) {
        var ukey = currentKey();
        var itemId = f.dataset.cartItem;
        if (!itemId) { renderPdpLine(true); return; }
        var url = (f.dataset.removeUrl || '').replace('__ITEM__', itemId);
        if (!url) return;
        if (btn) btn.disabled = true;
        fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken(), 'Accept': 'application/json' }
        }).then(function (r) { return r.json().catch(function () { return { success: false, message: 'Something went wrong.' }; }); })
          .then(function (data) {
              if (btn) btn.disabled = false;
              if (!data.success) { toast(data.message || 'Could not remove item.', 'error'); return; }
              delete variantCart[ukey];
              if (typeof data.cartCount !== 'undefined') setCartCount(data.cartCount);
              renderPdpLine(true);
              toast(data.message || 'Removed from cart.');
          }).catch(function () {
              if (btn) btn.disabled = false;
              toast('Could not remove item.', 'error');
          });
    }

    function ajaxAdd(btn, onSuccess) {
        if (!btn || btn.disabled) return;
        if (!form.checkValidity()) { form.reportValidity(); return; }

        var original = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        if (buyNowInput) buyNowInput.value = '0';

        fetch(form.action, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken(), 'Accept': 'application/json' },
            body: new FormData(form)
        }).then(function (r) { return r.json().catch(function () { return { success: false, message: 'Something went wrong.' }; }); })
          .then(function (data) {
              if (data && data.auth_required) {
                  btn.disabled = false;
                  btn.innerHTML = original;
                  if (window.vrLoginModal && typeof window.vrLoginModal.open === 'function') {
                      window.vrLoginModal.pendingForm = form;
                      window.vrLoginModal.open({
                          title: 'Sign in with WhatsApp',
                          purpose: 'fast_checkout',
                          redirect: '{{ route('cart.index') }}'
                      });
                  } else {
                      toast(data.message || 'Please login to continue.', 'error');
                  }
                  return;
              }
              if (!data.success) {
                  toast(data.message || 'Could not add to cart.', 'error');
                  btn.disabled = false;
                  btn.innerHTML = original;
                  return;
              }
              toast(data.message || 'Added to cart.');
              if (typeof data.cartCount !== 'undefined' && data.cartCount !== null) setCartCount(data.cartCount);
              if (data.cartItemId) {
                  variantCart[currentKey()] = { id: data.cartItemId, qty: parseInt(data.quantity || '1', 10) || 1 };
                  renderPdpLine(true);
              }
              if (data.analytics) {
                  window.dataLayer.push(data.analytics);
                  if (typeof window.vrPdpAddToCartMeta === 'function') {
                      window.vrPdpAddToCartMeta(data.analytics);
                  }
              }
              if (typeof onSuccess === 'function') {
                  btn.innerHTML = original;
                  btn.disabled = false;
                  onSuccess(data);
                  return;
              }
              if (data.redirect_only) { window.location.href = data.redirect; return; }
              btn.innerHTML = original;
              setTimeout(function () { btn.disabled = false; }, 600);
          }).catch(function () {
              btn.disabled = false;
              btn.innerHTML = original;
              toast('Could not add to cart. Please try again.', 'error');
          });
    }

    document.querySelectorAll('.js-pdp-buy').forEach(function (buyBtn) {
        buyBtn.addEventListener('click', function () {
            form.setAttribute('data-intent', 'buy');
        });
    });

    form.addEventListener('submit', function (e) {
        var submitter = e.submitter || null;
        var intent = form.getAttribute('data-intent');
        form.removeAttribute('data-intent');

        var isBuy = intent === 'buy'
            || (!!submitter && (submitter.classList.contains('js-pdp-buy') || submitter.classList.contains('js-bar-buy')));

        if (isBuy) {
            if (window.vrFastCheckoutEnabled && typeof window.vrLaunchFastCheckout === 'function') {
                e.preventDefault();
                e.stopPropagation();
                var checkedVar = form.querySelector('input[name="variant_id"]:checked');
                var buyBtnMain = submitter || form.querySelector('.js-pdp-buy');
                window.vrLaunchFastCheckout(e, {
                    mode: 'buy_now',
                    productId: {{ (int) $product->id }},
                    variantId: checkedVar ? parseInt(checkedVar.value, 10) : null,
                    quantity: parseInt((mainQty && mainQty.value) || '1', 10) || 1
                }, buyBtnMain);
                return;
            }

            if (isGuest()) {
                e.preventDefault();
                e.stopPropagation();
                var buyBtn = submitter || form.querySelector('.js-pdp-buy') || form.querySelector('.js-pdp-add');
                ajaxAdd(buyBtn, function () {
                    if (window.vrLoginModal && typeof window.vrLoginModal.open === 'function') {
                        window.vrLoginModal.open({
                            title: 'Sign in with WhatsApp',
                            purpose: 'fast_checkout',
                            redirect: '{{ route('cart.index') }}'
                        });
                    } else {
                        window.location.href = '{{ route('cart.index') }}';
                    }
                });
                return;
            }

            if (buyNowInput) buyNowInput.value = '1';
            return;
        }

        e.preventDefault();
        var addBtn = submitter || form.querySelector('.js-pdp-add');
        ajaxAdd(addBtn);
    });

    document.addEventListener('click', function (e) {
        var sel = '.js-pdp-qty-wrap .vr-card-qty-btn, .js-bar-qty-wrap .vr-card-qty-btn';
        var btn = e.target.closest ? e.target.closest(sel) : null;
        if (!btn) return;
        e.preventDefault();
        var step = parseInt(btn.dataset.step || (btn.classList.contains('vr-card-qty-minus') ? -1 : 1), 10);
        stepPdp(btn, step);
    });

    if (document.getElementById('vrMobileBar') && window.innerWidth < 992) {
        document.body.classList.add('has-mobile-bar');
    }

    if (mainQty && barQty) {
        [mainQty, barQty].forEach(function (input) {
            input.addEventListener('input', function () {
                var other = input === mainQty ? barQty : mainQty;
                if (other) other.value = input.value;
            });
        });
    }

    document.querySelectorAll('.js-bar-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (btn.disabled) return;
            if (!form.checkValidity()) { form.reportValidity(); return; }
            if (barQty) {
                var q = parseInt(barQty.value || '1', 10) || 1;
                if (q < 1) q = 1;
                if (q > stockLimit()) q = stockLimit();
                barQty.value = q;
                form.querySelector('input[name="quantity"]').value = q;
            }
            var isBuy = btn.classList.contains('js-bar-buy');
            if (buyNowInput) buyNowInput.value = isBuy ? '1' : '0';

            if (isBuy) {
                if (window.vrFastCheckoutEnabled && typeof window.vrLaunchFastCheckout === 'function') {
                    var checkedBarVar = form.querySelector('input[name="variant_id"]:checked');
                    window.vrLaunchFastCheckout(null, {
                        mode: 'buy_now',
                        productId: {{ (int) $product->id }},
                        variantId: checkedBarVar ? parseInt(checkedBarVar.value, 10) : null,
                        quantity: parseInt((form.querySelector('input[name="quantity"]')?.value) || '1', 10) || 1
                    }, btn);
                    return;
                }

                if (isGuest()) {
                    ajaxAdd(btn, function () {
                        if (window.vrLoginModal && typeof window.vrLoginModal.open === 'function') {
                            window.vrLoginModal.open({
                                title: 'Sign in with WhatsApp',
                                purpose: 'fast_checkout',
                                redirect: '{{ route('cart.index') }}'
                            });
                        } else {
                            window.location.href = '{{ route('cart.index') }}';
                        }
                    });
                    return;
                }

                form.submit();
                return;
            }
            ajaxAdd(document.querySelector('.js-bar-add') || btn);
        });
    });

    var list = document.getElementById('vrVariantList');
    if (list) {
        function setButtonsDisabled(disabled) {
            form.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = disabled; });
            document.querySelectorAll('.js-bar-btn').forEach(function (b) { b.disabled = disabled; });
        }
        list.addEventListener('change', function (e) {
            var radio = e.target;
            if (!radio || radio.type !== 'radio') return;
            var label = radio.closest('.vr-variant-option');
            if (!label) return;
            list.querySelectorAll('.vr-variant-option').forEach(function (l) { l.classList.remove('is-selected'); });
            label.classList.add('is-selected');
            var nowEl = document.getElementById('vrNowPrice');
            var mrpEl = document.getElementById('vrMrpPrice');
            var instock = parseInt(label.dataset.instock || '1', 10) > 0;
            if (nowEl) nowEl.textContent = label.dataset.priceFmt;
            if (mrpEl) {
                if (parseFloat(label.dataset.mrp) > parseFloat(label.dataset.price)) {
                    mrpEl.textContent = label.dataset.mrpFmt;
                    mrpEl.style.display = '';
                } else {
                    mrpEl.style.display = 'none';
                }
            }
            setButtonsDisabled(!instock);
            renderPdpLine();
        });
    }

    renderPdpLine();
})();
</script>
@endpush

@push('scripts')
<script nonce="{{ $cspNonce }}">
(function () {
    if (window.innerWidth < 992) return;

    var container = document.getElementById('vrZoomContainer');
    var img = document.getElementById('vrMainImage');
    var lens = document.getElementById('vrZoomLens');
    var result = document.getElementById('vrZoomResult');
    if (!container || !img || !lens || !result || img.tagName !== 'IMG') return;

    var zoomFactor = 2.5;

    function activateZoom() {
        if (container.classList.contains('is-video')) return;
        var src = img.currentSrc || img.src;
        if (!src) return;

        result.style.backgroundImage = 'url("' + src + '")';
        var bgW = img.offsetWidth * zoomFactor;
        var bgH = img.offsetHeight * zoomFactor;
        result.style.backgroundSize = bgW + 'px ' + bgH + 'px';

        lens.style.display = 'block';
        result.style.display = 'block';
    }

    function deactivateZoom() {
        lens.style.display = 'none';
        result.style.display = 'none';
    }

    function moveLens(e) {
        if (container.classList.contains('is-video')) return;
        var src = img.currentSrc || img.src;
        if (!src) return;

        var containerRect = container.getBoundingClientRect();
        var imgRect = img.getBoundingClientRect();

        var mouseX = e.clientX - imgRect.left;
        var mouseY = e.clientY - imgRect.top;

        if (mouseX < 0 || mouseX > img.offsetWidth || mouseY < 0 || mouseY > img.offsetHeight) {
            deactivateZoom();
            return;
        }

        var lensW = lens.offsetWidth || 180;
        var lensH = lens.offsetHeight || 180;

        var left = mouseX - lensW / 2;
        var top = mouseY - lensH / 2;

        if (left < 0) left = 0;
        if (top < 0) top = 0;
        if (left > img.offsetWidth - lensW) left = Math.max(0, img.offsetWidth - lensW);
        if (top > img.offsetHeight - lensH) top = Math.max(0, img.offsetHeight - lensH);

        var imgOffsetX = imgRect.left - containerRect.left;
        var imgOffsetY = imgRect.top - containerRect.top;

        lens.style.left = (imgOffsetX + left) + 'px';
        lens.style.top = (imgOffsetY + top) + 'px';
        lens.style.display = 'block';
        result.style.display = 'block';

        result.style.backgroundImage = 'url("' + src + '")';
        var bgW = img.offsetWidth * zoomFactor;
        var bgH = img.offsetHeight * zoomFactor;
        result.style.backgroundSize = bgW + 'px ' + bgH + 'px';

        var maxLeft = img.offsetWidth - lensW;
        var maxTop = img.offsetHeight - lensH;
        var ratioX = maxLeft > 0 ? (left / maxLeft) : 0.5;
        var ratioY = maxTop > 0 ? (top / maxTop) : 0.5;

        var bgX = -(ratioX * Math.max(0, bgW - result.offsetWidth));
        var bgY = -(ratioY * Math.max(0, bgH - result.offsetHeight));

        result.style.backgroundPosition = bgX + 'px ' + bgY + 'px';
    }

    container.addEventListener('mouseenter', activateZoom);
    container.addEventListener('mouseleave', deactivateZoom);
    container.addEventListener('mousemove', moveLens);
    img.addEventListener('load', function () {
        if (result.style.display === 'block') {
            activateZoom();
        }
    });
})();
</script>
<script nonce="{{ $cspNonce }}">
(function () {
    var pinInput = document.getElementById('pdpPincodeInput');
    var checkBtn = document.getElementById('pdpPincodeCheckBtn');
    var resultBox = document.getElementById('vrPdpPincodeResult');
    var errorBox = document.getElementById('vrPdpPincodeError');
    var dateEl = document.getElementById('vrPdpDeliveryDate');
    var noteEl = document.getElementById('vrPdpDispatchNote');
    var codText = document.getElementById('vrPdpCodText');
    var locationEl = document.getElementById('vrPdpPincodeLocation');

    if (!pinInput || !checkBtn) return;

    var token = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : '';

    function checkPincode(pin) {
        if (!pin || pin.length !== 6 || !/^\d{6}$/.test(pin)) {
            errorBox.textContent = 'Please enter a valid 6-digit postal pincode.';
            errorBox.classList.remove('d-none');
            if (resultBox) resultBox.classList.add('d-none');
            return;
        }

        errorBox.classList.add('d-none');
        checkBtn.disabled = true;
        checkBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

        fetch('{{ route('pincode.check') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ pincode: pin })
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            checkBtn.disabled = false;
            checkBtn.textContent = 'Change';

            if (!data.success || !data.serviceable) {
                errorBox.textContent = data.message || 'We are currently unable to deliver to this pincode.';
                errorBox.classList.remove('d-none');
                if (resultBox) resultBox.classList.add('d-none');
                locationEl.textContent = '';
                return;
            }

            errorBox.classList.add('d-none');
            if (resultBox) resultBox.classList.remove('d-none');
            dateEl.textContent = 'Delivery by ' + (data.estimated_delivery || '3-5 days');
            if (noteEl) {
                noteEl.textContent = data.dispatch_note || 'Dispatches within 24 hours';
            }
            locationEl.textContent = data.location_display ? data.location_display : '';
            if (codText) {
                codText.textContent = data.cod_available ? 'COD Available' : 'Prepaid Only';
                var codIcon = document.querySelector('#vrPdpCodBadge i');
                if (codIcon) {
                    codIcon.className = data.cod_available ? 'ri-checkbox-circle-fill' : 'ri-information-line';
                }
            }
            try { localStorage.setItem('vr_pincode', pin); } catch (e) {}
        })
        .catch(function () {
            checkBtn.disabled = false;
            checkBtn.textContent = 'Check';
            errorBox.textContent = 'Unable to check pincode. Please try again.';
            errorBox.classList.remove('d-none');
        });
    }

    checkBtn.addEventListener('click', function () {
        checkPincode(pinInput.value.trim());
    });

    pinInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            checkPincode(pinInput.value.trim());
        }
    });

    pinInput.addEventListener('input', function () {
        var val = this.value.replace(/\D/g, '').slice(0, 6);
        this.value = val;
        if (val.length === 6) {
            checkPincode(val);
        } else {
            if (resultBox) resultBox.classList.add('d-none');
            errorBox.classList.add('d-none');
            checkBtn.textContent = 'Check';
        }
    });

    var initialPin = pinInput.value.trim() || (function () {
        try { return localStorage.getItem('vr_pincode'); } catch (e) { return ''; }
    })();

    if (initialPin && initialPin.length === 6) {
        pinInput.value = initialPin;
        checkPincode(initialPin);
    }
})();

(function () {
    var form = document.getElementById('vrStockNotifyForm');
    if (!form) return;
    var btn = document.getElementById('vrStockNotifySubmit');
    var msg = document.getElementById('vrStockNotifyMsg');
    var phoneInput = document.getElementById('vrStockNotifyPhone');

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var phone = phoneInput.value.trim().replace(/\D/g, '');
        if (phone.length < 10) {
            msg.className = 'small mt-1.5 text-danger fw-semibold';
            msg.textContent = 'Please enter a valid 10-digit WhatsApp number.';
            return;
        }

        btn.disabled = true;
        btn.textContent = 'Registering...';

        var token = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : '{{ csrf_token() }}';

        fetch('{{ route('stock.notify') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                product_id: form.querySelector('input[name="product_id"]').value,
                product_variant_id: form.querySelector('input[name="product_variant_id"]').value,
                phone: phone
            })
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            msg.className = 'small mt-1.5 fw-semibold ' + (data.success ? 'text-success' : 'text-danger');
            msg.textContent = data.message;
            if (data.success) {
                btn.textContent = 'Subscribed';
            } else {
                btn.disabled = false;
                btn.textContent = 'Notify Me';
            }
        })
        .catch(function () {
            msg.className = 'small mt-1.5 fw-semibold text-danger';
            msg.textContent = 'Network error. Please try again.';
            btn.disabled = false;
            btn.textContent = 'Notify Me';
        });
    });
})();

// Marketplace Outbound Click Tracking (Amazon & Flipkart)
(function () {
    var mktBtns = document.querySelectorAll('.js-marketplace-click');
    if (!mktBtns.length) return;

    var trackUrl = @json(route('marketplace.click'));
    var prodId = {{ (int) $product->id }};
    var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    mktBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var mkt = btn.getAttribute('data-mkt');
            if (window.dataLayer) {
                window.dataLayer.push({
                    event: 'marketplace_click',
                    marketplace: mkt,
                    product_id: prodId,
                    product_name: {!! json_encode($product->name, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
                    product_sku: {!! json_encode($product->sku, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
                    product_price: {{ (float) $product->selling_price }}
                });
            }

            try {
                if (navigator.sendBeacon) {
                    var formData = new FormData();
                    formData.append('product_id', String(prodId));
                    formData.append('marketplace', mkt);
                    if (csrfToken) {
                        formData.append('_token', csrfToken);
                    }
                    navigator.sendBeacon(trackUrl, formData);
                } else if (window.fetch) {
                    fetch(trackUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            product_id: prodId,
                            marketplace: mkt,
                            _token: csrfToken
                        }),
                        keepalive: true
                    }).catch(function () {});
                }
            } catch (e) {
                // Non-blocking
            }
        });
    });
})();
</script>
@endpush

@if ($videoSrc)
@push('styles')
<link rel="stylesheet" href="{{ asset_version('vendor/plyr/plyr.css') }}">
@endpush
@push('scripts')
<script nonce="{{ $cspNonce }}">
window.vrPlyrIconUrl = "{{ asset('vendor/plyr/plyr.svg') }}";
</script>
<script nonce="{{ $cspNonce }}" src="{{ asset_version('vendor/plyr/plyr.min.js') }}"></script>
@endpush
@endif