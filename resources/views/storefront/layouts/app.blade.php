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
    <script nonce="{{ $cspNonce }}">
    document.addEventListener('click', function(e) {
        var trigger = e.target.closest('[data-vr-redirect]');
        if (trigger) {
            window.vrAfterLoginRedirect = trigger.getAttribute('data-vr-redirect');
        }
    });
    </script>
    @if(!request()->routeIs('games.*'))
    <style>
        @keyframes vrPopIn { 0% { transform: scale(.7); opacity: 0; } 70% { transform: scale(1.06); opacity: 1; } 100% { transform: scale(1); } }
        @keyframes vrFloat { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-6px); } }
        @keyframes vrConfettiFall { 0% { transform: translateY(-20px) rotate(0deg); opacity: 1; } 100% { transform: translateY(160px) rotate(360deg); opacity: 0; } }
        @keyframes vrBalloonFloat { 0% { transform: translateY(120px) scale(.7); opacity: 0; } 15% { opacity: .95; } 100% { transform: translateY(-220px) scale(1.05); opacity: 0; } }
        @keyframes vrBoxLidOpen { 0% { transform: translateY(0) rotate(0deg); } 40% { transform: translateY(-16px) rotate(-14deg); } 70% { transform: translateY(-12px) rotate(8deg); } 100% { transform: translateY(-14px) rotate(-6deg); } }
        @keyframes vrPopperBlast { 0% { transform: scale(0) translate(0, 0); opacity: 1; } 60% { opacity: 1; } 100% { transform: scale(1.3) translate(var(--tx, 40px), var(--ty, -60px)); opacity: 0; } }
        .vr-congrats-anim { animation: vrPopIn .45s ease-out; }
        .vr-trophy-float { animation: vrFloat 2s ease-in-out infinite; display: inline-block; }
        .vr-confetti-dot { position: absolute; width: 8px; height: 8px; border-radius: 2px; animation: vrConfettiFall 2.2s linear infinite; pointer-events: none; }
        .vr-balloon { position: absolute; bottom: -20px; width: 22px; height: 28px; border-radius: 50% 50% 50% 50% / 45% 45% 55% 55%; animation: vrBalloonFloat 3.4s ease-out infinite; pointer-events: none; z-index: 1; }
        .vr-balloon::after { content: ''; position: absolute; bottom: -10px; left: 50%; width: 1px; height: 10px; background: rgba(0,0,0,.25); }
        .vr-surprise-box { display: inline-block; position: relative; font-size: 2.2rem; color: #15803d; }
        .vr-surprise-lid { display: inline-block; animation: vrBoxLidOpen 1.4s ease-in-out infinite alternate; }
        .vr-popper-spark { position: absolute; width: 8px; height: 8px; border-radius: 50%; animation: vrPopperBlast 1.2s ease-out infinite; pointer-events: none; z-index: 2; }
        .vr-celeb-layer { position: absolute; inset: 0; overflow: hidden; pointer-events: none; z-index: 1; }
        .vr-ribbon { position: absolute; top: -18px; width: 8px; height: 18px; border-radius: 2px; animation: vrConfettiFall 2.4s linear infinite; }
        .vr-balloon-emoji { position: absolute; bottom: -30px; font-size: 1.7rem; animation: vrBalloonFloat 3.2s ease-out infinite; }
        .vr-popper-emoji { position: absolute; font-size: 1.6rem; animation: vrPopperBlast 1.3s ease-out infinite; }
        .vr-fv-box { cursor: pointer; border: 2px dashed #263D25; border-radius: 14px; padding: 14px 8px; transition: transform .2s, background .2s; background: #f8faf8; }
        .vr-fv-box:hover { transform: translateY(-3px); background: #eaf3ea; }
        .vr-fv-wheel { width: 180px; height: 180px; border-radius: 50%; margin: 0 auto 14px; border: 6px solid #f59e0b; box-shadow: 0 8px 24px rgba(245,158,11,.35); background: conic-gradient(#ef4444 0 60deg, #f59e0b 60deg 120deg, #10b981 120deg 180deg, #3b82f6 180deg 240deg, #8b5cf6 240deg 300deg, #ec4899 300deg 360deg); transition: transform 2.4s cubic-bezier(.17,.67,.12,.99); position: relative; }
        .vr-fv-wheel::after { content: ''; position: absolute; top: 50%; left: 50%; width: 22px; height: 22px; background: #fff; border: 4px solid #f59e0b; border-radius: 50%; transform: translate(-50%, -50%); box-shadow: 0 2px 6px rgba(0,0,0,.25); }
    </style>
    <div class="modal fade" id="vrFirstVisitGamesModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mx-auto" style="max-width:340px;">
            <div class="modal-content text-center p-4 position-relative" style="border-radius:20px;border:3px solid #f59e0b;background:linear-gradient(135deg,#fffbeb 0%,#f0fdf4 50%,#eff6ff 100%);box-shadow:0 20px 50px rgba(245,158,11,.25);">
                <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close"></button>
                <div id="vrFvGameStage">
                    <span class="badge bg-success-subtle text-success mb-2" id="vrFvGameBadge">Play &amp; Win</span>
                    <h4 class="fw-bold mb-1" id="vrFvGameTitle">Try Your Luck!</h4>
                    <p class="text-muted small mb-3" id="vrFvGameSub">Play now to unlock a secret reward.</p>
                    <div id="vrFvGameBody"></div>
                </div>
                <div id="vrFvRewardStage" class="d-none text-center position-relative" style="margin:-1.5rem;border-radius:20px;overflow:visible;">
                    <div class="vr-celeb-layer" id="vrFvCelebLayer" style="z-index:10;inset:-30px;"></div>
                    <div class="overflow-hidden bg-white" style="border-radius:20px;">
                        <div class="position-relative d-flex align-items-start justify-content-center p-3" style="height:300px;background:linear-gradient(135deg,#1e3a24 0%,#15803d 100%);">
                            <img id="vrFvRewardImg" src="" alt="Reward" class="d-none" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:0;">
                            <div style="position:absolute;inset:0;background:rgba(21,128,61,0.32);z-index:1;"></div>
                            <span class="badge rounded-pill bg-white text-success fw-bold px-3 py-2 shadow-sm position-relative" style="z-index:2;font-size:0.75rem;letter-spacing:.5px;">🎁 YOU WON A REWARD!</span>
                            <div class="fs-1 text-white position-relative align-self-center d-none" id="vrFvRewardIcon" style="z-index:2;"><i class="bi bi-gift-fill"></i></div>
                        </div>
                        <div class="p-3">
                            <h6 class="fw-bold text-dark mb-1" id="vrFvRewardTitle">You Won!</h6>
                            <p class="text-muted mb-2" style="font-size:0.78rem;" id="vrFvRewardSub"></p>
                            @auth('web')
                                <button type="button" class="btn btn-sm btn-vr w-100 rounded-pill py-1.5 fw-semibold mb-1" id="vrFvClaimAuthBtn">Claim Reward</button>
                            @else
                                <button type="button" class="btn btn-sm btn-vr w-100 rounded-pill py-1.5 fw-semibold mb-1" id="vrFvClaimGuestBtn">Claim Reward</button>
                            @endauth
                            <button type="button" class="btn btn-sm btn-link text-muted text-decoration-none p-0" style="font-size:0.78rem;" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="vrGameCongratsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mx-auto" style="max-width:340px;">
            <div class="modal-content text-center p-0 border-0 position-relative vr-congrats-anim" style="border-radius:24px;box-shadow:0 25px 60px rgba(0,0,0,.35);overflow:visible;">
                <div class="vr-celeb-layer" style="z-index:10;inset:-30px;">
                    <div class="vr-confetti-dot" style="left:12%;background:#f59e0b;animation-delay:0s;"></div>
                    <div class="vr-confetti-dot" style="left:28%;background:#ec4899;animation-delay:.3s;"></div>
                    <div class="vr-confetti-dot" style="left:48%;background:#10b981;animation-delay:.6s;"></div>
                    <div class="vr-confetti-dot" style="left:68%;background:#ef4444;animation-delay:.2s;"></div>
                    <div class="vr-confetti-dot" style="left:85%;background:#3b82f6;animation-delay:.5s;"></div>
                    <div class="vr-balloon" style="left:8%;background:#ef4444;animation-delay:0s;"></div>
                    <div class="vr-balloon" style="left:22%;background:#f59e0b;animation-delay:.7s;"></div>
                    <div class="vr-balloon" style="left:76%;background:#10b981;animation-delay:.3s;"></div>
                    <div class="vr-balloon" style="left:88%;background:#3b82f6;animation-delay:1s;"></div>
                    <div class="vr-popper-spark" style="left:15%;top:25%;background:#f59e0b;--tx:-45px;--ty:-55px;"></div>
                    <div class="vr-popper-spark" style="left:85%;top:25%;background:#10b981;--tx:45px;--ty:-55px;animation-delay:.25s;"></div>
                </div>
                <div class="overflow-hidden bg-white" style="border-radius:24px;">
                    <div class="position-relative d-flex align-items-start justify-content-center p-3" style="height:290px;background:linear-gradient(135deg,#1e3a24 0%,#15803d 100%);">
                        <img id="vrCgImg" src="" alt="Reward" class="d-none" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:0;">
                        <div style="position:absolute;inset:0;background:rgba(21,128,61,0.32);z-index:1;"></div>
                        <span class="badge rounded-pill bg-white text-success fw-bold px-3 py-2 shadow-sm position-relative" style="z-index:2;font-size:0.75rem;letter-spacing:.5px;">🎁 CONGRATULATIONS!</span>
                        <div class="fs-1 text-warning position-relative align-self-center d-none" id="vrCgIcon" style="z-index:2;"><i class="bi bi-trophy-fill"></i></div>
                        <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close" style="z-index:3;"></button>
                    </div>
                    <div class="p-3">
                        <h6 class="fw-bold text-dark mb-1" id="vrCgRewardTitle">Your reward is unlocked!</h6>
                        <div class="rounded-3 p-2 my-2 bg-light" style="border:1.5px dashed #15803d;">
                            <div class="text-muted" style="font-size:0.68rem;letter-spacing:.5px;text-transform:uppercase;">Coupon Code</div>
                            <div class="fs-5 fw-bold text-success font-monospace mb-1" id="vrCgCode">---</div>
                            <button type="button" class="btn btn-sm btn-dark rounded-pill px-3 py-1" style="font-size:0.75rem;" id="vrCgCopyBtn"><i class="bi bi-clipboard me-1"></i>Copy Coupon Code</button>
                        </div>
                        <p class="text-muted mb-2" style="font-size:0.75rem;">
                            Saved in your dashboard ·
                            <a href="{{ route('account.coupons') }}" class="fw-semibold text-success text-decoration-underline">My Coupons</a>
                        </p>
                        <button type="button" class="btn btn-sm btn-vr w-100 rounded-pill py-1.5 fw-semibold" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/vr-spin-wheel.js') }}?v=1.3" nonce="{{ $cspNonce }}"></script>
    <script nonce="{{ $cspNonce }}">
    (function() {
        var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        var previewUrl = @json(route('games.preview'));
        var claimUrl = @json(route('games.claim'));
        var hasPendingReward = @json((bool) (auth('web')->check() && session()->has('pending_game_reward')));
        @php
            $fvPopupCfg = \Illuminate\Support\Facades\Cache::remember('vr_games_popup_config_v2', 300, function () {
                $ings = \App\Models\Ingredient::limit(20)->get(['name', 'image'])->map(fn($i) => [
                    'name' => $i->name,
                    'image' => $i->image ? image_url($i->image) : null,
                ])->values()->all();

                $spinSlices = \App\Models\GameReward::where('game_type', 'spin_wheel')
                    ->where('is_active', true)
                    ->get(['id', 'title', 'subtitle', 'color', 'image'])
                    ->map(fn($r) => [
                        'id' => $r->id,
                        'title' => $r->title,
                        'subtitle' => $r->subtitle,
                        'color' => $r->color,
                        'image' => $r->image ? image_url($r->image) : null,
                    ])->values()->all();

                $cfg = [];
                foreach (array_keys(\App\Models\GameReward::GAME_TYPES) as $gt) {
                    $cfg[$gt] = json_decode((string) \App\Models\Setting::where('key', 'games_config_' . $gt)->value('value'), true) ?: [];
                }

                if (!empty($cfg['mystery_box']['boxes'])) {
                    foreach ($cfg['mystery_box']['boxes'] as &$b) {
                        $b['image_url'] = !empty($b['image']) ? image_url($b['image']) : null;
                    }
                    unset($b);
                }

                return [
                    'cfg' => $cfg,
                    'spinSlices' => $spinSlices,
                    'ings' => count($ings) >= 2 ? $ings : [['name' => 'Amla', 'image' => null], ['name' => 'Neem', 'image' => null], ['name' => 'Tulsi', 'image' => null]],
                ];
            });
            $fvPool = $fvPopupCfg['ings'];
            shuffle($fvPool);
            $fvMemCards = [$fvPool[0], $fvPool[1], $fvPool[0], $fvPool[2] ?? $fvPool[1]];
            shuffle($fvMemCards);
        @endphp
        var fvGameCfg = @json($fvPopupCfg['cfg']);
        var fvSpinSlices = @json($fvPopupCfg['spinSlices']);
        var fvMemCards = @json($fvMemCards);

        function vrLaunchCelebration(layerId) {
            var layer = document.getElementById(layerId);
            if (!layer) return;
            layer.innerHTML = '';
            var colors = ['#ef4444', '#f59e0b', '#10b981', '#3b82f6', '#8b5cf6', '#ec4899'];
            for (var i = 0; i < 18; i++) {
                var rib = document.createElement('div');
                rib.className = 'vr-ribbon';
                rib.style.left = (Math.random() * 94 + 3) + '%';
                rib.style.background = colors[i % colors.length];
                rib.style.animationDelay = (Math.random() * 1.4).toFixed(2) + 's';
                rib.style.transform = 'rotate(' + Math.floor(Math.random() * 360) + 'deg)';
                layer.appendChild(rib);
            }
            for (var b = 0; b < 6; b++) {
                var bal = document.createElement('div');
                bal.className = 'vr-balloon-emoji';
                bal.textContent = '🎈';
                bal.style.left = (8 + b * 16) + '%';
                bal.style.animationDelay = (b * 0.35).toFixed(2) + 's';
                layer.appendChild(bal);
            }
            [['🎉', '15%', '30%', '-40px', '-50px'], ['🎊', '80%', '30%', '40px', '-50px'], ['✨', '50%', '20%', '0px', '-55px']].forEach(function(p, idx) {
                var pop = document.createElement('div');
                pop.className = 'vr-popper-emoji';
                pop.textContent = p[0];
                pop.style.left = p[1];
                pop.style.top = p[2];
                pop.style.setProperty('--tx', p[3]);
                pop.style.setProperty('--ty', p[4]);
                pop.style.animationDelay = (idx * 0.25) + 's';
                layer.appendChild(pop);
            });
        }

        function showCongratsModal(data) {
            var r = data.reward || {};
            var titleEl = document.getElementById('vrCgRewardTitle');
            var codeEl = document.getElementById('vrCgCode');
            if (titleEl) titleEl.textContent = (r.title || data.reward_title || 'Reward unlocked!') + (r.expires_at ? ' (Valid till ' + r.expires_at + ')' : '');
            if (codeEl) codeEl.textContent = r.coupon_code || data.coupon_code || '---';
            var cgImg = document.getElementById('vrCgImg');
            var cgIcon = document.getElementById('vrCgIcon');
            if (cgImg && cgIcon) {
                if (r.image) {
                    cgImg.src = r.image;
                    cgImg.classList.remove('d-none');
                    cgImg.style.display = 'block';
                    cgIcon.classList.add('d-none');
                } else {
                    cgImg.classList.add('d-none');
                    cgIcon.classList.remove('d-none');
                }
            }
            var cgEl = document.getElementById('vrGameCongratsModal');
            if (cgEl && window.bootstrap) {
                new bootstrap.Modal(cgEl).show();
            }
        }

        document.getElementById('vrCgCopyBtn')?.addEventListener('click', function() {
            var code = document.getElementById('vrCgCode')?.textContent?.trim() || '';
            if (!code || code === '---') return;
            navigator.clipboard?.writeText(code);
            this.innerHTML = '<i class="bi bi-check2 me-1"></i>Copied!';
        });

        function claimPendingReward() {
            fetch(claimUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({})
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.ok || data.already_played) {
                    showCongratsModal(data);
                }
            })
            .catch(function() {});
        }

        if (hasPendingReward) {
            setTimeout(claimPendingReward, 400);
        }

        document.getElementById('vrFvClaimGuestBtn')?.addEventListener('click', function() {
            var fvEl = document.getElementById('vrFirstVisitGamesModal');
            if (fvEl && window.bootstrap) {
                bootstrap.Modal.getInstance(fvEl)?.hide();
            }
            window.vrAfterLoginRedirect = window.location.href;
            var loginEl = document.getElementById('vrLoginModal');
            if (loginEl && window.bootstrap) {
                new bootstrap.Modal(loginEl).show();
            }
        });

        document.getElementById('vrFvClaimAuthBtn')?.addEventListener('click', function() {
            var fvEl = document.getElementById('vrFirstVisitGamesModal');
            if (fvEl && window.bootstrap) {
                bootstrap.Modal.getInstance(fvEl)?.hide();
            }
            claimPendingReward();
        });

        function triggerPreview(gameType, rewardId) {
            fetch(previewUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ game_type: gameType, reward_id: rewardId || null })
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.ok || !data.reward) return;
                try { localStorage.setItem('vr_games_popup_played', '1'); } catch (e) {}
                document.getElementById('vrFvGameStage')?.classList.add('d-none');
                document.getElementById('vrFvRewardStage')?.classList.remove('d-none');
                vrLaunchCelebration('vrFvCelebLayer');
                document.getElementById('vrFvRewardTitle').textContent = 'You Won: ' + data.reward.title;
                document.getElementById('vrFvRewardSub').textContent = data.reward.subtitle || 'Login with WhatsApp OTP to claim your coupon code!';
                var fvImg = document.getElementById('vrFvRewardImg');
                var fvIcon = document.getElementById('vrFvRewardIcon');
                if (fvImg && fvIcon) {
                    if (data.reward.image) {
                        fvImg.src = data.reward.image;
                        fvImg.classList.remove('d-none');
                        fvImg.style.display = 'block';
                        fvIcon.classList.add('d-none');
                    } else {
                        fvImg.classList.add('d-none');
                        fvIcon.classList.remove('d-none');
                    }
                }
            })
            .catch(function() {});
        }

        function getEnabledGames() {
            return ['spin_wheel', 'scratch_card', 'mystery_box', 'memory_match', 'quiz'].filter(function(g) {
                return (fvGameCfg[g] || {}).is_enabled !== false;
            });
        }

        function renderRandomGame() {
            var games = getEnabledGames();
            if (!games.length) return false;
            var pick = games[Math.floor(Math.random() * games.length)];
            var fvDlg = document.querySelector('#vrFirstVisitGamesModal .modal-dialog');
            if (fvDlg) fvDlg.style.maxWidth = (pick === 'spin_wheel') ? '580px' : '340px';
            var title = document.getElementById('vrFvGameTitle');
            var sub = document.getElementById('vrFvGameSub');
            var body = document.getElementById('vrFvGameBody');
            if (!body) return;
            var gCfg = fvGameCfg[pick] || {};

            if (pick === 'spin_wheel') {
                title.textContent = gCfg.modal_title || 'Spin & Win Wheel';
                sub.textContent = gCfg.modal_desc || 'Tap Spin Now in the center of the wheel!';
                body.innerHTML = '<div id="vrFvWheelMount" class="py-1"></div>';
                var wMount = document.getElementById('vrFvWheelMount');
                if (wMount && window.vrRenderSpinWheel) {
                    window.vrRenderSpinWheel(wMount, fvSpinSlices, {
                        onSpin: function(api) {
                            fetch(previewUrl, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                                body: JSON.stringify({ game_type: 'spin_wheel' })
                            })
                            .then(function(r) { return r.json(); })
                            .then(function(data) {
                                if (!data.ok || !data.reward) { api.reset(); return; }
                                api.spinTo(data.reward.id, function() {
                                    try { localStorage.setItem('vr_games_popup_played', '1'); } catch (e) {}
                                    var fvDlg = document.querySelector('#vrFirstVisitGamesModal .modal-dialog');
                                    if (fvDlg) fvDlg.style.maxWidth = '340px';
                                    document.getElementById('vrFvGameStage')?.classList.add('d-none');
                                    document.getElementById('vrFvRewardStage')?.classList.remove('d-none');
                                    vrLaunchCelebration('vrFvCelebLayer');
                                    document.getElementById('vrFvRewardTitle').textContent = 'You Won: ' + data.reward.title;
                                    document.getElementById('vrFvRewardSub').textContent = data.reward.subtitle || 'Login with WhatsApp OTP to claim your coupon code!';
                                    var fvImg = document.getElementById('vrFvRewardImg');
                                    var fvIcon = document.getElementById('vrFvRewardIcon');
                                    if (fvImg && fvIcon) {
                                        if (data.reward.image) {
                                            fvImg.src = data.reward.image;
                                            fvImg.classList.remove('d-none');
                                            fvImg.style.display = 'block';
                                            fvIcon.classList.add('d-none');
                                        } else {
                                            fvImg.classList.add('d-none');
                                            fvIcon.classList.remove('d-none');
                                        }
                                    }
                                });
                            })
                            .catch(function() { api.reset(); });
                        }
                    });
                }
            } else if (pick === 'scratch_card') {
                title.textContent = gCfg.modal_title || 'Scratch & Win Card';
                sub.textContent = gCfg.modal_desc || 'Scratch the card below to reveal your reward!';
                var scColor = gCfg.scratch_color || '#d49b24';
                var scText = gCfg.scratch_text || 'Scratch Here to Reveal!';
                body.innerHTML = '<div class="position-relative mx-auto rounded-3 overflow-hidden border" style="width:260px;height:130px;background:#f0fdf4;"><div class="d-flex align-items-center justify-content-center h-100 fw-bold text-success">🎁 Revealing Your Prize...</div><canvas id="vrFvScratchCanvas" width="260" height="130" style="position:absolute;inset:0;cursor:crosshair;touch-action:none;"></canvas></div>';
                var canvas = document.getElementById('vrFvScratchCanvas');
                if (canvas) {
                    var ctx = canvas.getContext('2d');
                    ctx.fillStyle = scColor.startsWith('#') ? scColor : '#d49b24';
                    ctx.fillRect(0, 0, 260, 130);
                    ctx.fillStyle = '#ffffff';
                    ctx.font = 'bold 14px sans-serif';
                    ctx.textAlign = 'center';
                    ctx.fillText(scText, 130, 70);
                    var drawing = false, cleared = 0, revealed = false;
                    function scratchAt(e) {
                        if (!drawing || revealed) return;
                        var rect = canvas.getBoundingClientRect();
                        var x = (e.touches ? e.touches[0].clientX : e.clientX) - rect.left;
                        var y = (e.touches ? e.touches[0].clientY : e.clientY) - rect.top;
                        ctx.globalCompositeOperation = 'destination-out';
                        ctx.beginPath();
                        ctx.arc(x, y, 18, 0, Math.PI * 2);
                        ctx.fill();
                        cleared++;
                        if (cleared > 18) {
                            revealed = true;
                            triggerPreview('scratch_card');
                        }
                    }
                    canvas.addEventListener('mousedown', function() { drawing = true; });
                    canvas.addEventListener('mouseup', function() { drawing = false; });
                    canvas.addEventListener('mousemove', scratchAt);
                    canvas.addEventListener('touchstart', function() { drawing = true; });
                    canvas.addEventListener('touchend', function() { drawing = false; });
                    canvas.addEventListener('touchmove', scratchAt);
                }
            } else if (pick === 'mystery_box') {
                title.textContent = gCfg.modal_title || 'Pick a Mystery Box';
                sub.textContent = gCfg.modal_desc || 'Choose 1 of the 3 botanical gift boxes!';
                var boxes = (gCfg.boxes && gCfg.boxes.length === 3) ? gCfg.boxes.slice() : [{ title: 'Box 1' }, { title: 'Box 2' }, { title: 'Box 3' }];
                boxes.sort(function() { return Math.random() - 0.5; });
                body.innerHTML = '<div class="row g-2">' + boxes.map(function(b) {
                    var imgHtml = b.image_url ? '<img src="' + b.image_url + '" class="rounded mb-1" style="width:48px;height:48px;object-fit:cover;">' : '<div class="fs-2 text-success"><i class="bi bi-box2-heart"></i></div>';
                    return '<div class="col-4"><div class="vr-fv-box vr-fv-mbox" data-rid="' + (b.reward_id || '') + '">' + imgHtml + '<div class="small fw-semibold">' + b.title + '</div></div></div>';
                }).join('') + '</div>';
                body.querySelectorAll('.vr-fv-mbox').forEach(function(el) {
                    el.addEventListener('click', function() { triggerPreview('mystery_box', this.getAttribute('data-rid')); });
                });
            } else if (pick === 'memory_match') {
                title.textContent = gCfg.modal_title || 'Botanical Memory Match';
                sub.textContent = gCfg.modal_desc || 'Tap any two matching herbs to unlock your prize!';
                var picked = [];
                body.innerHTML = '<div class="row g-2">' + fvMemCards.map(function(h, idx) {
                    var img = h.image ? '<img src="' + h.image + '" class="rounded mb-1" style="width:44px;height:44px;object-fit:cover;">' : '';
                    return '<div class="col-6"><div class="vr-fv-box vr-fv-mem fw-semibold" data-name="' + h.name + '" data-idx="' + idx + '">' + img + '<div class="small">' + h.name + '</div></div></div>';
                }).join('') + '</div>';
                body.querySelectorAll('.vr-fv-mem').forEach(function(el) {
                    el.addEventListener('click', function() {
                        this.style.background = '#dcfce7';
                        picked.push(this.getAttribute('data-name'));
                        if (picked.length === 2) {
                            if (picked[0] === picked[1]) {
                                triggerPreview('memory_match');
                            } else {
                                picked = [];
                                setTimeout(function() {
                                    body.querySelectorAll('.vr-fv-mem').forEach(function(c) { c.style.background = '#f8faf8'; });
                                }, 400);
                            }
                        }
                    });
                });
            } else {
                title.textContent = gCfg.modal_title || '3-Step Skin & Hair Quiz';
                sub.textContent = gCfg.modal_desc || 'Answer all 3 questions correctly to win!';
                var qs = (gCfg.questions && gCfg.questions.length === 3) ? gCfg.questions : [
                    { question: 'Which herb is best known for hair fall control?', options: ['Bhringraj', 'Sugar', 'Salt', 'Talc'], correct: 0 },
                    { question: 'Which ingredient deeply hydrates skin?', options: ['Aloe Vera', 'Chalk', 'Sand', 'Wax'], correct: 0 },
                    { question: 'Which oil nourishes scalp naturally?', options: ['Amla Oil', 'Motor Oil', 'Paint', 'Glue'], correct: 0 }
                ];
                var stepIdx = 0;
                function renderQuizStep() {
                    var q = qs[stepIdx];
                    body.innerHTML = '<div class="small text-muted mb-1">Question ' + (stepIdx + 1) + ' of 3</div><div class="fw-semibold mb-3">' + q.question + '</div><div id="vrFvQuizMsg" class="small mb-2"></div><div class="d-grid gap-2">' + q.options.map(function(opt, oi) {
                        return '<button type="button" class="btn btn-outline-success btn-sm vr-fv-quiz" data-oi="' + oi + '">' + opt + '</button>';
                    }).join('') + '</div>';
                    body.querySelectorAll('.vr-fv-quiz').forEach(function(btn) {
                        btn.addEventListener('click', function() {
                            var chosen = parseInt(this.getAttribute('data-oi'), 10);
                            var msg = document.getElementById('vrFvQuizMsg');
                            if (chosen === parseInt(q.correct, 10)) {
                                if (msg) msg.innerHTML = '<span class="text-success fw-semibold">✓ Correct!</span>';
                                stepIdx++;
                                if (stepIdx >= 3) {
                                    setTimeout(function() { triggerPreview('quiz'); }, 500);
                                } else {
                                    setTimeout(renderQuizStep, 600);
                                }
                            } else {
                                try { localStorage.setItem('vr_games_popup_played', '1'); } catch (e) {}
                                body.innerHTML = '<div class="alert alert-danger py-3 mb-2 small fw-semibold">Oops! Wrong answer. Better luck next time!</div><button type="button" class="btn btn-sm btn-secondary w-100" data-bs-dismiss="modal">Close</button>';
                            }
                        });
                    });
                }
                renderQuizStep();
            }
            return true;
        }

        try {
            var isHome = @json(request()->routeIs('home'));
            if (isHome && !hasPendingReward && !localStorage.getItem('vr_games_popup_played') && getEnabledGames().length > 0) {
                setTimeout(function() {
                    if (!renderRandomGame()) return;
                    var el = document.getElementById('vrFirstVisitGamesModal');
                    if (el && window.bootstrap) {
                        new bootstrap.Modal(el).show();
                    }
                }, 1200);
            }
        } catch (e) {}
    })();
    </script>
    @endif
    {{-- Reusable AJAX Success Modal (Newsletter & Contact Enquiry) --}}
    <div class="modal fade" id="vrActionSuccessModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-body text-center p-4 p-md-5">
                    <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle" style="width: 68px; height: 68px; background: rgba(38, 61, 37, 0.1); color: #263D25;">
                        <i class="bi bi-check-lg" style="font-size: 2.2rem;"></i>
                    </div>
                    <h4 class="fw-bold mb-2" id="vrActionSuccessTitle" style="color: #263D25;">Success!</h4>
                    <p class="text-muted small mb-4" id="vrActionSuccessMessage" style="line-height: 1.6;"></p>
                    <button type="button" class="btn btn-vr w-100 py-2 fw-semibold rounded-pill" data-bs-dismiss="modal">Done</button>
                </div>
            </div>
        </div>
    </div>

    <script nonce="{{ $cspNonce }}">
    (function () {
        document.addEventListener('submit', function (e) {
            var form = e.target.closest('form[data-vr-ajax-modal]');
            if (!form) return;

            e.preventDefault();

            var submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
            var originalHtml = submitBtn ? submitBtn.innerHTML : '';

            // Clear previous validation states
            form.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
            form.querySelectorAll('.invalid-feedback').forEach(function (el) { el.textContent = ''; });
            var prevErr = form.querySelector('.vr-ajax-form-error');
            if (prevErr) prevErr.remove();

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Sending...';
            }

            fetch(form.getAttribute('action'), {
                method: (form.getAttribute('method') || 'POST').toUpperCase(),
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new FormData(form),
                credentials: 'same-origin'
            })
            .then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (data) {
                    return { ok: res.ok, status: res.status, data: data };
                });
            })
            .then(function (result) {
                if (result.ok && result.data && result.data.ok !== false) {
                    form.reset();
                    var titleEl = document.getElementById('vrActionSuccessTitle');
                    var msgEl = document.getElementById('vrActionSuccessMessage');
                    var fallbackTitle = form.getAttribute('data-vr-ajax-modal') === 'contact'
                        ? 'Enquiry Received!'
                        : 'Subscribed Successfully!';
                    if (titleEl) titleEl.textContent = result.data.title || fallbackTitle;
                    if (msgEl) msgEl.textContent = result.data.message || 'Your request has been submitted successfully.';

                    var modalEl = document.getElementById('vrActionSuccessModal');
                    if (modalEl && window.bootstrap) {
                        bootstrap.Modal.getOrCreateInstance(modalEl).show();
                    }
                    return;
                }

                if (result.status === 422 && result.data && result.data.errors) {
                    var errors = result.data.errors;
                    var firstMsg = '';
                    Object.keys(errors).forEach(function (field) {
                        var msg = (errors[field] && errors[field][0]) ? errors[field][0] : 'Invalid value.';
                        if (!firstMsg) firstMsg = msg;
                        var input = form.querySelector('[name="' + field + '"]');
                        if (input) {
                            input.classList.add('is-invalid');
                            var fb = input.parentElement ? input.parentElement.querySelector('.invalid-feedback') : null;
                            if (fb) fb.textContent = msg;
                        }
                    });
                    if (!form.querySelector('.invalid-feedback') && firstMsg) {
                        var box = document.createElement('div');
                        box.className = 'vr-ajax-form-error small text-danger mt-2';
                        box.textContent = firstMsg;
                        form.appendChild(box);
                    }
                    return;
                }

                var errMsg = (result.data && result.data.message) ? result.data.message : 'Something went wrong. Please try again.';
                var errBox = document.createElement('div');
                errBox.className = 'vr-ajax-form-error small text-danger mt-2';
                errBox.textContent = errMsg;
                form.appendChild(errBox);
            })
            .catch(function () {
                var errBox = document.createElement('div');
                errBox.className = 'vr-ajax-form-error small text-danger mt-2';
                errBox.textContent = 'Network error. Please check your connection and try again.';
                form.appendChild(errBox);
            })
            .finally(function () {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalHtml;
                }
            });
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