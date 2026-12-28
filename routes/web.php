<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DadiController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\FastCheckoutController;
use App\Http\Controllers\FastCheckoutWebhookController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MarketplaceClickController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PincodeController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RazorpayWebhookController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\ShopController;
// use App\Http\Controllers\DelhiveryWebhookController;
use App\Http\Controllers\ShipMojoWebhookController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TrackController;
use App\Http\Controllers\WhatsAppPaymentController;
use App\Http\Controllers\WhatsAppWebhookController;
use App\Http\Controllers\WishlistController;
use App\Models\Page;
use Illuminate\Support\Facades\Route;

// ---------- Sitemap ----------
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

// ---------- Home ----------
Route::get('/', [HomeController::class, 'index'])->name('home');

// ---------- Catalogue ----------
Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/games', [GameController::class, 'index'])->name('games.index')->middleware('auth');
Route::post('/games/play', [GameController::class, 'play'])->name('games.play')->middleware(['auth', 'throttle:20,1']);
Route::post('/games/preview-reward', [GameController::class, 'previewReward'])->name('games.preview')->middleware('throttle:20,1');
Route::post('/games/claim', [GameController::class, 'claim'])->name('games.claim')->middleware(['auth', 'throttle:20,1']);
Route::get('/category/{category:slug}', [ShopController::class, 'category'])->name('shop.category');
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('product.show');
Route::post('/marketplace-clicks', [MarketplaceClickController::class, 'record'])->name('marketplace.click')->middleware('throttle:120,1');

// ---------- Cart & Slide-Over Drawer ----------
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::get('/cart/drawer', [CartController::class, 'drawer'])->name('cart.drawer');
Route::post('/cart/add/{product:slug}', [CartController::class, 'add'])->name('cart.add')->middleware('throttle:30,1');
Route::post('/cart/{cartItem}/update', [CartController::class, 'update'])->name('cart.update')->middleware('throttle:30,1');
Route::post('/cart/{cartItem}/remove', [CartController::class, 'remove'])->name('cart.remove')->middleware('throttle:30,1');
Route::post('/cart/clear', [CartController::class, 'clear'])->name('cart.clear')->middleware('throttle:30,1');

// ---------- Pincode Estimator & Auto-fill ----------
Route::post('/pincode/check', [PincodeController::class, 'check'])->name('pincode.check')->middleware('throttle:60,1');
Route::get('/pincode/saved', [PincodeController::class, 'saved'])->name('pincode.saved');

// ---------- Back-in-Stock Alerts ----------
Route::post('/stock-notifications', [\App\Http\Controllers\StockNotificationController::class, 'store'])->name('stock.notify')->middleware('throttle:30,1');

// ---------- Predictive Live Search Autocomplete ----------
Route::get('/search/suggest', [\App\Http\Controllers\SearchSuggestController::class, 'suggest'])->name('search.suggest')->middleware('throttle:60,1');

// ---------- Wishlist ----------
Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
Route::post('/wishlist/toggle/{product:slug}', [WishlistController::class, 'toggle'])->name('wishlist.toggle')->middleware('throttle:30,1');

// ---------- Dadi ----------
Route::get('/dadi', [DadiController::class, 'show'])->name('dadi.index');
Route::post('/dadi/onboarding', [DadiController::class, 'onboard'])->name('dadi.onboarding')->middleware('throttle:20,1');
Route::post('/dadi/message', [DadiController::class, 'message'])->name('dadi.message')->middleware('throttle:20,1');
Route::post('/dadi/recommendation/click', [DadiController::class, 'trackClick'])->name('dadi.recommendation.click')->middleware('throttle:30,1');

// ---------- Auth ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit')->middleware('throttle:5,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit')->middleware('throttle:register.per.ip');
    Route::post('/auth/validate', [AuthController::class, 'validateFields'])->name('auth.validate')->middleware('throttle:60,1');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendPasswordOtp'])->name('password.email')->middleware('throttle:password.otp');

    // Password reset: code -> new password -> confirmation. Each step reads its
    // state from the session, so a guest cannot skip straight to step 3 or
    // nominate whose password gets changed.
    Route::get('/forgot-password/verify', [AuthController::class, 'showOtpVerify'])->name('password.otp.verify');
    Route::post('/forgot-password/verify', [AuthController::class, 'verifyPasswordOtp'])->name('password.otp.check')->middleware('throttle:10,10');
    Route::get('/forgot-password/new', [AuthController::class, 'showNewPassword'])->name('password.new');
    Route::post('/forgot-password/new', [AuthController::class, 'updatePassword'])->name('password.update')->middleware('throttle:5,60');
    Route::get('/forgot-password/complete', [AuthController::class, 'showPasswordComplete'])->name('password.complete');

    // Legacy token link. Still honoured so a reset email that was already in an
    // inbox keeps working, but nothing new is sent through this path.
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->name('password.store')->middleware('throttle:5,60');
});

