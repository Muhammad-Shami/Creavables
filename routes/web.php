<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\Admin\AdminPageController as Admin;

/*
|--------------------------------------------------------------------------
| Public Storefront Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/shop', [PageController::class, 'shop'])->name('shop');
Route::get('/product-details', [PageController::class, 'productDetails'])->name('product-details');

/*
|--------------------------------------------------------------------------
| Cart and Checkout Routes
|--------------------------------------------------------------------------
*/

Route::get('/cart', [PageController::class, 'cart'])->name('cart');

Route::post('/cart/add/{id}', [PageController::class, 'addToCart'])
    ->name('cart.add');

Route::put('/cart/update/{id}', [PageController::class, 'updateCart'])
    ->name('cart.update');

Route::delete('/cart/remove/{id}', [PageController::class, 'removeFromCart'])
    ->name('cart.remove');

Route::get('/checkout', [PageController::class, 'checkout'])
    ->name('checkout');

Route::post('/checkout', [PageController::class, 'placeOrder'])
    ->name('checkout.place');

/*
|--------------------------------------------------------------------------
| Customer Authentication Routes
|--------------------------------------------------------------------------
*/

Route::get('/login', [CustomerAuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [CustomerAuthController::class, 'login'])
    ->name('login.authenticate');

Route::get('/register', [CustomerAuthController::class, 'showRegister'])
    ->name('register');

Route::post('/register', [CustomerAuthController::class, 'register'])
    ->name('register.store');

/*
|--------------------------------------------------------------------------
| Contact and Order Confirmation Routes
|--------------------------------------------------------------------------
*/

Route::get('/contact', [PageController::class, 'contact'])
    ->name('contact');

Route::post('/contact', [PageController::class, 'sendContact'])
    ->name('contact.send');

Route::get('/order-confirmation', [PageController::class, 'confirmation'])
    ->name('order-confirmation');

/*
|--------------------------------------------------------------------------
| Protected Customer Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth.customer')->group(function () {

    Route::post('/logout', [CustomerAuthController::class, 'logout'])
        ->name('logout');

    Route::get('/my-account', [PageController::class, 'account'])
        ->name('my-account');

    Route::get('/my-orders', [PageController::class, 'orders'])
        ->name('my-orders');

    Route::get('/my-orders/{id}', [PageController::class, 'orderDetails'])
        ->name('my-orders.details');

    Route::put('/my-account/update', [PageController::class, 'updateProfile'])
        ->name('my-account.update');

    Route::put('/my-account/change-password', [PageController::class, 'changePassword'])
        ->name('my-account.change-password');
});

/*
|--------------------------------------------------------------------------
| Admin Authentication Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {

    Route::get('/login', [Admin::class, 'login'])
        ->name('login');

    Route::post('/login', [Admin::class, 'authenticate'])
        ->name('authenticate');

});

/*
|--------------------------------------------------------------------------
| Protected Admin Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->name('admin.')
    ->middleware('auth.admin')
    ->group(function () {

        Route::post('/logout', [Admin::class, 'logout'])
            ->name('logout');

        Route::get('/dashboard', [Admin::class, 'dashboard'])
            ->name('dashboard');

        Route::get('/products', [Admin::class, 'products'])
            ->name('products');

        Route::get('/add-product', [Admin::class, 'addProduct'])
            ->name('add-product');

        Route::post('/add-product', [Admin::class, 'storeProduct'])
            ->name('store-product');

        Route::get('/edit-product/{id}', [Admin::class, 'editProduct'])
            ->name('edit-product');

        Route::put('/edit-product/{id}', [Admin::class, 'updateProduct'])
            ->name('update-product');

        Route::delete('/delete-product/{id}', [Admin::class, 'deleteProduct'])
            ->name('delete-product');

        Route::get('/orders', [Admin::class, 'orders'])
            ->name('orders');

        Route::get('/orders/{id}', [Admin::class, 'orderDetails'])
            ->name('order-details');

        Route::put('/orders/{id}/status', [Admin::class, 'updateOrderStatus'])
            ->name('update-order-status');

        Route::get('/customers', [Admin::class, 'customers'])
            ->name('customers');
    });
