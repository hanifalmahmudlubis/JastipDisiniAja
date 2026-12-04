<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\BuyerFulfillmentController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomRequestController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\Seller;
use App\Http\Controllers\SellerApplicationController;
use App\Http\Controllers\SellerProfileController;
use App\Http\Controllers\SocialController;
use App\Http\Controllers\TripController;
use App\Http\Controllers\Webhooks\WebhookController;
use Illuminate\Support\Facades\Route;

/*
| Publik
*/
Route::get('/', HomeController::class)->name('home');
Route::get('/trips', [TripController::class, 'index'])->name('trips.index');
Route::get('/trips/{trip}', [TripController::class, 'show'])->name('trips.show');
Route::get('/trips/{trip}/products/{product}', [TripController::class, 'product'])->name('trips.product');
Route::get('/sellers/{user}', [SellerProfileController::class, 'show'])->name('sellers.show');
Route::view('/syarat-ketentuan', 'legal.terms')->name('legal.terms');
Route::view('/kebijakan-privasi', 'legal.privacy')->name('legal.privacy');

/*
| Webhook (tanpa login & CSRF; diverifikasi signature di driver, dicatat di webhook_logs)
*/
Route::middleware('throttle:120,1')->group(function () {
    Route::post('/webhooks/payment/{provider}', [WebhookController::class, 'payment'])->name('webhooks.payment');
    Route::post('/webhooks/shipping/{provider}', [WebhookController::class, 'shipping'])->name('webhooks.shipping');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

/*
| Akun (semua user login)
*/
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::view('/cart', 'cart.index')->name('cart');
    Route::get('/checkout/{trip}', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/{trip}', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/payment-proof', [OrderController::class, 'uploadProof'])->middleware('throttle:uploads')->name('orders.payment-proof');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order}/adjustment/pay', [BuyerFulfillmentController::class, 'payAdjustment'])->middleware('throttle:uploads')->name('orders.adjustment.pay');
    Route::post('/orders/{order}/adjustment/reject-items', [BuyerFulfillmentController::class, 'rejectItems'])->name('orders.adjustment.reject-items');
    Route::post('/orders/{order}/adjustment/reject-all', [BuyerFulfillmentController::class, 'rejectAll'])->name('orders.adjustment.reject-all');
    Route::post('/orders/{order}/received', [BuyerFulfillmentController::class, 'received'])->name('orders.received');
    Route::post('/orders/{order}/refund/confirm', [BuyerFulfillmentController::class, 'confirmRefund'])->name('orders.refund.confirm');
    Route::post('/orders/{order}/refund/dispute', [BuyerFulfillmentController::class, 'disputeRefund'])->name('orders.refund.dispute');
    Route::post('/orders/{order}/complain', [BuyerFulfillmentController::class, 'complain'])->name('orders.complain');
    Route::get('/orders/{order}/review', [ReviewController::class, 'create'])->name('orders.review.create');
    Route::post('/orders/{order}/review', [ReviewController::class, 'store'])->middleware('throttle:uploads')->name('orders.review.store');
    Route::get('/orders/{order}/review/edit', [ReviewController::class, 'edit'])->name('orders.review.edit');
    Route::put('/orders/{order}/review', [ReviewController::class, 'update'])->name('orders.review.update');
    Route::post('/reviews/{review}/helpful', [ReviewController::class, 'helpful'])->name('reviews.helpful');
    Route::get('/files/payments/{payment}', [PrivateFileController::class, 'paymentProof'])->name('files.payment-proof');
    Route::get('/files/messages/{message}', [PrivateFileController::class, 'messageAttachment'])->name('files.message-attachment');
    Route::get('/custom-requests', [CustomRequestController::class, 'index'])->name('custom-requests.index');
    Route::post('/trips/{trip}/custom-requests', [CustomRequestController::class, 'store'])->middleware('throttle:10,10')->name('custom-requests.store');
    Route::post('/custom-requests/{customRequest}/cancel', [CustomRequestController::class, 'cancel'])->name('custom-requests.cancel');
    Route::get('/files/reports/{report}', [PrivateFileController::class, 'reportEvidence'])->name('files.report-evidence');
    Route::post('/reports', [ReportController::class, 'store'])->middleware(['throttle:10,10', 'throttle:uploads'])->name('reports.store');
    Route::get('/files/orders/{order}/receipts/{index}', [PrivateFileController::class, 'receipt'])->whereNumber('index')->name('files.receipt');

    Route::post('/sellers/{user}/follow', [SocialController::class, 'follow'])->name('sellers.follow');
    Route::delete('/sellers/{user}/follow', [SocialController::class, 'unfollow'])->name('sellers.unfollow');
    Route::post('/me/cities/{city}', [SocialController::class, 'subscribeCity'])->name('cities.subscribe');
    Route::delete('/me/cities/{city}', [SocialController::class, 'unsubscribeCity'])->name('cities.unsubscribe');
    Route::post('/trips/{trip}/bookmark', [SocialController::class, 'bookmark'])->name('trips.bookmark');
    Route::delete('/trips/{trip}/bookmark', [SocialController::class, 'unbookmark'])->name('trips.unbookmark');
    Route::get('/me/following', [SocialController::class, 'following'])->name('me.following');
    Route::get('/me/cities', [SocialController::class, 'cities'])->name('me.cities');
    Route::get('/me/bookmarks', [SocialController::class, 'bookmarks'])->name('me.bookmarks');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/start', [ChatController::class, 'start'])->middleware('throttle:20,1')->name('chat.start');
    Route::post('/chat/support', [ChatController::class, 'support'])->middleware('throttle:3,10')->name('chat.support');
    Route::post('/chat/{conversation}/hide', [ChatController::class, 'hide'])->name('chat.hide');
    Route::post('/chat/{conversation}/block', [ChatController::class, 'block'])->name('chat.block');
    Route::get('/chat/{conversation}', [ChatController::class, 'show'])->name('chat.show');

    Route::resource('me/addresses', AddressController::class)->except('show')->names('addresses');
    Route::post('me/addresses/{address}/default', [AddressController::class, 'makeDefault'])->name('addresses.default');

    Route::get('/seller/apply', [SellerApplicationController::class, 'create'])->name('seller.apply');
    Route::post('/seller/apply', [SellerApplicationController::class, 'store'])
        ->middleware('throttle:uploads')->name('seller.apply.store');

    // File privat — selalu lewat policy.
    Route::get('/files/seller-applications/{profile}/{type}', [PrivateFileController::class, 'sellerDocument'])
        ->name('files.seller-document');
});

