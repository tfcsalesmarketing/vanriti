@php
    use App\Services\CartService;
    use App\Services\WishlistService;
    $cartService = app(CartService::class);
    $wishlistService = app(WishlistService::class);
    $cartCount = $cartService->count();
    $wishCount = $wishlistService->count();
    $navCategories = App\Models\Category::with(['children'])->whereNull('parent_id')->where('status', 'active')->orderBy('sort_order')->get();

    $logo = setting('store_logo');
    if (! $logo) {
        foreach (['svg', 'png', 'webp', 'jpg'] as $ext) {
            if (file_exists(public_path('images/logo.' . $ext))) {
                $logo = 'images/logo.' . $ext;
                break;
            }
        }
    }
@endphp

@php
    $announceEnabled = (bool) setting('announce_bar_enabled', true);
    $announceTags = $announceEnabled ? header_announcement_tags() : [];
    $announceMarquee = (bool) setting('announce_marquee_enabled', true);
    $announcePause = (bool) setting('announce_marquee_pause_on_hover', true);
    $announceSpeed = max(8, min(90, (int) setting('announce_marquee_speed', 28)));
@endphp

@if ($announceEnabled && $announceTags !== [])
    <div class="vr-announce {{ $announceMarquee ? 'is-marquee' : 'is-static' }} {{ $announcePause ? 'is-pause-hover' : '' }}"
         @if ($announceMarquee) style="--vr-marquee-duration: {{ $announceSpeed }}s;" @endif>
        @if ($announceMarquee)
            <div class="vr-announce-track">
                @for ($loopPass = 0; $loopPass < 2; $loopPass++)
                    <div class="vr-announce-group" @if ($loopPass === 1) aria-hidden="true" @endif>
                        @foreach ($announceTags as $tag)
                            @if (! $loop->first)
                                <span class="vr-announce-sep" aria-hidden="true">&bull;</span>
                            @endif
                            @if ($tag['url'] !== '')
                                <a href="{{ $tag['url'] }}" class="vr-announce-tag vr-announce-link" @if ($loopPass === 1) tabindex="-1" @endif>
                                    @if ($tag['badge'] !== '')
                                        <strong>{{ $tag['badge'] }}</strong>
                                    @endif
                                    <span>{{ $tag['text'] }}</span>
                                </a>
                            @else
                                <span class="vr-announce-tag">
                                    @if ($tag['badge'] !== '')
                                        <strong>{{ $tag['badge'] }}</strong>
                                    @endif
                                    <span>{{ $tag['text'] }}</span>
                                </span>
                            @endif
                        @endforeach
                        <span class="vr-announce-sep" aria-hidden="true">&bull;</span>
                    </div>
                @endfor
            </div>
        @else
            <div class="vr-announce-static-inner">
                @foreach ($announceTags as $tag)
                    @if (! $loop->first)
                        <span class="vr-announce-sep" aria-hidden="true">&middot;</span>
                    @endif
                    @if ($tag['url'] !== '')
                        <a href="{{ $tag['url'] }}" class="vr-announce-tag vr-announce-link">
                            @if ($tag['badge'] !== '')
                                <strong>{{ $tag['badge'] }}</strong>
                            @endif
                            <span>{{ $tag['text'] }}</span>
                        </a>
                    @else
                        <span class="vr-announce-tag">
                            @if ($tag['badge'] !== '')
                                <strong>{{ $tag['badge'] }}</strong>
                            @endif
                            <span>{{ $tag['text'] }}</span>
                        </span>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
@endif

