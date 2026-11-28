<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\MerchantApplicationController as AdminMerchantApplicationController;
use App\Http\Controllers\Admin\ProductTrashController;
use App\Http\Controllers\Admin\ShopManagementController as AdminShopManagementController;
use App\Http\Controllers\Admin\SiteSettingsController;
use App\Http\Controllers\Admin\SubscriberController as AdminSubscriberController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MerchantApplicationController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PayoutController;
use App\Http\Controllers\ProductsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReturnRequestController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\Shop\CatalogController as ShopCatalogController;
use App\Http\Controllers\Shop\DashboardController as ShopDashboardController;
use App\Http\Controllers\Shop\ShopProfileController;
use App\Http\Controllers\ShowroomController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/shops', [ShowroomController::class, 'index'])->name('shops.index');
Route::get('/shops/{shop:slug}', [ShowroomController::class, 'show'])->name('shops.show');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::view('/contact', 'pages.contact')->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');
Route::post('/newsletter', [NewsletterController::class, 'store'])->middleware('throttle:10,1')->name('newsletter.store');
Route::get('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe');
Route::get('/testimonials', [PageController::class, 'testimonials'])->name('testimonials');
Route::view('/privacy-policy', 'pages.privacy')->name('privacy');
Route::view('/terms-of-service', 'pages.terms')->name('terms');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

// Public guest order tracking & post-tracking actions (must come before auth /orders/{order})
Route::get('/orders/track', [OrderTrackingController::class, 'show'])->name('orders.track');
Route::post('/orders/track', [OrderTrackingController::class, 'lookup'])->middleware('throttle:15,1')->name('orders.track.lookup');
Route::post('/orders/track/forget', [OrderTrackingController::class, 'forget'])->name('orders.track.forget');
Route::get('/orders/track/{order}/invoice', [OrderTrackingController::class, 'invoice'])->name('orders.track.invoice');
Route::post('/orders/track/{order}/cancel', [OrderTrackingController::class, 'cancel'])->name('orders.track.cancel');
Route::post('/orders/track/{order}/returns', [ReturnRequestController::class, 'store'])->name('orders.track.returns.store');

// Sell on Furnish onboarding (guests & signed-in customers)
Route::get('/sell', [MerchantApplicationController::class, 'create'])->name('sell.index');
Route::post('/sell', [MerchantApplicationController::class, 'store'])->middleware(['auth', 'verified'])->name('sell.store');

