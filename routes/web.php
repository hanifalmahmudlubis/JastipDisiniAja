<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Seller;
use App\Http\Controllers\SellerApplicationController;
use App\Http\Controllers\SellerProfileController;
use App\Http\Controllers\SocialController;
use App\Http\Controllers\TripController;
use Illuminate\Support\Facades\Route;

/*
| Publik
*/
Route::get('/', HomeController::class)->name('home');
Route::get('/trips', [TripController::class, 'index'])->name('trips.index');
Route::get('/trips/{trip}', [TripController::class, 'show'])->name('trips.show');
Route::get('/trips/{trip}/products/{product}', [TripController::class, 'product'])->name('trips.product');
Route::get('/sellers/{user}', [SellerProfileController::class, 'show'])->name('sellers.show');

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
    Route::get('/files/payments/{payment}', [PrivateFileController::class, 'paymentProof'])->name('files.payment-proof');
    Route::get('/files/messages/{message}', [PrivateFileController::class, 'messageAttachment'])->name('files.message-attachment');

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
    Route::post('/chat/start', [ChatController::class, 'start'])->name('chat.start');
    Route::post('/chat/support', [ChatController::class, 'support'])->name('chat.support');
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

    Route::get('orders', [Seller\OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [Seller\OrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order}/payment/accept', [Seller\OrderController::class, 'acceptPayment'])->name('orders.payment.accept');
    Route::post('orders/{order}/payment/reject', [Seller\OrderController::class, 'rejectPayment'])->name('orders.payment.reject');
    Route::post('orders/{order}/refund', [Seller\OrderController::class, 'requestRefund'])->name('orders.refund');
});

/*
| Admin
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('/', 'admin.dashboard')->name('dashboard');

    Route::get('/seller-applications', [Admin\SellerApplicationController::class, 'index'])->name('seller-applications.index');
    Route::get('/seller-applications/{profile}', [Admin\SellerApplicationController::class, 'show'])->name('seller-applications.show');
    Route::post('/seller-applications/{profile}/approve', [Admin\SellerApplicationController::class, 'approve'])->name('seller-applications.approve');
    Route::post('/seller-applications/{profile}/reject', [Admin\SellerApplicationController::class, 'reject'])->name('seller-applications.reject');

    Route::post('/trips/{trip}/hide', [Admin\TripModerationController::class, 'hide'])->name('trips.hide');
    Route::post('/trips/{trip}/unhide', [Admin\TripModerationController::class, 'unhide'])->name('trips.unhide');
});

require __DIR__.'/auth.php';
