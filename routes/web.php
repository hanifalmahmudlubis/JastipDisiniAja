<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Seller;
use App\Http\Controllers\SellerApplicationController;
use App\Http\Controllers\SellerProfileController;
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
    Route::view('/', 'seller.dashboard')->name('dashboard');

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
