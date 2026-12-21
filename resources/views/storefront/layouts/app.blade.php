<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="facebook-domain-verification" content="uiy2uo8dqx16mp5h2f784kpbs4ry53" />
    <meta name="vr-is-guest" content="{{ auth('web')->guest() ? '1' : '0' }}">
    <meta name="vr-pincode-check-url" content="{{ route('pincode.check') }}">
    <script nonce="{{ $cspNonce }}">window.vrPincodeCheckUrl = @json(route('pincode.check'));</script>
    @php
        $_seoTitle = trim((string) $__env->yieldContent('title'));
        $_brandName = store_name();
        $_escapedBrand = e($_brandName);
        if ($_seoTitle === '') {
            $_seoTitle = setting('meta_title') ? e(html_entity_decode(setting('meta_title'), ENT_QUOTES)) : $_escapedBrand;
        }
        if ($_seoTitle !== '' && $_seoTitle !== $_escapedBrand && mb_strpos($_seoTitle, $_escapedBrand) === false) {
            $_seoTitle .= ' - ' . $_escapedBrand;
        }
        $_ogTagline = (string) setting('store_tagline', 'PURE BY NATURE');
        $_ogDefault = $_brandName . ($_ogTagline !== '' ? ' - ' . $_ogTagline : '');
        if (setting('meta_title')) {
            $_ogDefault = (string) setting('meta_title');
        }
        $_canonicalOverride = trim((string) $__env->yieldContent('canonical'));
        $_canonical = canonical_url($_canonicalOverride !== '' ? $_canonicalOverride : null);
        $_ogImage = trim((string) $__env->yieldContent('og_image'));
        $_brandLogo = brand_logo_path();
        if ($_ogImage === '') {
            $_ogImage = image_url($_brandLogo, 'favicon.ico');
        }
        $_robots = trim((string) $__env->yieldContent('robots', 'index, follow'));
        $_indexable = ! str_contains($_robots, 'noindex');
    @endphp
    <title>{{ $_seoTitle }}</title>
    <meta name="description" content="@yield('meta_description', setting('meta_description'))">
    <meta name="keywords" content="@yield('meta_keywords', setting('meta_keywords'))">
    <meta name="robots" content="@yield('robots', 'index, follow')">
    <link rel="canonical" href="{{ $_canonical }}">
    <link rel="alternate" hreflang="en-IN" href="{{ $_canonical }}">
    <link rel="alternate" hreflang="x-default" href="{{ $_canonical }}">
    <meta property="og:title" content="@yield('og_title', $_ogDefault)">
    <meta property="og:description" content="@yield('og_description', setting('meta_description'))">
    <meta property="og:url" content="{{ $_canonical }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="{{ store_name() }}">
    <meta property="og:locale" content="en_IN">
    <meta property="og:image" content="{{ $_ogImage }}">
    <meta property="og:image:alt" content="@yield('og_image_alt', store_name())">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og_title', $_ogDefault)">
    <meta name="twitter:description" content="@yield('og_description', setting('meta_description'))">
    <meta name="twitter:image" content="{{ $_ogImage }}">
    <meta name="theme-color" content="#263D25">
    <link rel="icon" href="{{ brand_favicon_url() }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ brand_favicon_url() }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css">
    <link rel="stylesheet" href="{{ asset_version('css/storefront.css') }}">
    <link rel="stylesheet" href="{{ asset_version('css/vr-login-premium.css') }}">
    @php $srFastCheckout = app(\App\Services\ShiprocketCheckoutService::class); @endphp
    @if ($srFastCheckout->isEnabled())
        <link rel="stylesheet" href="{{ $srFastCheckout->uiStyleUrl() }}">
    @endif
    @stack('styles')
    @stack('head')
    <script nonce="{{ $cspNonce }}" type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "WebSite",
        "name": {!! json_encode(store_name(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
        "url": {!! json_encode(route('home'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
        "potentialAction": {
            "@type": "SearchAction",
            "target": {
                "@type": "EntryPoint",
                "urlTemplate": {!! json_encode(route('shop.index') . '?q={search_term_string}', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
            },
            "query-input": "required name=search_term_string"
        }
    }
    </script>
    <script nonce="{{ $cspNonce }}" type="application/ld+json">
    {!! organization_json_ld(image_url($_brandLogo, 'favicon.ico'), $_indexable) !!}
    </script>
    <!-- Clarity tracking code for https://vanriti.com/ -->
    <script nonce="{{ $cspNonce }}" type="text/javascript">
        (function(c,l,a,r,i,t,y){
            c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
            t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
            y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
        })(window, document, "clarity", "script", "z1t7pegozx");
    </script>
    <script nonce="{{ $cspNonce }}">
    window.dataLayer = window.dataLayer || [];
    </script>
    {{-- Password reset and forgot-password URLs carry a single-use reset token
         (and the phone flow's OTP confirmation happen inside the query string).
         Analytics containers must never run on those pages, so a token can't
         leak to GTM / Meta as part of the page URL. --}}
    @unless (request()->routeIs('password.request', 'password.otp.*', 'password.new', 'password.complete', 'password.reset'))
    @if (config('analytics.gtm_container_id'))
        <script nonce="{{ $cspNonce }}">
        (function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
        new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
        j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;
        j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;
        f.parentNode.insertBefore(j,f);
        })(window,document,'script','dataLayer','{{ config('analytics.gtm_container_id') }}');
        </script>
    @endif
    @if (setting('meta_pixel_id'))
        <script nonce="{{ $cspNonce }}">
        !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
        n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
        n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
        t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
        document,'script','https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', '{{ setting('meta_pixel_id') }}');
        fbq('track', 'PageView');
        </script>
        <noscript><img height="1" width="1" style="display:none"
        src="https://www.facebook.com/tr?id={{ setting('meta_pixel_id') }}&ev=PageView&noscript=1"
        /></noscript>
        <script nonce="{{ $cspNonce }}">
        // Centralised Meta browser event helper (M3.2). Observational only: it
        // verifies fbq exists, fails silently, and never alters commerce flow.
        window.vrMeta = (function () {
            function fire(event, payload, opts) {
                try {
                    if (typeof window.fbq !== 'function') {
                        return false;
                    }
                    window.fbq('track', event, payload || {}, opts || {});
                    return true;
                } catch (e) {
                    return false;
                }
            }

            function ecommerceOf(analytics) {
                if (!analytics) {
                    return null;
                }
                return analytics.ecommerce ? analytics.ecommerce : analytics;
            }

            function round2(value) {
                var n = Number(value);
                return isNaN(n) ? 0 : Math.round((n + Number.EPSILON) * 100) / 100;
            }

            // Builds the Meta AddToCart payload from the authoritative server
            // GA4 add_to_cart analytics payload (SKU/quantity/price/value are
            // all resolved server-side). Returns null when no valid SKU exists.
            function fromGa4AddToCart(analytics) {
                var ecommerce = ecommerceOf(analytics);
                if (!ecommerce || !Array.isArray(ecommerce.items) || ecommerce.items.length === 0) {
                    return null;
                }
                var item = ecommerce.items[0];
                if (!item || item.item_id === undefined || item.item_id === null || item.item_id === '') {
                    return null;
                }
                var quantity = Math.max(1, parseInt(item.quantity, 10) || 1);
                var price = parseFloat(item.price) || 0;

                return {
                    content_ids: [String(item.item_id)],
                    content_type: 'product',
                    content_name: item.item_name || '',
                    value: round2(ecommerce.value !== undefined ? ecommerce.value : price * quantity),
                    currency: ecommerce.currency || 'INR',
                    contents: [
                        { id: String(item.item_id), quantity: quantity, item_price: price }
                    ]
                };
            }

            function track(event, payload, opts) {
                return fire(event, payload, opts);
            }

            function trackAddToCartFromGa4(analytics) {
                var payload = fromGa4AddToCart(analytics);
                if (!payload) {
                    return false;
                }
                return fire('AddToCart', payload, {});
            }

            return {
                track: track,
                trackAddToCartFromGa4: trackAddToCartFromGa4
            };
        })();
        </script>
    @endif
    @php
        $_openAiPixelId = trim((string) (setting('openai_pixel_id') ?: config('openai_ads.pixel_id', '')));
    @endphp
    @if ($_openAiPixelId !== '')
        <script nonce="{{ $cspNonce }}">
        !function(w,d,s,u){if(w.oaiq)return;var q=function(){q.q.push(arguments)};q.q=[];w.oaiq=q;
        var js=d.createElement(s);js.async=!0;js.src=u;var f=d.getElementsByTagName(s)[0];
        f.parentNode.insertBefore(js,f);}(window,document,'script','https://bzrcdn.openai.com/sdk/oaiq.min.js');
        oaiq("init", { pixelId: "{{ $_openAiPixelId }}" });
        oaiq("measure", "page_viewed");
        </script>
        <script nonce="{{ $cspNonce }}">
        window.vrOpenAi = (function () {
            function fire(event, payload, opts) {
                try {
                    if (typeof window.oaiq !== 'function') {
                        return false;
                    }
                    window.oaiq("measure", event, payload || {}, opts || {});
                    return true;
                } catch (e) {
                    return false;
                }
            }

            function trackAddToCartFromGa4(analytics) {
                if (!analytics) return false;
                var ecommerce = analytics.ecommerce ? analytics.ecommerce : analytics;
                if (!ecommerce || !Array.isArray(ecommerce.items) || ecommerce.items.length === 0) {
                    return false;
                }
                var item = ecommerce.items[0];
                if (!item || item.item_id === undefined || item.item_id === null || item.item_id === '') {
                    return false;
                }
                var quantity = Math.max(1, parseInt(item.quantity, 10) || 1);
                var unitPrice = parseFloat(item.price) || 0;
                var unitPaise = Math.round(unitPrice * 100);
                var totalPaise = Math.round((ecommerce.value !== undefined ? parseFloat(ecommerce.value) : unitPrice * quantity) * 100);

                var payload = {
                    type: "contents",
                    amount: totalPaise,
                    currency: ecommerce.currency || "INR",
                    contents: [
                        {
                            id: String(item.item_id),
                            name: String(item.item_name || ''),
                            quantity: quantity,
                            amount: unitPaise
                        }
                    ]
                };

                return fire("items_added", payload);
            }

            return {
                fire: fire,
                track: fire,
                trackAddToCartFromGa4: trackAddToCartFromGa4
            };
        })();
        </script>
    @endif
    @endunless
</head>
<body class="has-mobile-bar">
    @if (config('analytics.gtm_container_id'))
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ config('analytics.gtm_container_id') }}"
        height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    @endif
    @include('storefront.partials.header')

    <main>
        @if (session('success'))
            <div class="container mt-3">
                <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        @endif
        @if (session('error'))
            <div class="container mt-3">
                <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        @endif
        @if (! empty($errors) && $errors->any())
            <script nonce="{{ $cspNonce }}" type="application/json" id="vrValidationErrors">{!! json_encode($errors->getMessages(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
        @endif

        @yield('content')
    </main>
    @include('storefront.partials.login-modal')
    @include('storefront.partials.cart-drawer')
    @include('storefront.partials.search-modal')
    @include('storefront.partials.push-prompt')
    @include('storefront.partials.whatsapp-button')
    @include('storefront.partials.footer')

    {{-- Guest flag is in <head> as meta[name="vr-is-guest"]; CartController/WishlistController remain authoritative. --}}

    <script defer nonce="{{ $cspNonce }}" src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script defer nonce="{{ $cspNonce }}" src="{{ asset_version('js/storefront.js') }}"></script>
    <script defer nonce="{{ $cspNonce }}" src="{{ asset_version('js/vr-login-modal.js') }}"></script>
    <script nonce="{{ $cspNonce }}">
    (function () {
        var nav = document.getElementById('vrNavbar');
        if (nav) {
            window.addEventListener('scroll', function () {
                nav.classList.toggle('scrolled', window.scrollY > 20);
            }, { passive: true });
        }

        if ('IntersectionObserver' in window) {
            var items = document.querySelectorAll('.vr-animate-in, .vr-stagger');
            if (items.length) {
                var obs = new IntersectionObserver(function (entries) {
                    entries.forEach(function (e) {
                        if (e.isIntersecting) {
                            e.target.classList.add('vr-visible');
                            obs.unobserve(e.target);
                        }
                    });
                }, { threshold: 0.12 });
                items.forEach(function (el) { obs.observe(el); });
            }
        }
    })();
    </script>
    <script nonce="{{ $cspNonce }}">
    (function () {
        var el = document.getElementById('vrValidationErrors');
        if (!el) return;
        try {
            var errors = JSON.parse(el.textContent);
        } catch (e) { return; }
        if (typeof window.vrInlineErrors === 'function') {
            window.vrInlineErrors(errors);
        }
    })();
    </script>
    @php $pendingAddToCart = session()->pull('pending_add_to_cart'); @endphp
    @if ($pendingAddToCart)
        <script nonce="{{ $cspNonce }}">
        window.dataLayer.push({!! json_encode($pendingAddToCart, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!});
        @if (setting('meta_pixel_id'))
        window.vrMeta.trackAddToCartFromGa4({!! json_encode($pendingAddToCart['ecommerce'] ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!});
        @endif
        </script>
    @endif
    @php
        $pendingRefundUserId = auth('web')->id();
        $pendingRefundEvents = $pendingRefundUserId
            ? cache()->pull(\App\Services\RefundService::PENDING_REFUND_CACHE_KEY.$pendingRefundUserId)
            : null;
    @endphp
    @if (! empty($pendingRefundEvents) && is_array($pendingRefundEvents))
        @foreach ($pendingRefundEvents as $pendingRefundEvent)
            <script nonce="{{ $cspNonce }}">
            window.dataLayer.push({!! json_encode($pendingRefundEvent, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!});
            </script>
        @endforeach
    @endif
    @php $srFastCheckoutBody = app(\App\Services\ShiprocketCheckoutService::class); @endphp
    @if ($srFastCheckoutBody->isEnabled())
        <script defer src="{{ $srFastCheckoutBody->uiScriptUrl() }}"></script>
    @endif
    <script nonce="{{ $cspNonce }}">
    (function () {
        var fastEnabled = @json($srFastCheckoutBody->isEnabled());
        var sessionUrl = @json(route('fast-checkout.session'));
        var fallbackBase = @json(route('fast-checkout.fallback'));
        var checkoutUrl = @json(route('cart.index'));

        window.vrFastCheckoutEnabled = !!fastEnabled;

        window.addEventListener('popstate', function () {
            var overlays = document.querySelectorAll('#fastrr-checkout-container, .fastrr-checkout-modal, [id*="fastrr"], [class*="fastrr-modal"], iframe[src*="fastrr"], iframe[src*="shiprocket"]');
            if (overlays.length > 0) {
                overlays.forEach(function (el) {
                    if (el.tagName === 'IFRAME' && el.parentElement && el.parentElement !== document.body) {
                        el.parentElement.remove();
                    } else {
                        el.remove();
                    }
                });
                document.body.style.overflow = '';
                document.documentElement.style.overflow = '';
            }
        });

        window.vrLaunchFastCheckout = function (event, opts, btn) {
            opts = opts || {};
            var mode = opts.mode || (opts.productId ? 'buy_now' : 'cart');
            var fallbackUrl = opts.fallbackUrl || (mode === 'buy_now' && opts.productId
                ? fallbackBase + '?product_id=' + encodeURIComponent(opts.productId)
                    + (opts.variantId ? '&variant_id=' + encodeURIComponent(opts.variantId) : '')
                    + '&quantity=' + encodeURIComponent(opts.quantity || 1)
                : checkoutUrl);

            if (!window.vrFastCheckoutEnabled) {
                window.location.href = fallbackUrl;
                return false;
            }

            if (event && typeof event.preventDefault === 'function') {
                event.preventDefault();
            }

            var origHtml = btn ? btn.innerHTML : null;
            if (btn) {
                if (btn.disabled) return false;
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Loading...';
            }

            var restoreBtn = function () {
                if (btn && origHtml !== null) {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            };

            var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            fetch(sessionUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({
                    mode: mode,
                    product_id: opts.productId ? parseInt(opts.productId, 10) : null,
                    variant_id: opts.variantId ? parseInt(opts.variantId, 10) : null,
                    quantity: opts.quantity ? parseInt(opts.quantity, 10) : 1
                })
            })
            .then(function (r) { return r.json().catch(function () { return {}; }); })
            .then(function (data) {
                restoreBtn();
                var targetFallback = (data && data.fallback_url) ? data.fallback_url : fallbackUrl;

                if (data && data.success && data.token && window.HeadlessCheckout && typeof window.HeadlessCheckout.addToCart === 'function') {
                    var openOffcanvas = document.querySelector('.offcanvas.show');
                    if (openOffcanvas && window.bootstrap && window.bootstrap.Offcanvas) {
                        var drawerInstance = window.bootstrap.Offcanvas.getInstance(openOffcanvas);
                        if (drawerInstance) drawerInstance.hide();
                    }
                    if (window.history && typeof window.history.pushState === 'function') {
                        window.history.pushState({ vrFastCheckoutOpen: true }, '', window.location.href);
                    }
                    window.HeadlessCheckout.addToCart(event || window.event, data.token, {
                        fallbackUrl: targetFallback,
                        isInitiatedFromApp: false
                    });
                    return;
                }

                if (data && data.enabled === true && (!data.success || !window.HeadlessCheckout)) {
                    var errText = (data && data.message)
                        ? data.message
                        : 'Shiprocket Fast Checkout could not load right now. Please try again.';
                    if (typeof window.vrToast === 'function') {
                        window.vrToast(errText, 'error');
                    } else {
                        alert(errText);
                    }
                    return;
                }

                if (typeof opts.onFallback === 'function') {
                    opts.onFallback(targetFallback);
                } else {
                    window.location.href = targetFallback;
                }
            })
            .catch(function () {
                restoreBtn();
                if (typeof opts.onFallback === 'function') {
                    opts.onFallback(fallbackUrl);
                } else {
                    window.location.href = fallbackUrl;
                }
            });

            return true;
        };

        document.addEventListener('click', function (e) {
            var btn = e.target && e.target.closest ? e.target.closest('.js-card-buy-now') : null;
            if (!btn || btn.disabled) return;

            e.preventDefault();
            e.stopPropagation();

            var productId = btn.getAttribute('data-product-id');
            var variantId = btn.getAttribute('data-variant-id');
            var fallbackUrl = btn.getAttribute('data-fallback-url');
            var card = btn.closest('.vr-card');
            var qtyInput = card ? card.querySelector('.js-card-qty-form input[name="quantity"]') : null;
            var qty = qtyInput && !card.querySelector('.js-qty-wrap')?.classList.contains('d-none')
                ? (parseInt(qtyInput.value || '1', 10) || 1)
                : (parseInt(btn.getAttribute('data-quantity') || '1', 10) || 1);

            window.vrLaunchFastCheckout(e, {
                mode: 'buy_now',
                productId: productId,
                variantId: variantId || null,
                quantity: qty,
                fallbackUrl: fallbackUrl
            }, btn);
        });
    })();
    </script>
    @stack('scripts')
    <script id="merchantWidgetScript" src="https://www.gstatic.com/shopping/merchant/merchantwidget.js" defer nonce="{{ $cspNonce }}"></script>
    <script nonce="{{ $cspNonce }}">
        document.getElementById('merchantWidgetScript')?.addEventListener('load', function () {
            if (window.merchantwidget) {
                window.merchantwidget.start({
                    merchant_id: 5871190159,
                    position: 'BOTTOM_LEFT',
                    region: 'IN'
                });
            }
        });
    </script>
</body>
</html>