// Authentication & password reset routes
Route::middleware('guest')->group(function () {
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->middleware('throttle:20,1')->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:20,1')->name('auth.google.callback');

    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Email verification routes
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::resource('products', ProductsController::class)->except(['index', 'show'])->middleware('verified');

    // Customer & Admin orders
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.update-status');
    Route::post('/orders/{order}/returns', [ReturnRequestController::class, 'store'])->name('orders.returns.store');

    // Customer account profile & address book
    Route::get('/account', [ProfileController::class, 'edit'])->name('account.edit');
    Route::patch('/account', [ProfileController::class, 'update'])->name('account.update');
    Route::patch('/account/password', [ProfileController::class, 'updatePassword'])->name('account.password');

    // Wishlist
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{product}/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');

    // Product reviews (verified email required)
    Route::post('/products/{product}/reviews', [ReviewController::class, 'store'])->middleware('verified')->name('reviews.store');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');

    // Shop Owner Studio (accessible to verified Shop Owners and Admins)
    Route::middleware(['can:access-shop', 'verified'])->prefix('shop')->name('shop.')->group(function () {
        Route::get('/', [ShopDashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [ShopProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ShopProfileController::class, 'update'])->name('profile.update');
        Route::get('/products', [ShopCatalogController::class, 'index'])->name('products.index');

        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
        Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.update-status');
        Route::get('/returns', [ReturnRequestController::class, 'workspaceIndex'])->name('returns.index');
        Route::patch('/returns/{returnRequest}', [ReturnRequestController::class, 'resolve'])->name('returns.resolve');
        Route::get('/payouts', [PayoutController::class, 'index'])->name('payouts.index');

        Route::resource('categories', AdminCategoryController::class)->except(['create', 'show', 'edit']);
        Route::get('/coupons', [CouponController::class, 'index'])->name('coupons.index');
        Route::post('/coupons', [CouponController::class, 'store'])->name('coupons.store');
        Route::patch('/coupons/{coupon}/toggle', [CouponController::class, 'toggle'])->name('coupons.toggle');
        Route::delete('/coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');
    });

    // System Admin Console (strictly System Administrators)
    Route::middleware('can:access-admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::patch('/messages/{contactMessage}/read', [AdminDashboardController::class, 'markMessageRead'])->name('messages.read');

        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
        Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.update-status');
        Route::get('/returns', [ReturnRequestController::class, 'workspaceIndex'])->name('returns.index');
        Route::patch('/returns/{returnRequest}', [ReturnRequestController::class, 'resolve'])->name('returns.resolve');

        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/role', [UserManagementController::class, 'updateRole'])->name('users.update-role');
        Route::patch('/users/{user}/toggle-active', [UserManagementController::class, 'toggleActive'])->name('users.toggle-active');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');

        Route::get('/shops', [AdminShopManagementController::class, 'index'])->name('shops.index');
        Route::patch('/shops/{shop}/verify', [AdminShopManagementController::class, 'verify'])->name('shops.verify');
        Route::patch('/shops/{shop}/toggle-active', [AdminShopManagementController::class, 'toggleActive'])->name('shops.toggle-active');

        Route::get('/applications', [AdminMerchantApplicationController::class, 'index'])->name('applications.index');
        Route::patch('/applications/{application}/approve', [AdminMerchantApplicationController::class, 'approve'])->name('applications.approve');
        Route::patch('/applications/{application}/reject', [AdminMerchantApplicationController::class, 'reject'])->name('applications.reject');

        Route::get('/settings/footer', [SiteSettingsController::class, 'edit'])->name('settings.edit');
        Route::patch('/settings/footer', [SiteSettingsController::class, 'update'])->name('settings.update');
        Route::get('/settings/about', [SiteSettingsController::class, 'editAbout'])->name('settings.about.edit');
        Route::patch('/settings/about', [SiteSettingsController::class, 'updateAbout'])->name('settings.about.update');

        Route::get('/coupons', [CouponController::class, 'index'])->name('coupons.index');
        Route::post('/coupons', [CouponController::class, 'store'])->name('coupons.store');
        Route::patch('/coupons/{coupon}/toggle', [CouponController::class, 'toggle'])->name('coupons.toggle');
        Route::delete('/coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');

        Route::resource('categories', AdminCategoryController::class)->except(['create', 'show', 'edit']);
        Route::get('/products/trashed', [ProductTrashController::class, 'index'])->name('products.trashed');
        Route::patch('/products/{product}/restore', [ProductTrashController::class, 'restore'])->withTrashed()->name('products.restore');
        Route::delete('/products/{product}/force-delete', [ProductTrashController::class, 'forceDelete'])->withTrashed()->name('products.force-delete');
        Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');

        Route::get('/payouts', [PayoutController::class, 'index'])->name('payouts.index');
        Route::patch('/payouts/commission', [PayoutController::class, 'updateCommissionRate'])->name('payouts.commission');
        Route::post('/payouts/{shop}/settle', [PayoutController::class, 'settle'])->name('payouts.settle');

        Route::get('/subscribers', [AdminSubscriberController::class, 'index'])->name('subscribers.index');
        Route::get('/subscribers/export', [AdminSubscriberController::class, 'exportCsv'])->name('subscribers.export');
        Route::delete('/subscribers/{subscriber}', [AdminSubscriberController::class, 'destroy'])->name('subscribers.destroy');
    });
});

// Public product catalog routes (must come after /products/create)
Route::resource('products', ProductsController::class)->only(['index', 'show']);

// Shopping Cart & Coupon routes
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->name('cart.coupon.apply');
Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');
Route::post('/cart/add/{product}', [CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/{product}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{product}', [CartController::class, 'remove'])->name('cart.remove');
Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');

// Checkout routes
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/checkout/success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');

// Payment webhook
Route::post('/webhooks/stripe', StripeWebhookController::class)->name('webhooks.stripe');

Route::redirect('/index.html', '/');
Route::redirect('/about.html', '/about');
Route::redirect('/contact.html', '/contact');
Route::redirect('/testimonials.html', '/testimonials');
Route::redirect('/products.html', '/products');