// Email verification stays outside the guest group. A customer who just
// registered is already signed in; the signed URL must still mark the address.
Route::get('/email/verify/{user}', [AuthController::class, 'verifyEmail'])->name('verification.verify')->middleware('signed');

// WhatsApp OTP is used by guests (login, register, reset) and by signed-in
// customers changing the mobile number on their profile.
Route::post('/otp/send', [OtpController::class, 'send'])->name('otp.send')->middleware('throttle:otp.send');
Route::post('/otp/verify', [OtpController::class, 'verify'])->name('otp.verify')->middleware('throttle:otp.verify');
Route::post('/otp/save-name', [OtpController::class, 'saveName'])->name('otp.save-name')->middleware('auth:web');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ---------- Order Verification & Confirmation Receipt ----------
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/checkout/verify', [CheckoutController::class, 'verify'])->name('checkout.verify')->middleware('throttle:10,1');
    Route::get('/checkout/success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');
    Route::get('/checkout/failed/{order}', [CheckoutController::class, 'failed'])->name('checkout.failed');
    Route::get('/checkout/pending/{order}', [CheckoutController::class, 'pending'])->name('checkout.pending');

    Route::get('/account', [AccountController::class, 'dashboard'])->name('account.dashboard');
    Route::get('/account/orders', [AccountController::class, 'orders'])->name('account.orders');
    Route::get('/account/coupons', fn () => view('storefront.account.coupons'))->name('account.coupons');
    Route::get('/account/orders/{order}', [AccountController::class, 'orderShow'])->name('account.order');
    Route::get('/account/orders/{order}/invoice', [AccountController::class, 'invoice'])->name('account.order.invoice');
    Route::post('/account/orders/{order}/cancel', [AccountController::class, 'cancelOrder'])->name('account.order.cancel');
    Route::post('/account/orders/{order}/return', [AccountController::class, 'createReturn'])->name('account.order.return');
    Route::post('/account/orders/{order}/review', [AccountController::class, 'submitReview'])->name('account.order.review');

    Route::get('/account/addresses', [AccountController::class, 'addresses'])->name('account.addresses');
    Route::get('/account/addresses/create', [AccountController::class, 'createAddress'])->name('account.addresses.create');
    Route::post('/account/addresses', [AccountController::class, 'storeAddress'])->name('account.addresses.store');
    Route::get('/account/addresses/{address}/edit', [AccountController::class, 'editAddress'])->name('account.addresses.edit');
    Route::put('/account/addresses/{address}', [AccountController::class, 'updateAddress'])->name('account.addresses.update');
    Route::delete('/account/addresses/{address}', [AccountController::class, 'destroyAddress'])->name('account.addresses.destroy');
    Route::post('/account/addresses/{address}/default', [AccountController::class, 'makeDefaultAddress'])->name('account.addresses.default');

    Route::post('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
});

// ---------- Payment gateway webhooks (server-to-server, signature verified) ----------
Route::post('/razorpay/webhook', [RazorpayWebhookController::class, 'handle'])
    ->name('razorpay.webhook')
    ->middleware('throttle:120,1');

// ---------- WhatsApp Cloud API webhook (Meta server-to-server) ----------
Route::get('/whatsapp/webhook', [WhatsAppWebhookController::class, 'verify'])
    ->name('whatsapp.webhook.verify');
Route::post('/whatsapp/webhook', [WhatsAppWebhookController::class, 'handle'])
    ->name('whatsapp.webhook.handle')
    ->middleware('throttle:120,1');

// ---------- WhatsApp browser payment initiation & verification ----------
Route::get('/checkout/whatsapp-pay/{token}', [WhatsAppPaymentController::class, 'show'])
    ->name('checkout.whatsapp.pay');
Route::post('/checkout/whatsapp-pay/{token}/verify', [WhatsAppPaymentController::class, 'verify'])
    ->name('checkout.whatsapp.pay.verify')
    ->middleware('throttle:30,1');