/*
| Penjual terverifikasi
*/
Route::middleware(['auth', 'role:seller'])->prefix('seller')->name('seller.')->group(function () {
    Route::get('/', Seller\DashboardController::class)->name('dashboard');

    Route::resource('trips', Seller\TripController::class)->except(['store', 'update']);
    // Route yang menerima upload gambar dibatasi (CLAUDE.md §Keamanan: rate limit upload).
    Route::middleware('throttle:uploads')->group(function () {
        Route::post('trips', [Seller\TripController::class, 'store'])->name('trips.store');
        Route::match(['put', 'patch'], 'trips/{trip}', [Seller\TripController::class, 'update'])->name('trips.update');
        Route::resource('trips.products', Seller\ProductController::class)->only(['store', 'update'])->scoped();
    });
    Route::post('trips/{trip}/publish', [Seller\TripController::class, 'publish'])->name('trips.publish');
    Route::post('trips/{trip}/close', [Seller\TripController::class, 'close'])->name('trips.close');
    Route::post('trips/{trip}/reopen', [Seller\TripController::class, 'reopen'])->name('trips.reopen');
    Route::post('trips/{trip}/status', [Seller\TripController::class, 'status'])->name('trips.status');
    Route::post('trips/{trip}/cancel', [Seller\TripController::class, 'cancel'])->name('trips.cancel');
    Route::resource('trips.products', Seller\ProductController::class)->only(['create', 'edit', 'destroy'])->scoped();

    Route::resource('pickup-points', Seller\PickupPointController::class)->except('show');

    Route::get('custom-requests', [Seller\CustomRequestController::class, 'index'])->name('custom-requests.index');
    Route::post('custom-requests/{customRequest}/quote', [Seller\CustomRequestController::class, 'quote'])->name('custom-requests.quote');
    Route::post('custom-requests/{customRequest}/reject', [Seller\CustomRequestController::class, 'reject'])->name('custom-requests.reject');
    Route::get('stats', Seller\StatsController::class)->name('stats');
    Route::post('orders/{order}/buyer-rating', [Seller\BuyerRatingController::class, 'store'])->name('orders.buyer-rating');

    Route::get('reviews', [Seller\ReviewController::class, 'index'])->name('reviews.index');
    Route::post('reviews/{review}/reply', [Seller\ReviewController::class, 'reply'])->name('reviews.reply');

    Route::get('orders', [Seller\OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [Seller\OrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order}/payment/accept', [Seller\OrderController::class, 'acceptPayment'])->name('orders.payment.accept');
    Route::post('orders/{order}/payment/reject', [Seller\OrderController::class, 'rejectPayment'])->name('orders.payment.reject');
    Route::post('orders/{order}/refund', [Seller\OrderController::class, 'requestRefund'])->name('orders.refund');
    Route::middleware('throttle:uploads')->group(function () {
        Route::post('orders/{order}/purchase', [Seller\FulfillmentController::class, 'purchase'])->name('orders.purchase');
        Route::post('orders/{order}/ship', [Seller\FulfillmentController::class, 'ship'])->name('orders.ship');
        Route::post('orders/{order}/refund-proof', [Seller\FulfillmentController::class, 'refundProof'])->name('orders.refund-proof');
    });
    Route::post('orders/{order}/adjustment/verify', [Seller\FulfillmentController::class, 'verifyAdjustment'])->name('orders.adjustment.verify');
    Route::post('orders/{order}/ready-for-pickup', [Seller\FulfillmentController::class, 'readyForPickup'])->name('orders.ready');
    Route::post('orders/{order}/pickup/verify', [Seller\FulfillmentController::class, 'verifyPickup'])->middleware('throttle:10,1')->name('orders.pickup.verify');
});

/*
| Admin
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    // 2FA wajib (PRD §5.12): halaman setup & tantangan berada di luar middleware admin.2fa.
    Route::get('/2fa/setup', [Admin\TwoFactorController::class, 'setup'])->name('2fa.setup');
    Route::post('/2fa/setup', [Admin\TwoFactorController::class, 'confirm'])->name('2fa.confirm');
    Route::get('/2fa/challenge', [Admin\TwoFactorController::class, 'challenge'])->name('2fa.challenge');
    Route::post('/2fa/challenge', [Admin\TwoFactorController::class, 'verify'])->name('2fa.verify');

    Route::middleware('admin.2fa')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::get('/2fa/recovery-codes', [Admin\TwoFactorController::class, 'recovery'])->name('2fa.recovery');
        Route::post('/2fa/recovery-codes', [Admin\TwoFactorController::class, 'regenerate'])->name('2fa.regenerate');

        Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
        Route::post('/users/{user}/suspend', [Admin\UserController::class, 'suspend'])->name('users.suspend');
        Route::post('/users/{user}/ban', [Admin\UserController::class, 'ban'])->name('users.ban');
        Route::post('/users/{user}/activate', [Admin\UserController::class, 'activate'])->name('users.activate');
        Route::post('/users/{user}/force-logout', [Admin\UserController::class, 'forceLogout'])->name('users.force-logout');
        Route::post('/users/{user}/reset-password', [Admin\UserController::class, 'resetPassword'])->middleware('throttle:5,1')->name('users.reset-password');
        Route::post('/users/{user}/role', [Admin\UserController::class, 'changeRole'])->name('users.role');

        Route::get('/seller-applications', [Admin\SellerApplicationController::class, 'index'])->name('seller-applications.index');
        Route::get('/seller-applications/{profile}', [Admin\SellerApplicationController::class, 'show'])->name('seller-applications.show');
        Route::post('/seller-applications/{profile}/approve', [Admin\SellerApplicationController::class, 'approve'])->name('seller-applications.approve');
        Route::post('/seller-applications/{profile}/reject', [Admin\SellerApplicationController::class, 'reject'])->name('seller-applications.reject');

        Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/pickup-reset', [Admin\OrderController::class, 'resetPickup'])->name('orders.pickup-reset');

        Route::get('/moderation', [Admin\ModerationController::class, 'index'])->name('moderation.index');
        Route::post('/trips/{trip}/hide', [Admin\TripModerationController::class, 'hide'])->name('trips.hide');
        Route::post('/trips/{trip}/unhide', [Admin\TripModerationController::class, 'unhide'])->name('trips.unhide');
        Route::post('/products/{product}/approve', [Admin\ModerationController::class, 'approveProduct'])->name('products.approve');
        Route::post('/products/{product}/hide', [Admin\ModerationController::class, 'hideProduct'])->name('products.hide');
        Route::post('/products/{product}/unhide', [Admin\ModerationController::class, 'unhideProduct'])->name('products.unhide');
        Route::post('/reviews/{review}/hide', [Admin\ModerationController::class, 'hideReview'])->name('reviews.hide');
        Route::post('/reviews/{review}/unhide', [Admin\ModerationController::class, 'unhideReview'])->name('reviews.unhide');

        Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{report}', [Admin\ReportController::class, 'show'])->name('reports.show');
        Route::post('/reports/{report}', [Admin\ReportController::class, 'update'])->name('reports.update');

        Route::get('/disputes', [Admin\DisputeController::class, 'index'])->name('disputes.index');
        Route::get('/disputes/{dispute}', [Admin\DisputeController::class, 'show'])->name('disputes.show');
        Route::post('/disputes/{dispute}/review', [Admin\DisputeController::class, 'review'])->name('disputes.review');
        Route::post('/disputes/{dispute}/decide', [Admin\DisputeController::class, 'decide'])->name('disputes.decide');

        Route::get('/support', [Admin\SupportController::class, 'index'])->name('support.index');
        Route::post('/support/{conversation}/close', [Admin\SupportController::class, 'close'])->name('support.close');
        Route::post('/support/{conversation}/reopen', [Admin\SupportController::class, 'reopen'])->name('support.reopen');

        Route::prefix('master')->name('master.')->group(function () {
            Route::get('/categories', [Admin\MasterDataController::class, 'categories'])->name('categories.index');
            Route::post('/categories', [Admin\MasterDataController::class, 'storeCategory'])->name('categories.store');
            Route::put('/categories/{category}', [Admin\MasterDataController::class, 'updateCategory'])->name('categories.update');
            Route::delete('/categories/{category}', [Admin\MasterDataController::class, 'destroyCategory'])->name('categories.destroy');
            Route::get('/banned-words', [Admin\MasterDataController::class, 'bannedWords'])->name('banned-words.index');
            Route::post('/banned-words', [Admin\MasterDataController::class, 'storeBannedWord'])->name('banned-words.store');
            Route::delete('/banned-words/{bannedWord}', [Admin\MasterDataController::class, 'destroyBannedWord'])->name('banned-words.destroy');
            Route::get('/cities', [Admin\MasterDataController::class, 'cities'])->name('cities.index');
        });

        Route::get('/settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');

        Route::get('/audit-logs', [Admin\LogController::class, 'audit'])->name('audit-logs.index');
        Route::get('/login-logs', [Admin\LogController::class, 'logins'])->name('login-logs.index');

        Route::get('/integrations', Admin\IntegrationController::class)->name('integrations');
    });
});

require __DIR__.'/auth.php';
