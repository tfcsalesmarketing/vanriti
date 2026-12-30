@php
    $logo = setting('store_logo');
    if (! $logo) {
        foreach (['svg', 'png', 'webp', 'jpg'] as $ext) {
            if (file_exists(public_path('images/logo.' . $ext))) {
                $logo = 'images/logo.' . $ext;
                break;
            }
        }
    }
    $footerCats = App\Models\Category::with(['children'])
        ->whereNull('parent_id')
        ->where('status', 'active')
        ->orderBy('sort_order')
        ->take(6)
        ->get();
@endphp

<footer class="vr-footer d-none d-lg-block">
    <div class="container">
        {{-- Newsletter Bar inside Footer --}}
        <div class="row align-items-center g-3 pb-4 mb-4" style="border-bottom: 1px solid rgba(255,255,255,0.14);">
            <div class="col-lg-6">
                <h3 class="h5 fw-bold mb-1" style="color: #ffffff;">Stay updated with {{ store_name() }}</h3>
                <p class="small mb-0" style="color: #c6d2c2;">Get product launch updates, skincare guides and subscriber-only offers in your inbox.</p>
            </div>
            <div class="col-lg-6">
                <form class="d-flex gap-2 ms-lg-auto" style="max-width: 460px;" action="{{ route('newsletter.subscribe') }}" method="POST" novalidate data-vr-ajax-modal="newsletter">
                    @csrf
                    <div class="flex-grow-1">
                        <label for="vrFooterNewsletterEmail" class="visually-hidden">Your email address</label>
                        <input type="email" id="vrFooterNewsletterEmail" name="email" class="form-control form-control-sm py-2" placeholder="Your email address" aria-label="Your email address" autocomplete="email" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <button type="submit" class="btn btn-vr btn-sm px-3 text-nowrap">
                        <i class="bi bi-send me-1" aria-hidden="true"></i>Subscribe
                    </button>
                </form>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <a href="{{ route('home') }}" class="vr-footer-brand mb-3" aria-label="{{ store_name() }} Home">
                    @if ($logo)
                        <img src="{{ image_url($logo, 'favicon.ico') }}" alt="{{ store_name() }}" height="40" width="52" class="vr-logo">
                    @else
                        <span class="vr-brand-name">{{ store_name() }}</span>
                    @endif
                </a>
                <p class="vr-footer-about">{{ setting('store_tagline', 'PURE BY NATURE') }}. Ayurvedic haircare, skincare, and daily wellness essentials.</p>
                <ul class="list-unstyled vr-footer-contact mb-0">
                    <li><i class="ri-map-pin-2-line" aria-hidden="true"></i>{!! nl2br(e(setting('store_address', ''))) !!}</li>
                    <li><i class="ri-mail-line" aria-hidden="true"></i>{{ setting('store_email', '') }}</li>
                    <li><i class="ri-phone-line" aria-hidden="true"></i>{{ setting('store_phone', '') }}</li>
                    <li>
                        <a href="https://wa.me/919211946606?text={{ urlencode('Hi Vanriti, I would like to inquire about your products.') }}" target="_blank" rel="noopener noreferrer" class="text-decoration-none d-inline-flex align-items-center gap-2" style="color:inherit;" aria-label="Chat with us on WhatsApp">
                            <i class="ri-whatsapp-line text-success" aria-hidden="true"></i> +91 92119 46606
                        </a>
                    </li>
                </ul>
                @php
                    $_socials = array_filter([
                        'whatsapp' => 'https://wa.me/919211946606?text=' . urlencode('Hi Vanriti, I would like to inquire about your products.'),
                        'instagram' => setting('instagram_url') ?: 'https://instagram.com',
                        'facebook' => setting('facebook_url') ?: 'https://facebook.com',
                        'youtube' => setting('youtube_url') ?: 'https://youtube.com',
                        'twitter' => setting('twitter_url'),
                        'linkedin' => setting('linkedin_url'),
                    ]);
                @endphp
                @if ($_socials)
                    <div class="vr-footer-social mt-3">
                        @foreach ($_socials as $_handle => $_url)
                            <a href="{{ $_url }}" class="vr-social-icon" aria-label="Visit our {{ ucfirst($_handle) }} page" target="_blank" rel="noopener noreferrer">
                                <i class="ri-{{ $_handle === 'twitter' ? 'twitter-x-line' : $_handle }}-line" aria-hidden="true"></i>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="col-lg-2">
                <h3 class="vr-footer-title h6">Shop</h3>
                <ul class="list-unstyled vr-footer-links">
                    <li><a href="{{ route('shop.index') }}">All Products</a></li>
                    @auth('web')
                        <li><a href="{{ route('games.index') }}">Play &amp; Win</a></li>
                    @else
                        <li><a href="#" data-bs-toggle="modal" data-bs-target="#vrLoginModal" data-vr-redirect="{{ route('games.index') }}">Play &amp; Win</a></li>
                    @endauth
                    @foreach ($footerCats as $cat)
                        <li><a href="{{ route('shop.category', $cat->slug) }}">{{ $cat->name }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div class="col-lg-2">
                <h3 class="vr-footer-title h6">Company</h3>
                <ul class="list-unstyled vr-footer-links">
                    <li><a href="{{ route('info.about') }}">About Us</a></li>
                    <li><a href="{{ route('blog.index') }}">Journal</a></li>
                    <li><a href="{{ route('faq.index') }}">FAQs</a></li>
                    <li><a href="{{ route('contact.index') }}">Contact Us</a></li>
                </ul>
            </div>

            <div class="col-lg-2">
                <h3 class="vr-footer-title h6">Customer Care</h3>
                <ul class="list-unstyled vr-footer-links">
                    <li><a href="{{ route('track') }}">Track Order</a></li>
                    <li><a href="{{ route('account.orders') }}">My Orders</a></li>
                    <li><a href="{{ route('wishlist.index') }}">Wishlist</a></li>
                    <li><a href="{{ route('shop.return-policy') }}">Returns &amp; Refunds</a></li>
                    <li><a href="{{ route('shop.cancellation-policy') }}">Cancellation Policy</a></li>
                </ul>
            </div>

            <div class="col-lg-2">
                <h3 class="vr-footer-title h6">Policies</h3>
                <ul class="list-unstyled vr-footer-links">
                    <li><a href="{{ route('info.shipping') }}">Shipping &amp; Delivery</a></li>
                    <li><a href="{{ route('info.privacy') }}">Privacy Policy</a></li>
                    <li><a href="{{ route('info.terms') }}">Terms &amp; Conditions</a></li>
                    <li><a href="{{ route('info.disclaimer') }}">Disclaimer</a></li>
                    <li><a href="{{ route('sitemap') }}">Sitemap</a></li>
                </ul>
            </div>
        </div>

        <div class="vr-footer-bottom">
            <span>&copy; {{ date('Y') }} {{ store_name() }}. All rights reserved.</span>
        </div>
    </div>
</footer>

@include('storefront.partials.bottom-bar')