// ---------- ShipMojo status webhook (server-to-server, secret verified) ----------
Route::post('/shipmojo/webhook', [ShipMojoWebhookController::class, 'handle'])
    ->name('shipmojo.webhook')
    ->middleware('throttle:120,1');

// ---------- Delhivery One status webhook (paused) ----------
// Route::post('/delhivery/webhook', [DelhiveryWebhookController::class, 'handle'])
//     ->name('delhivery.webhook')
//     ->middleware('throttle:120,1');
// Route::post('/webhooks/delhivery', [DelhiveryWebhookController::class, 'handle'])
//     ->name('delhivery.webhook.alias')
//     ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
//     ->middleware('throttle:120,1');

Route::get('/meta-catalog-image/{product:id}/{imageId?}', function (\App\Models\Product $product, ?int $imageId = null) {
    $img = $imageId
        ? $product->images()->where('id', $imageId)->first()
        : ($product->images()->where('type', 'main')->first() ?? $product->images()->first());
    abort_unless($img && $img->image_path, 404);
    $path = $img->image_path;
    $raw = str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
        ? \Illuminate\Support\Facades\Http::timeout(15)->get($path)->body()
        : \Illuminate\Support\Facades\Storage::disk('s3')->get($path);
    abort_unless($raw !== null && $raw !== '', 404);
    if (str_ends_with(strtolower($img->image_path), '.webp') && function_exists('imagecreatefromwebp')) {
        $gd = @imagecreatefromwebp('data://image/webp;base64,' . base64_encode($raw));
        if ($gd) {
            ob_start();
            imagejpeg($gd, null, 88);
            $jpg = ob_get_clean();
            imagedestroy($gd);
            return response($jpg, 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'public, max-age=86400']);
        }
    }
    return response($raw, 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'public, max-age=86400']);
})->name('meta.catalog.image');

