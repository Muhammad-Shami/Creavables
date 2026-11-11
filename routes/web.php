<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminPageController as Admin;
use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Public storefront routes
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/shop', [PageController::class, 'shop'])->name('shop');
Route::get('/product-details', [PageController::class, 'productDetails'])->name('product-details');
Route::get('/cart', [PageController::class, 'cart'])->name('cart');
Route::get('/checkout', [PageController::class, 'checkout'])->name('checkout');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/order-confirmation', [PageController::class, 'confirmation'])->name('order-confirmation');

// Customer authentication (guest)
Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [CustomerAuthController::class, 'login']);
Route::get('/register', [CustomerAuthController::class, 'showRegister'])->name('register');
Route::post('/register', [CustomerAuthController::class, 'register']);

// Protected customer routes
Route::middleware('auth.customer')->group(function () {
    Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('logout');
    Route::get('/my-account', [PageController::class, 'account'])->name('my-account');
    Route::get('/my-orders', [PageController::class, 'orders'])->name('my-orders');
});

// Admin panel routes
Route::prefix('admin')->name('admin.')->group(function () {
    // Admin authentication (guest)
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login']);

    // Protected admin routes
    Route::middleware('auth.admin')->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [Admin::class, 'dashboard'])->name('dashboard');
        Route::get('/products', [Admin::class, 'products'])->name('products');
        Route::get('/add-product', [Admin::class, 'addProduct'])->name('add-product');
        Route::get('/edit-product', [Admin::class, 'editProduct'])->name('edit-product');
        Route::get('/orders', [Admin::class, 'orders'])->name('orders');
        Route::get('/customers', [Admin::class, 'customers'])->name('customers');
    });
});