<nav class="vr-navbar" id="vrNavbar">
    <div class="container">
        <div class="row align-items-center py-3 g-0">
            {{-- Mobile Header: Logo centered, Left Category Menu Icon, Right Search Icon --}}
            <div class="col-12 d-flex d-lg-none align-items-center justify-content-between px-2">
                <button type="button" class="vr-mobile-header-btn" data-bs-toggle="offcanvas" data-bs-target="#vrCategoryPanel" aria-controls="vrCategoryPanel" aria-label="Open categories navigation">
                    <i class="ri-menu-line" aria-hidden="true"></i>
                </button>

                <a class="vr-brand mx-auto text-center" href="{{ route('home') }}" aria-label="{{ store_name() }} Home">
                    @if ($logo)
                        <img src="{{ image_url($logo, 'favicon.ico') }}" alt="{{ store_name() }}" height="50" width="65" class="vr-logo">
                    @else
                        {{ strtoupper(store_name()) }}<span class="dot">.</span>
                    @endif
                </a>

                <button type="button" class="vr-mobile-header-btn" data-bs-toggle="modal" data-bs-target="#vrSearchModal" aria-label="Search store">
                    <i class="ri-search-line" aria-hidden="true"></i>
                </button>
            </div>

            {{-- Desktop: logo + category nav --}}
            <div class="col-lg-3 d-none d-lg-flex align-items-center">
                <a class="vr-brand me-lg-0" href="{{ route('home') }}" aria-label="{{ store_name() }} Home">
                    @if ($logo)
                        <img src="{{ image_url($logo, 'favicon.ico') }}" alt="{{ store_name() }}" height="55" width="71" class="vr-logo">
                    @else
                        {{ strtoupper(store_name()) }}<span class="dot">.</span>
                    @endif
                </a>
            </div>

            <div class="col-lg-6 d-none d-lg-flex align-items-center justify-content-center gap-3">
                <ul class="nav align-items-center mb-0">
                    <li class="nav-item">
                        <a class="vr-nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a>
                    </li>
                    @foreach ($navCategories as $cat)
                        <li class="nav-item dropdown">
                            <a class="vr-nav-link dropdown-toggle {{ request('category', '') == $cat->slug ? 'active' : '' }}"
                               href="{{ route('shop.category', $cat->slug) }}"
                               @if ($cat->children->count()) role="button" data-bs-toggle="dropdown" aria-expanded="false" @endif>
                                {{ $cat->name }}
                            </a>
                            @if ($cat->children->count())
                                <ul class="dropdown-menu shadow">
                                    @foreach ($cat->children as $child)
                                        <li><a class="dropdown-item small" href="{{ route('shop.category', $child->slug) }}">{{ $child->name }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                    {{-- DADI AI paused: nav entry hidden (route still live at /dadi). --}}
                    {{-- <li class="nav-item">
                        <a class="vr-nav-link {{ request()->routeIs('dadi.*') ? 'active' : '' }}" href="{{ route('dadi.index') }}">Dadi</a>
                    </li> --}}
                    <li class="nav-item">
                        <a class="vr-nav-link" href="{{ route('contact.index') }}">Contact</a>
                    </li>
                </ul>
            </div>

            <div class="col-lg-3 d-none d-lg-flex align-items-center justify-content-end gap-3">
                <button type="button" class="vr-icon-link border-0 bg-transparent p-0" data-bs-toggle="modal" data-bs-target="#vrSearchModal" title="Search" aria-label="Search store">
                    <i class="bi bi-search" aria-hidden="true"></i>
                </button>
                @auth('web')
                    <a href="{{ route('account.dashboard') }}" class="vr-icon-link" title="Account" aria-label="My Account">
                        <i class="bi bi-person" aria-hidden="true"></i>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="vr-icon-link" title="Login" aria-label="Sign in to your account">
                        <i class="bi bi-person" aria-hidden="true"></i>
                    </a>
                @endauth
                <a href="{{ route('wishlist.index') }}" class="vr-icon-link" title="Wishlist" aria-label="Wishlist ({{ $wishCount }} items)">
                    <i class="bi bi-heart" aria-hidden="true"></i>
                    @if ($wishCount > 0)
                        <span class="vr-badge js-wishlist-count">{{ $wishCount }}</span>
                    @else
                        <span class="vr-badge js-wishlist-count d-none">0</span>
                    @endif
                </a>
                <a href="{{ route('cart.index') }}" class="vr-icon-link position-relative js-cart-drawer-trigger" title="Cart" aria-label="Shopping cart ({{ $cartCount }} items)">
                    <i class="bi bi-bag" aria-hidden="true"></i>
                    @if ($cartCount > 0)
                        <span class="vr-badge js-cart-count">{{ $cartCount }}</span>
                    @else
                        <span class="vr-badge js-cart-count d-none">0</span>
                    @endif
                </a>
            </div>
        </div>
    </div>
</nav>

@push('styles')
<style>
.vr-navbar{transition:box-shadow .3s ease,background .3s ease,backdrop-filter .3s ease}
</style>
@endpush