Route::get('/feeds/google-merchant.xml', function () {
    $products = \App\Models\Product::where('status', 'active')
        ->with(['images', 'categories'])
        ->get();

    $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"></rss>');
    $channel = $xml->addChild('channel');
    $channel->addChild('title', htmlspecialchars(store_name(), ENT_XML1));
    $channel->addChild('link', url('/'));
    $channel->addChild('description', htmlspecialchars(store_name() . ' Product Feed', ENT_XML1));

    $gNs = 'http://base.google.com/ns/1.0';
    foreach ($products as $product) {
        $item = $channel->addChild('item');
        $retailerId = trim((string) ($product->sku ?: 'VAN-' . $product->id));
        $mainImg = $product->images->firstWhere('type', 'main') ?? $product->images->first();
        $mainUrl = $mainImg ? image_url($mainImg->image_path) : url('/images/logo.png');
        $price = number_format((float) ($product->selling_price ?: $product->mrp ?: 0), 2, '.', '') . ' INR';
        $desc = strip_tags((string) ($product->short_description ?: $product->description ?: $product->name));

        $item->addChild('id', htmlspecialchars($retailerId, ENT_XML1), $gNs);
        $item->addChild('title', htmlspecialchars(mb_substr((string) $product->name, 0, 150), ENT_XML1), $gNs);
        $item->addChild('description', htmlspecialchars(mb_substr($desc, 0, 5000), ENT_XML1), $gNs);
        $item->addChild('link', htmlspecialchars(route('product.show', $product->slug), ENT_XML1), $gNs);
        $item->addChild('image_link', htmlspecialchars($mainUrl, ENT_XML1), $gNs);

        foreach ($product->images->filter(fn ($img) => ! $mainImg || $img->id !== $mainImg->id)->take(10) as $extra) {
            $item->addChild('additional_image_link', htmlspecialchars(image_url($extra->image_path), ENT_XML1), $gNs);
        }

        $item->addChild('availability', ((int) $product->stock > 0) ? 'in_stock' : 'out_of_stock', $gNs);
        $item->addChild('price', $price, $gNs);
        $item->addChild('brand', htmlspecialchars(store_name(), ENT_XML1), $gNs);
        $item->addChild('condition', 'new', $gNs);

        $catNames = $product->categories->pluck('name')->filter()->implode(' > ');
        if ($catNames !== '') {
            $item->addChild('product_type', htmlspecialchars($catNames, ENT_XML1), $gNs);
        }
    }

    return response($xml->asXML(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('feeds.google-merchant');

Route::get('/feeds/google-reviews.xml', function () {
    $reviews = \App\Models\Review::where('status', 'approved')
        ->with('product')
        ->whereHas('product', fn ($q) => $q->where('status', 'active'))
        ->orderByDesc('id')
        ->get();

    $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><feed xmlns:vc="http://www.w3.org/2007/XMLSchema-versioning" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="http://www.google.com/shopping/reviews/schema/product/2.3/product_reviews.xsd"></feed>');
    $xml->addChild('version', '2.3');
    $pub = $xml->addChild('publisher');
    $pub->addChild('name', htmlspecialchars(store_name(), ENT_XML1));
    $reviewsNode = $xml->addChild('reviews');

    foreach ($reviews as $rev) {
        $product = $rev->product;
        if (! $product) continue;
        $sku = trim((string) ($product->sku ?: 'VAN-' . $product->id));
        $r = $reviewsNode->addChild('review');
        $r->addChild('review_id', (string) $rev->id);
        $reviewer = $r->addChild('reviewer');
        $reviewer->addChild('name', htmlspecialchars((string) ($rev->reviewer_name ?: 'Verified Buyer'), ENT_XML1));
        $r->addChild('review_timestamp', ($rev->created_at ?? now())->toIso8601String());
        if ($rev->title) {
            $r->addChild('title', htmlspecialchars((string) $rev->title, ENT_XML1));
        }
        $r->addChild('content', htmlspecialchars((string) ($rev->comment ?: $rev->title ?: 'Verified review'), ENT_XML1));
        $rurl = $r->addChild('review_url', htmlspecialchars(route('product.show', $product->slug), ENT_XML1));
        $rurl->addAttribute('type', 'group');
        $ratings = $r->addChild('ratings');
        $overall = $ratings->addChild('overall', (string) max(1, min(5, (int) $rev->rating)));
        $overall->addAttribute('min', '1');
        $overall->addAttribute('max', '5');
        $products = $r->addChild('products');
        $prod = $products->addChild('product');
        $pids = $prod->addChild('product_ids');
        $skus = $pids->addChild('skus');
        $skus->addChild('sku', htmlspecialchars($sku, ENT_XML1));
        $prod->addChild('product_name', htmlspecialchars((string) $product->name, ENT_XML1));
        $prod->addChild('product_url', htmlspecialchars(route('product.show', $product->slug), ENT_XML1));
    }

    return response($xml->asXML(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('feeds.google-reviews');

// ---------- Shiprocket Fast Checkout (session token, neutral webhook & catalog pull) ----------
Route::post('/fast-checkout/session', [FastCheckoutController::class, 'createSession'])
    ->name('fast-checkout.session')
    ->middleware('throttle:60,1');
Route::get('/fast-checkout/fallback', [FastCheckoutController::class, 'fallback'])
    ->name('fast-checkout.fallback');
Route::get('/fast-checkout/complete', [FastCheckoutController::class, 'completeRedirect'])
    ->name('fast-checkout.complete');
Route::get('/fast-checkout/receipt/{order}', [FastCheckoutController::class, 'receipt'])
    ->name('fast-checkout.receipt');
Route::get('/fast-checkout/catalog/products', [FastCheckoutController::class, 'catalogProducts'])
    ->name('fast-checkout.catalog.products');
Route::get('/fast-checkout/catalog/collections', [FastCheckoutController::class, 'catalogCollections'])
    ->name('fast-checkout.catalog.collections');
Route::get('/fast-checkout/catalog/collection-products', [FastCheckoutController::class, 'catalogCollectionProducts'])
    ->name('fast-checkout.catalog.collection-products');
Route::post('/webhooks/fast-checkout', [FastCheckoutWebhookController::class, 'handle'])
    ->name('fast-checkout.webhook')
    ->middleware('throttle:120,1');
Route::post('/webhooks/fast-checkout/abandoned', [FastCheckoutWebhookController::class, 'abandoned'])
    ->name('fast-checkout.webhook.abandoned')
    ->middleware('throttle:120,1');

// ---------- Track order ----------
Route::get('/track', [TrackController::class, 'index'])->name('track');
Route::post('/track', [TrackController::class, 'lookup'])->name('track.lookup')->middleware('throttle:10,1');
Route::get('/track/{order:order_number}', [TrackController::class, 'show'])->name('track.order');

// Compatibility aliases for links with subpath (e.g. localhost/vanriti prefix)
Route::get('/vanriti/track', [TrackController::class, 'index']);
Route::post('/vanriti/track', [TrackController::class, 'lookup']);
Route::get('/vanriti/track/{order:order_number}', [TrackController::class, 'show']);

// Catch any Meta template placeholders encoded by WhatsApp
Route::get('/%7B%7B1%7D%7Dtrack', [TrackController::class, 'index']);
Route::get('/%7b%7b1%7d%7dtrack', [TrackController::class, 'index']);
Route::get('/%7B%7B1%7D%7D/track', [TrackController::class, 'index']);
Route::get('/%7b%7b1%7d%7d/track', [TrackController::class, 'index']);
Route::get('/orders/{order:order_number}/review', [\App\Http\Controllers\OrderReviewController::class, 'show'])->name('order.review');
Route::post('/orders/{order:order_number}/review', [\App\Http\Controllers\OrderReviewController::class, 'submit'])->name('order.review.submit');

// ---------- Content ----------
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{blog:slug}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/faqs', [FaqController::class, 'index'])->name('faq.index');
Route::get('/contact', [ContactController::class, 'index'])->name('contact.index');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store')->middleware('throttle:5,10');
Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])->name('newsletter.subscribe')->middleware('throttle:5,10');
Route::get('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe');
Route::get('/pages/{page:slug}', [PageController::class, 'show'])->name('page');
Route::get('/shop/return-policy', fn () => view('storefront.page', ['page' => Page::published()->where('slug', 'return-policy')->firstOrFail()]))->name('shop.return-policy');
Route::get('/shop/cancellation-policy', fn () => view('storefront.page', ['page' => Page::published()->where('slug', 'cancellation-policy')->firstOrFail()]))->name('shop.cancellation-policy');
Route::get('/disclaimer', fn () => view('storefront.page', ['page' => Page::published()->where('slug', 'disclaimer')->firstOrFail()]))->name('info.disclaimer');

// ---------- Company / info pages (CMS managed) ----------
Route::get('/about', fn () => view('storefront.page', ['page' => Page::where('slug', 'about-us')->where('status', 'published')->firstOrFail()]))->name('info.about');
Route::get('/privacy-policy', fn () => view('storefront.page', ['page' => Page::where('slug', 'privacy-policy')->where('status', 'published')->firstOrFail()]))->name('info.privacy');
Route::get('/terms', fn () => view('storefront.page', ['page' => Page::where('slug', 'terms-and-conditions')->where('status', 'published')->firstOrFail()]))->name('info.terms');
Route::get('/shipping', fn () => view('storefront.page', ['page' => Page::where('slug', 'shipping-and-delivery')->where('status', 'published')->firstOrFail()]))->name('info.shipping');

// ---------- Dynamic WhatsApp JPEG Header Image ----------
Route::get('/media/whatsapp-product/{product}.jpg', [MediaController::class, 'whatsappProductImage'])->name('media.whatsapp.product');

// ---------- Web Push Notifications ----------
Route::get('/sw.js', function () {
    $path = public_path('sw.js');
    if (! file_exists($path)) {
        abort(404);
    }
    return response()->file($path, [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Service-Worker-Allowed' => '/',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
})->name('service-worker');

Route::get('/push/public-key', [\App\Http\Controllers\WebPushSubscriptionController::class, 'publicKey'])->name('push.public-key');
Route::post('/push/subscribe', [\App\Http\Controllers\WebPushSubscriptionController::class, 'subscribe'])->name('push.subscribe');
Route::post('/push/unsubscribe', [\App\Http\Controllers\WebPushSubscriptionController::class, 'unsubscribe'])->name('push.unsubscribe');
Route::post('/push/track-click/{campaignId}', [\App\Http\Controllers\WebPushSubscriptionController::class, 'trackClick'])->name('push.track-click');

// ---------- Side-Cart WhatsApp Quick Lead Capture ----------
Route::post('/cart/save-whatsapp', [\App\Http\Controllers\CartController::class, 'saveToWhatsApp'])->name('cart.save-whatsapp')->middleware('throttle:10,1');

// ---------- Public Shoppable Reels Interactions ----------
Route::post('/reels/{reel}/like', [\App\Http\Controllers\ReelInteractionController::class, 'like'])->name('reels.like');
Route::post('/reels/{reel}/share', [\App\Http\Controllers\ReelInteractionController::class, 'share'])->name('reels.share');
Route::post('/reels/{reel}/view', [\App\Http\Controllers\ReelInteractionController::class, 'view'])->name('reels.view');




