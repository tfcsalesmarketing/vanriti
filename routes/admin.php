<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BeforeAfterController;
use App\Http\Controllers\Admin\IngredientController;
use App\Http\Controllers\Admin\OrderStreakController;
use App\Http\Controllers\Admin\ProblemController;
use App\Http\Controllers\Admin\BlogController;
use App\Http\Controllers\Admin\CartWishlistController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DadiConcernController;
use App\Http\Controllers\Admin\DadiProductProfileController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\MainCategoryController;
use App\Http\Controllers\Admin\MarketplaceClickController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\NewsletterController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductContentController;
use App\Http\Controllers\Admin\RefundController;
use App\Http\Controllers\Admin\ReturnController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\ShipmentController;
// use App\Http\Controllers\Admin\DelhiveryController;
use App\Http\Controllers\Admin\ShipMojoController;
use App\Http\Controllers\Admin\ShippingLabelCropperController;
use App\Http\Controllers\Admin\StorefrontControlController;
use App\Http\Controllers\Admin\WhatsAppBotController;
use App\Http\Controllers\Admin\GameRewardController;
use App\Http\Controllers\Admin\MarketingContactController;
use App\Http\Controllers\Admin\WhatsAppCampaignController;
use App\Http\Controllers\Admin\WhatsAppInboxController;
use App\Http\Controllers\Admin\WhatsAppProfileController;
use App\Http\Controllers\Admin\WhatsAppTemplateController;
use App\Models\Category;
use Illuminate\Support\Facades\Route;

