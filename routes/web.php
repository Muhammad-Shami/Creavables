<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Admin\AdminPageController as Admin;

// Website Routes
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/shop', [PageController::class, 'shop'])->name('shop');
Route::get('/product-details', [PageController::class, 'productDetails'])->name('product-details');
Route::get('/cart', [PageController::class, 'cart'])->name('cart');
Route::post('/cart/add/{id}', [PageController::class, 'addToCart'])->name('cart.add');
// Update Cart Quantity
Route::put('/cart/update/{id}', [PageController::class, 'updateCart'])
    ->name('cart.update');

// Remove Product from Cart
Route::delete('/cart/remove/{id}', [PageController::class, 'removeFromCart'])
    ->name('cart.remove');
Route::get('/checkout', [PageController::class, 'checkout'])->name('checkout');
Route::post('/checkout', [PageController::class, 'placeOrder'])->name('checkout.place');

Route::get('/login', [PageController::class, 'login'])->name('login');
Route::post('/login', [PageController::class, 'authenticateCustomer'])->name('login.authenticate');

Route::get('/register', [PageController::class, 'register'])->name('register');
Route::post('/register', [PageController::class, 'storeRegistration'])->name('register.store');

Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [PageController::class, 'sendContact'])->name('contact.send');

Route::get('/order-confirmation', [PageController::class, 'confirmation'])->name('order-confirmation');

// Customer Logout
Route::post('/logout', [PageController::class, 'logoutCustomer'])
    ->middleware('auth')
    ->name('logout');

// Protected Customer Routes
Route::get('/my-account', [PageController::class, 'account'])
    ->middleware('auth')
    ->name('my-account');

Route::get('/my-orders', [PageController::class, 'orders'])
    ->middleware('auth')
    ->name('my-orders');

  // Customer Order Details
Route::get('/my-orders/{id}', [PageController::class, 'orderDetails'])
    ->middleware('auth')
    ->name('my-orders.details');  

Route::put('/my-account/update', [PageController::class, 'updateProfile'])
    ->middleware('auth')
    ->name('my-account.update'); 

 // Customer Change Password
Route::put('/my-account/change-password', [PageController::class, 'changePassword'])
    ->middleware('auth')
    ->name('my-account.change-password');   

// Admin Login (Public)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [Admin::class, 'login'])->name('login');
    Route::post('/login', [Admin::class, 'authenticate'])->name('authenticate');
});

// Protected Admin Routes
Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {

    Route::post('/logout', [Admin::class, 'logout'])->name('logout');

    Route::get('/dashboard', [Admin::class, 'dashboard'])->name('dashboard');
    Route::get('/products', [Admin::class, 'products'])->name('products');

    Route::get('/add-product', [Admin::class, 'addProduct'])->name('add-product');
    Route::post('/add-product', [Admin::class, 'storeProduct'])->name('store-product');

    Route::get('/edit-product/{id}', [Admin::class, 'editProduct'])->name('edit-product');
    Route::put('/edit-product/{id}', [Admin::class, 'updateProduct'])->name('update-product');
    Route::delete('/delete-product/{id}', [Admin::class, 'deleteProduct'])->name('delete-product');

    Route::get('/orders', [Admin::class, 'orders'])->name('orders');
    Route::get('/orders/{id}', [Admin::class, 'orderDetails'])->name('order-details');
    Route::put('/orders/{id}/status', [Admin::class, 'updateOrderStatus'])->name('update-order-status');

    Route::get('/customers', [Admin::class, 'customers'])->name('customers');
});