Route::model('category', Category::class);
Route::model('main_category', Category::class);

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AdminAuthController::class, 'showLoginForm'])->name('login');
    Route::post('login', [AdminAuthController::class, 'login'])->name('login.submit')->middleware('throttle:5,1');
    Route::post('logout', [AdminAuthController::class, 'logout'])->name('logout');

    Route::middleware(['admin.auth'])->group(function () {
        Route::post('password/change', [AdminAuthController::class, 'changePassword'])->name('password.change');

        Route::get('/', [DashboardController::class, 'index'])->name('dashboard')->middleware('permission:view-dashboard');

        Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics')->middleware('permission:view-reports');

        Route::middleware('permission:manage-products')->group(function () {
            Route::get('products/create', [ProductController::class, 'create'])->name('products.create');
            Route::post('products', [ProductController::class, 'store'])->name('products.store');
        });

        Route::middleware('permission:view-products,manage-products')->group(function () {
            Route::get('marketplace-clicks/export', [MarketplaceClickController::class, 'export'])->name('marketplace-clicks.export');
            Route::get('marketplace-clicks', [MarketplaceClickController::class, 'index'])->name('marketplace-clicks.index');
            Route::get('products/export', [ProductController::class, 'export'])->name('products.export');
            Route::get('products', [ProductController::class, 'index'])->name('products.index');
            Route::get('products/{product}', [ProductController::class, 'show'])->name('products.show');
        });

        Route::middleware('permission:manage-products')->group(function () {
            Route::get('products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
            Route::put('products/{product}', [ProductController::class, 'update'])->name('products.update');
            Route::delete('products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
            Route::post('products/{product}/images', [ProductController::class, 'storeImage'])->name('products.images.store');
            Route::delete('products/images/{image}', [ProductController::class, 'destroyImage'])->name('products.images.destroy');
            Route::post('products/images/{image}/sort', [ProductController::class, 'sortImage'])->name('products.images.sort');
            Route::post('products/{product}/variants', [ProductController::class, 'storeVariant'])->name('products.variants.store');
            Route::put('products/variants/{variant}', [ProductController::class, 'updateVariant'])->name('products.variants.update');
            Route::delete('products/variants/{variant}', [ProductController::class, 'destroyVariant'])->name('products.variants.destroy');
            Route::post('products/import', [ProductController::class, 'import'])->name('products.import');
            Route::post('products/sync-meta-catalog', [ProductController::class, 'syncMetaCatalog'])->name('products.sync-meta-catalog');
            Route::post('products/{product}/stock', [ProductController::class, 'updateStock'])->name('products.stock');
            Route::post('products/{product}/toggle-status', [ProductController::class, 'toggleStatus'])->name('products.toggle-status');
            Route::post('products/{product}/toggle-featured', [ProductController::class, 'toggleFeatured'])->name('products.toggle-featured');

            // Product A+ Visual Content Builder
            Route::get('products/{product:slug}/a-plus-builder', [ProductContentController::class, 'editor'])->name('products.a-plus.editor');
            Route::post('products/{product:slug}/a-plus-builder/draft', [ProductContentController::class, 'saveDraft'])->name('products.a-plus.draft');
            Route::post('products/{product:slug}/a-plus-builder/publish', [ProductContentController::class, 'publish'])->name('products.a-plus.publish');
            Route::get('products/{product:slug}/a-plus-builder/preview', [ProductContentController::class, 'preview'])->name('products.a-plus.preview');
            Route::post('products/{product:slug}/a-plus-builder/upload', [ProductContentController::class, 'uploadMedia'])->name('products.a-plus.upload');
            Route::post('products/{product:slug}/a-plus-builder/versions/{version}/restore', [ProductContentController::class, 'restoreVersion'])->name('products.a-plus.restore');
            Route::post('a-plus-templates', [ProductContentController::class, 'storeTemplate'])->name('a-plus.templates.store');
            Route::delete('a-plus-templates/{template}', [ProductContentController::class, 'deleteTemplate'])->name('a-plus.templates.destroy');
        });

        Route::get('categories', [CategoryController::class, 'index'])->name('categories.index')->middleware('permission:view-categories,manage-categories');
        Route::get('main-categories', [MainCategoryController::class, 'index'])->name('main-categories.index')->middleware('permission:view-categories,manage-categories');

        Route::middleware('permission:manage-categories')->group(function () {
            Route::get('categories/create', [CategoryController::class, 'create'])->name('categories.create');
            Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
            Route::get('categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
            Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
            Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

            Route::get('main-categories/create', [MainCategoryController::class, 'create'])->name('main-categories.create');
            Route::post('main-categories', [MainCategoryController::class, 'store'])->name('main-categories.store');
            Route::get('main-categories/{main_category}/edit', [MainCategoryController::class, 'edit'])->name('main-categories.edit');
            Route::put('main-categories/{main_category}', [MainCategoryController::class, 'update'])->name('main-categories.update');
            Route::delete('main-categories/{main_category}', [MainCategoryController::class, 'destroy'])->name('main-categories.destroy');
        });

        Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index')->middleware('permission:view-inventory,manage-inventory');

        Route::get('orders', [OrderController::class, 'index'])->name('orders.index')->middleware('permission:view-orders,manage-orders');
        Route::get('orders-dropoffs', [\App\Http\Controllers\Admin\FastCheckoutController::class, 'dropoffs'])->name('orders.dropoffs.index')->middleware('permission:view-orders,manage-orders');
        Route::post('orders-dropoffs/{dropoff}/recover', [\App\Http\Controllers\Admin\FastCheckoutController::class, 'sendRecovery'])->name('orders.dropoffs.recover')->middleware('permission:manage-orders');
        Route::delete('orders-dropoffs/{dropoff}', [\App\Http\Controllers\Admin\FastCheckoutController::class, 'destroyDropoff'])->name('orders.dropoffs.destroy')->middleware('permission:manage-orders');
        Route::get('orders/create', [OrderController::class, 'create'])->name('orders.create')->middleware('permission:manage-orders');
        Route::post('orders', [OrderController::class, 'store'])->name('orders.store')->middleware('permission:manage-orders');
        Route::get('orders-search-customers', [OrderController::class, 'searchCustomers'])->name('orders.search-customers')->middleware('permission:manage-orders');
        Route::get('orders-search-products', [OrderController::class, 'searchProducts'])->name('orders.search-products')->middleware('permission:manage-orders');
        Route::get('orders-lookup-pincode', [OrderController::class, 'lookupPincode'])->name('orders.lookup-pincode')->middleware('permission:manage-orders');
        Route::get('orders/label-cropper', [ShippingLabelCropperController::class, 'index'])->name('orders.label-cropper')->middleware('permission:view-orders,manage-orders');
        Route::get('orders/manifest', [OrderController::class, 'manifest'])->name('orders.manifest')->middleware('permission:view-orders,manage-orders');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show')->middleware('permission:view-orders,manage-orders');
        Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice')->middleware('permission:view-orders,manage-orders');

        Route::middleware('permission:manage-orders')->group(function () {
            Route::get('orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
            Route::post('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
            Route::post('orders/{order}/payment', [OrderController::class, 'updatePayment'])->name('orders.payment');
            Route::post('orders/{order}/items', [OrderController::class, 'updateItems'])->name('orders.items');
            Route::delete('orders/{order}/items/{item}', [OrderController::class, 'removeItem'])->name('orders.items.remove');
            Route::post('orders/{order}/notes', [OrderController::class, 'addNote'])->name('orders.notes');
            Route::post('orders/{order}/confirm-cod', [OrderController::class, 'confirmCod'])->name('orders.confirm-cod');
            Route::post('orders/{order}/resend-cod', [OrderController::class, 'resendCodPrompt'])->name('orders.resend-cod');
            // ShipMojo bulk actions
            Route::post('orders/bulk/push', [ShipMojoController::class, 'bulkPush'])->name('orders.shipmojo.bulk.push');
            Route::post('orders/bulk/auto-assign', [ShipMojoController::class, 'bulkAutoAssign'])->name('orders.shipmojo.bulk.auto-assign');
            Route::post('orders/bulk/schedule-pickup', [ShipMojoController::class, 'bulkSchedulePickup'])->name('orders.shipmojo.bulk.schedule-pickup');
            Route::post('orders/bulk/labels', [ShipMojoController::class, 'bulkLabels'])->name('orders.shipmojo.bulk.labels');
            // Delhivery One bulk actions (paused)
            // Route::post('orders/bulk/push', [DelhiveryController::class, 'bulkPush'])->name('orders.delhivery.bulk.push');
            // Route::post('orders/bulk/schedule-pickup', [DelhiveryController::class, 'bulkSchedulePickup'])->name('orders.delhivery.bulk.schedule-pickup');
            // Route::post('orders/bulk/labels', [DelhiveryController::class, 'bulkLabels'])->name('orders.delhivery.bulk.labels');
            Route::post('orders/bulk/cancel', [OrderController::class, 'bulkCancel'])->name('orders.bulk.cancel');
            // ShipMojo single-order actions
            Route::post('orders/{order}/shipmojo/push', [ShipMojoController::class, 'pushOrder'])->name('orders.shipmojo.push');
            Route::post('orders/{order}/shipmojo/auto-assign', [ShipMojoController::class, 'autoAssign'])->name('orders.shipmojo.auto-assign');
            Route::post('orders/{order}/shipmojo/schedule-pickup', [ShipMojoController::class, 'schedulePickup'])->name('orders.shipmojo.schedule-pickup');
            Route::post('orders/{order}/shipmojo/cancel', [ShipMojoController::class, 'cancelShipment'])->name('orders.shipmojo.cancel');
            Route::get('orders/{order}/shipmojo/label', [ShipMojoController::class, 'getLabel'])->name('orders.shipmojo.label');
            Route::post('orders/{order}/shipmojo/track', [ShipMojoController::class, 'syncTracking'])->name('orders.shipmojo.track');
            // Delhivery One single-order actions (paused)
            // Route::post('orders/{order}/delhivery/push', [DelhiveryController::class, 'pushOrder'])->name('orders.delhivery.push');
            // Route::post('orders/{order}/delhivery/schedule-pickup', [DelhiveryController::class, 'schedulePickup'])->name('orders.delhivery.schedule-pickup');
            // Route::post('orders/{order}/delhivery/cancel', [DelhiveryController::class, 'cancelShipment'])->name('orders.delhivery.cancel');
            // Route::get('orders/{order}/delhivery/label', [DelhiveryController::class, 'getLabel'])->name('orders.delhivery.label');
            // Route::post('orders/{order}/delhivery/track', [DelhiveryController::class, 'syncTracking'])->name('orders.delhivery.track');
            Route::post('orders/{order}/send-recovery-whatsapp', [OrderController::class, 'sendRecoveryWhatsApp'])->name('orders.send-recovery-whatsapp');
            Route::post('orders/{order}/send-whatsapp', [OrderController::class, 'sendWhatsAppAlert'])->name('orders.send-whatsapp');
        });

        // Payment status is a financial action: it needs the dedicated
        // manage-payments permission and is audited via the activity log.
        Route::post('orders/{order}/payment-status', [OrderController::class, 'updatePaymentStatus'])
            ->name('orders.payment-status')
            ->middleware('permission:manage-payments');

        // Refunds
        Route::get('refunds', [RefundController::class, 'index'])->name('refunds.index')->middleware('permission:view-refunds,manage-refunds');
        Route::middleware('permission:manage-refunds')->group(function () {
            Route::post('refunds/{refund}/approve', [RefundController::class, 'approve'])->name('refunds.approve');
            Route::post('refunds/{refund}/reject', [RefundController::class, 'reject'])->name('refunds.reject');
            Route::post('refunds/{refund}/process', [RefundController::class, 'process'])->name('refunds.process');
            Route::post('refunds/{refund}/complete', [RefundController::class, 'complete'])->name('refunds.complete');
        });

        // Returns
        Route::get('returns', [ReturnController::class, 'index'])->name('returns.index')->middleware('permission:view-returns,manage-returns');
        Route::get('returns/{returnRequest}', [ReturnController::class, 'show'])->name('returns.show')->middleware('permission:view-returns,manage-returns');
        Route::middleware('permission:manage-returns')->group(function () {
            Route::post('returns/{returnRequest}/approve', [ReturnController::class, 'approve'])->name('returns.approve');
            Route::post('returns/{returnRequest}/reject', [ReturnController::class, 'reject'])->name('returns.reject');
            Route::post('returns/{returnRequest}/request-info', [ReturnController::class, 'requestInfo'])->name('returns.request-info');
            Route::post('returns/{returnRequest}/pickup', [ReturnController::class, 'markPickup'])->name('returns.pickup');
            Route::post('returns/{returnRequest}/complete', [ReturnController::class, 'markReturned'])->name('returns.complete');
            Route::post('returns/{returnRequest}/shipmojo/push', [ShipMojoController::class, 'pushReturnOrder'])->name('returns.shipmojo.push');
            // Route::post('returns/{returnRequest}/delhivery/push', [DelhiveryController::class, 'pushReturnOrder'])->name('returns.delhivery.push');
        });

        // Shipments
        Route::get('shipments', [ShipmentController::class, 'index'])->name('shipments.index')->middleware('permission:view-shipments,manage-shipments');
        Route::get('shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show')->middleware('permission:view-shipments,manage-shipments');
        Route::middleware('permission:manage-shipments')->group(function () {
            Route::post('shipments/{shipment}/tracking', [ShipmentController::class, 'addTrackingEvent'])->name('shipments.tracking');
        });

        // Customers & Carts
        Route::get('customers', [CustomerController::class, 'index'])->name('customers.index')->middleware('permission:view-customers,manage-customers');
        Route::get('customers/{user}', [CustomerController::class, 'show'])->name('customers.show')->middleware('permission:view-customers,manage-customers');
        Route::get('carts', [CartWishlistController::class, 'carts'])->name('carts.index')->middleware('permission:view-customers,manage-customers');
        Route::get('wishlists', [CartWishlistController::class, 'wishlists'])->name('wishlists.index')->middleware('permission:view-customers,manage-customers');
        Route::middleware('permission:manage-customers')->group(function () {
            Route::post('customers/{user}/toggle', [CustomerController::class, 'toggleStatus'])->name('customers.toggle');
            Route::post('customers/{user}/send-whatsapp', [CustomerController::class, 'sendWhatsApp'])->name('customers.send-whatsapp');
            Route::post('carts/{cart}/send-recovery-whatsapp', [CartWishlistController::class, 'sendRecoveryWhatsApp'])->name('carts.send-recovery-whatsapp');
        });

        // Reviews
        Route::get('reviews', [ReviewController::class, 'index'])->name('reviews.index')->middleware('permission:view-reviews,manage-reviews');
        Route::middleware('permission:manage-reviews')->group(function () {
            Route::post('reviews/import', [ReviewController::class, 'import'])->name('reviews.import');
            Route::post('reviews/{review}/approve', [ReviewController::class, 'approve'])->name('reviews.approve');
            Route::post('reviews/{review}/reject', [ReviewController::class, 'reject'])->name('reviews.reject');
            Route::put('reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');
            Route::delete('reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
        });

        // Content CMS
        Route::get('storefront-control', [StorefrontControlController::class, 'index'])
            ->name('storefront-control.index')
            ->middleware('permission:view-banners,manage-banners,manage-settings');
        Route::post('storefront-control', [StorefrontControlController::class, 'update'])
            ->name('storefront-control.update')
            ->middleware('permission:manage-banners,manage-settings');

        Route::get('banners', [BannerController::class, 'index'])->name('banners.index')->middleware('permission:view-banners,manage-banners');
        Route::middleware('permission:manage-banners')->group(function () {
            Route::get('banners/create', [BannerController::class, 'create'])->name('banners.create');
            Route::post('banners', [BannerController::class, 'store'])->name('banners.store');
            Route::get('banners/{banner}/edit', [BannerController::class, 'edit'])->name('banners.edit');
            Route::put('banners/{banner}', [BannerController::class, 'update'])->name('banners.update');
            Route::delete('banners/{banner}', [BannerController::class, 'destroy'])->name('banners.destroy');
        });

        // Before & After Showcase
        Route::get('before-after', [BeforeAfterController::class, 'index'])->name('before-after.index')->middleware('permission:view-banners,manage-banners');
        Route::middleware('permission:manage-banners')->group(function () {
            Route::post('before-after', [BeforeAfterController::class, 'store'])->name('before-after.store');
            Route::put('before-after/{beforeAfter}', [BeforeAfterController::class, 'update'])->name('before-after.update');
            Route::delete('before-after/{beforeAfter}', [BeforeAfterController::class, 'destroy'])->name('before-after.destroy');
        });

        // Ingredients
        Route::get('ingredients', [IngredientController::class, 'index'])->name('ingredients.index')->middleware('permission:view-products,manage-products');
        Route::middleware('permission:manage-products')->group(function () {
            Route::post('ingredients', [IngredientController::class, 'store'])->name('ingredients.store');
            Route::put('ingredients/{ingredient}', [IngredientController::class, 'update'])->name('ingredients.update');
            Route::delete('ingredients/{ingredient}', [IngredientController::class, 'destroy'])->name('ingredients.destroy');
        });

        // Problems
        Route::get('problems', [ProblemController::class, 'index'])->name('problems.index')->middleware('permission:view-products,manage-products');
        Route::middleware('permission:manage-products')->group(function () {
            Route::post('problems', [ProblemController::class, 'store'])->name('problems.store');
            Route::put('problems/{problem}', [ProblemController::class, 'update'])->name('problems.update');
            Route::delete('problems/{problem}', [ProblemController::class, 'destroy'])->name('problems.destroy');
        });

        // 7-Order Streak Stamp Card & Fastrr Code Pool
        Route::get('order-streaks', [OrderStreakController::class, 'index'])->name('order-streaks.index')->middleware('permission:view-products,manage-products,manage-orders');
        Route::middleware('permission:manage-products,manage-orders,manage-settings')->group(function () {
            Route::post('order-streaks/settings', [OrderStreakController::class, 'updateSettings'])->name('order-streaks.settings');
            Route::post('order-streaks/codes', [OrderStreakController::class, 'storeCodes'])->name('order-streaks.codes.store');
            Route::delete('order-streaks/codes/{code}', [OrderStreakController::class, 'destroyCode'])->name('order-streaks.codes.destroy');
            Route::post('order-streaks/{streak}/assign-code', [OrderStreakController::class, 'assignPending'])->name('order-streaks.assign');
        });

        Route::get('media', [MediaController::class, 'index'])->name('media.index')->middleware('permission:view-media,manage-media');
        Route::get('media/export', [MediaController::class, 'export'])->name('media.export')->middleware('permission:view-media,manage-media');
        Route::middleware('permission:manage-media')->group(function () {
            Route::post('media', [MediaController::class, 'store'])->name('media.store');
            Route::delete('media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');
        });

        Route::get('blogs', [BlogController::class, 'index'])->name('blogs.index')->middleware('permission:view-blogs,manage-blogs');
        Route::middleware('permission:manage-blogs')->group(function () {
            Route::get('blogs/create', [BlogController::class, 'create'])->name('blogs.create');
            Route::post('blogs', [BlogController::class, 'store'])->name('blogs.store');
            Route::get('blogs/{blog}/edit', [BlogController::class, 'edit'])->name('blogs.edit');
            Route::put('blogs/{blog}', [BlogController::class, 'update'])->name('blogs.update');
            Route::delete('blogs/{blog}', [BlogController::class, 'destroy'])->name('blogs.destroy');
        });

        Route::get('pages', [PageController::class, 'index'])->name('pages.index')->middleware('permission:view-pages,manage-pages');
        Route::middleware('permission:manage-pages')->group(function () {
            Route::get('pages/create', [PageController::class, 'create'])->name('pages.create');
            Route::post('pages', [PageController::class, 'store'])->name('pages.store');
            Route::get('pages/{page}/edit', [PageController::class, 'edit'])->name('pages.edit');
            Route::put('pages/{page}', [PageController::class, 'update'])->name('pages.update');
            Route::delete('pages/{page}', [PageController::class, 'destroy'])->name('pages.destroy');
        });

        Route::get('faqs', [FaqController::class, 'index'])->name('faqs.index')->middleware('permission:view-faqs,manage-faqs');
        Route::middleware('permission:manage-faqs')->group(function () {
            Route::get('faqs/create', [FaqController::class, 'create'])->name('faqs.create');
            Route::post('faqs', [FaqController::class, 'store'])->name('faqs.store');
            Route::get('faqs/{faq}/edit', [FaqController::class, 'edit'])->name('faqs.edit');
            Route::put('faqs/{faq}', [FaqController::class, 'update'])->name('faqs.update');
            Route::delete('faqs/{faq}', [FaqController::class, 'destroy'])->name('faqs.destroy');
        });

        // Instagram Reels Management
        Route::post('reels/upload-video', [\App\Http\Controllers\Admin\InstagramReelController::class, 'uploadVideo'])->name('reels.upload-video');
        Route::resource('reels', \App\Http\Controllers\Admin\InstagramReelController::class)->except(['show']);
        Route::post('reels/{reel}/toggle', [\App\Http\Controllers\Admin\InstagramReelController::class, 'toggleActive'])->name('reels.toggle');

        Route::middleware('permission:manage-newsletters')->group(function () {
            Route::get('newsletters', [NewsletterController::class, 'index'])->name('newsletters.index');
            Route::delete('newsletters/{newsletter}', [NewsletterController::class, 'destroy'])->name('newsletters.destroy');
            Route::get('contact-messages', [ContactMessageController::class, 'index'])->name('contact-messages.index');
            Route::get('contact-messages/{message}', [ContactMessageController::class, 'show'])->name('contact-messages.show');
            Route::delete('contact-messages/{message}', [ContactMessageController::class, 'destroy'])->name('contact-messages.destroy');
        });

        // Web Push Notifications Command Center
        Route::prefix('push-notifications')->name('push.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\PushNotificationController::class, 'index'])->name('index');
            Route::post('/send', [\App\Http\Controllers\Admin\PushNotificationController::class, 'send'])->name('send');
            Route::post('/test', [\App\Http\Controllers\Admin\PushNotificationController::class, 'sendTest'])->name('test');
            Route::delete('/campaigns/{campaign}', [\App\Http\Controllers\Admin\PushNotificationController::class, 'destroyCampaign'])->name('campaigns.destroy');
            Route::post('/campaigns/cleanup', [\App\Http\Controllers\Admin\PushNotificationController::class, 'cleanupCampaigns'])->name('campaigns.cleanup');
            Route::delete('/subscribers/{subscription}', [\App\Http\Controllers\Admin\PushNotificationController::class, 'destroySubscriber'])->name('subscribers.destroy');
            Route::post('/settings', [\App\Http\Controllers\Admin\PushNotificationController::class, 'updateSettings'])->name('settings.update');
            Route::post('/dispatch-cart-recovery', [\App\Http\Controllers\Admin\PushNotificationController::class, 'dispatchAbandonedCartReminders'])->name('dispatch-cart-recovery');
        });

        Route::resource('admins', AdminUserController::class)->except(['show'])->middleware('permission:manage-admins');
        Route::middleware('permission:manage-roles')->group(function () {
            Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
            Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
            Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
            Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
        });

        Route::get('activities', [ActivityLogController::class, 'index'])->name('activities.index')->middleware('permission:view-activities,manage-activities');

        Route::middleware('permission:review-dadi-product-profiles')->group(function () {
            Route::get('dadi/product-profiles', [DadiProductProfileController::class, 'index'])->name('dadi.product-profiles.index');
            Route::get('dadi/product-profiles/create', [DadiProductProfileController::class, 'create'])->name('dadi.product-profiles.create');
            Route::post('dadi/product-profiles', [DadiProductProfileController::class, 'store'])->name('dadi.product-profiles.store');
            Route::get('dadi/product-profiles/{profile}/edit', [DadiProductProfileController::class, 'edit'])->name('dadi.product-profiles.edit');
            Route::put('dadi/product-profiles/{profile}', [DadiProductProfileController::class, 'update'])->name('dadi.product-profiles.update');
            Route::post('dadi/product-profiles/{profile}/submit-review', [DadiProductProfileController::class, 'submitReview'])->name('dadi.product-profiles.submit-review');
            Route::post('dadi/product-profiles/{profile}/approve', [DadiProductProfileController::class, 'approve'])->name('dadi.product-profiles.approve');
            Route::post('dadi/product-profiles/{profile}/reject', [DadiProductProfileController::class, 'reject'])->name('dadi.product-profiles.reject');

            // Dadi Suitable Concerns CRUD
            Route::get('dadi/concerns', [DadiConcernController::class, 'index'])->name('dadi.concerns.index');
            Route::post('dadi/concerns', [DadiConcernController::class, 'store'])->name('dadi.concerns.store');
            Route::put('dadi/concerns/{concern}', [DadiConcernController::class, 'update'])->name('dadi.concerns.update');
            Route::delete('dadi/concerns/{concern}', [DadiConcernController::class, 'destroy'])->name('dadi.concerns.destroy');
        });

        // Games & Rewards CRUD
        Route::get('games', [GameRewardController::class, 'index'])->name('games.index');
        Route::post('games', [GameRewardController::class, 'store'])->name('games.store');
        Route::post('games/settings', [GameRewardController::class, 'updateSettings'])->name('games.settings');
        Route::post('games/config/{gameType}', [GameRewardController::class, 'updateGameConfig'])->name('games.config');
        Route::post('games/toggle/{gameType}', [GameRewardController::class, 'toggleGame'])->name('games.toggle');
        Route::put('games/{reward}', [GameRewardController::class, 'update'])->name('games.update');
        Route::delete('games/{reward}', [GameRewardController::class, 'destroy'])->name('games.destroy');

        Route::middleware('permission:manage-settings')->group(function () {
            Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
            Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
        });

        // ShipMojo utilities (requires manage-shipments or manage-settings)
        Route::middleware('permission:manage-shipments,manage-settings')->group(function () {
            Route::get('shipmojo/ping', [ShipMojoController::class, 'ping'])->name('shipmojo.ping');
            Route::get('shipmojo/warehouses', [ShipMojoController::class, 'warehouses'])->name('shipmojo.warehouses');
            Route::post('shipmojo/rates', [ShipMojoController::class, 'rates'])->name('shipmojo.rates');

            // Delhivery One utilities (paused)
            // Route::get('delhivery/ping', [DelhiveryController::class, 'ping'])->name('delhivery.ping');
            // Route::get('delhivery/serviceability', [DelhiveryController::class, 'serviceability'])->name('delhivery.serviceability');
            // Route::post('delhivery/rates', [DelhiveryController::class, 'rates'])->name('delhivery.rates');

            Route::get('fast-checkout/ping', [\App\Http\Controllers\Admin\FastCheckoutController::class, 'ping'])->name('fast-checkout.ping');
            Route::post('fast-checkout/sync-catalog', [\App\Http\Controllers\Admin\FastCheckoutController::class, 'syncCatalog'])->name('fast-checkout.sync-catalog');
        });

        // WhatsApp CRM & Live Chat Inbox
        Route::prefix('whatsapp')->name('whatsapp.')->group(function () {
            // Live Chat Inbox (Read / View / Poll)
            Route::get('inbox', [WhatsAppInboxController::class, 'index'])
                ->name('inbox')
                ->middleware('permission:view-whatsapp-inbox,manage-whatsapp-inbox');
            Route::get('inbox/{conversation}/poll', [WhatsAppInboxController::class, 'poll'])
                ->name('inbox.poll')
                ->middleware('permission:view-whatsapp-inbox,manage-whatsapp-inbox');
            Route::get('inbox-poll-conversations', [WhatsAppInboxController::class, 'pollConversations'])
                ->name('inbox.poll-conversations')
                ->middleware('permission:view-whatsapp-inbox,manage-whatsapp-inbox');
            Route::get('media/{message}', [WhatsAppInboxController::class, 'streamMedia'])
                ->name('media.download')
                ->middleware('permission:view-whatsapp-inbox,manage-whatsapp-inbox');

            // Live Chat Inbox (Reply, Send Media, Assign, Note)
            Route::middleware('permission:manage-whatsapp-inbox')->group(function () {
                Route::post('inbox/{conversation}/send', [WhatsAppInboxController::class, 'sendText'])->name('inbox.send');
                Route::post('inbox/{conversation}/send-media', [WhatsAppInboxController::class, 'sendMedia'])->name('inbox.send-media');
                Route::post('inbox/{conversation}/send-product', [WhatsAppInboxController::class, 'sendProduct'])->name('inbox.send-product');
                Route::post('inbox/{conversation}/send-template', [WhatsAppInboxController::class, 'sendTemplate'])->name('inbox.send-template');
                Route::post('inbox/{conversation}/read', [WhatsAppInboxController::class, 'markRead'])->name('inbox.read');
                Route::post('inbox/{conversation}/assign', [WhatsAppInboxController::class, 'assign'])->name('inbox.assign');
                Route::post('inbox/{conversation}/status', [WhatsAppInboxController::class, 'updateStatus'])->name('inbox.status');
                Route::post('inbox/{conversation}/note', [WhatsAppInboxController::class, 'addNote'])->name('inbox.note');
                Route::delete('inbox/{conversation}', [WhatsAppInboxController::class, 'destroy'])->name('inbox.destroy');
            });

            // Marketing Contacts (External Leads)
            Route::get('marketing-contacts', [MarketingContactController::class, 'index'])->name('marketing-contacts.index');
            Route::post('marketing-contacts', [MarketingContactController::class, 'store'])->name('marketing-contacts.store');
            Route::put('marketing-contacts/{marketingContact}', [MarketingContactController::class, 'update'])->name('marketing-contacts.update');
            Route::delete('marketing-contacts/{marketingContact}', [MarketingContactController::class, 'destroy'])->name('marketing-contacts.destroy');
            Route::post('marketing-contacts/import', [MarketingContactController::class, 'import'])->name('marketing-contacts.import');
            Route::get('marketing-contacts/sample', [MarketingContactController::class, 'sample'])->name('marketing-contacts.sample');
            Route::get('marketing-contacts/export', [MarketingContactController::class, 'export'])->name('marketing-contacts.export');

            // Broadcast Campaigns (Phase 4)
            Route::get('campaigns', [WhatsAppCampaignController::class, 'index'])
                ->name('campaigns.index')
                ->middleware('permission:view-whatsapp-campaigns,manage-whatsapp-campaigns');
            Route::get('campaigns/create', [WhatsAppCampaignController::class, 'create'])
                ->name('campaigns.create')
                ->middleware('permission:manage-whatsapp-campaigns');
            Route::post('campaigns', [WhatsAppCampaignController::class, 'store'])
                ->name('campaigns.store')
                ->middleware('permission:manage-whatsapp-campaigns');
            Route::get('campaigns/{campaign}', [WhatsAppCampaignController::class, 'show'])
                ->name('campaigns.show')
                ->middleware('permission:view-whatsapp-campaigns,manage-whatsapp-campaigns');
            Route::post('campaigns/test-send', [WhatsAppCampaignController::class, 'sendTest'])
                ->name('campaigns.test-send')
                ->middleware('permission:manage-whatsapp-campaigns');
            Route::post('campaigns/{campaign}/dispatch', [WhatsAppCampaignController::class, 'dispatchCampaign'])
                ->name('campaigns.dispatch')
                ->middleware('permission:manage-whatsapp-campaigns');

            // Business Profile & Health (Phase 5)
            Route::middleware('permission:manage-whatsapp-profile')->group(function () {
                Route::get('profile', [WhatsAppProfileController::class, 'index'])->name('profile');
                Route::post('profile', [WhatsAppProfileController::class, 'update'])->name('profile.update');
                Route::post('profile/sync', [WhatsAppProfileController::class, 'sync'])->name('profile.sync');
            });

            // Chatbot & Quick Replies (Phase 6)
            Route::get('bot/quick-replies/api', [WhatsAppBotController::class, 'apiQuickReplies'])
                ->name('bot.quick-replies.api')
                ->middleware('permission:view-whatsapp-inbox,manage-whatsapp-inbox,manage-whatsapp-bot');

            Route::middleware('permission:manage-whatsapp-bot')->group(function () {
                Route::get('bot', [WhatsAppBotController::class, 'index'])->name('bot.index');
                Route::post('bot/rules', [WhatsAppBotController::class, 'storeRule'])->name('bot.rules.store');
                Route::put('bot/rules/{rule}', [WhatsAppBotController::class, 'updateRule'])->name('bot.rules.update');
                Route::post('bot/rules/{rule}/toggle', [WhatsAppBotController::class, 'toggleRule'])->name('bot.rules.toggle');
                Route::delete('bot/rules/{rule}', [WhatsAppBotController::class, 'destroyRule'])->name('bot.rules.destroy');

                Route::post('bot/quick-replies', [WhatsAppBotController::class, 'storeQuickReply'])->name('bot.quick-replies.store');
                Route::put('bot/quick-replies/{quickReply}', [WhatsAppBotController::class, 'updateQuickReply'])->name('bot.quick-replies.update');
                Route::delete('bot/quick-replies/{quickReply}', [WhatsAppBotController::class, 'destroyQuickReply'])->name('bot.quick-replies.destroy');
            });

            // Meta Templates Manager (Phase 7)
            Route::get('templates/api/approved', [WhatsAppTemplateController::class, 'apiApproved'])
                ->name('templates.api.approved')
                ->middleware('permission:view-whatsapp-inbox,manage-whatsapp-inbox,manage-whatsapp-campaigns,manage-whatsapp-templates');

            Route::middleware('permission:manage-whatsapp-templates')->group(function () {
                Route::get('templates', [WhatsAppTemplateController::class, 'index'])->name('templates.index');
                Route::post('templates/sync', [WhatsAppTemplateController::class, 'sync'])->name('templates.sync');
                Route::post('templates/waba-id', [WhatsAppTemplateController::class, 'updateWabaId'])->name('templates.waba-id');
                Route::get('templates/create', [WhatsAppTemplateController::class, 'create'])->name('templates.create');
                Route::post('templates', [WhatsAppTemplateController::class, 'store'])->name('templates.store');
                Route::delete('templates/{template}', [WhatsAppTemplateController::class, 'destroy'])->name('templates.destroy');
            });
        });
    });
});

