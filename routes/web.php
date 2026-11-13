
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Admin\AdminPageController as Admin;

Route::get('/', [PageController::class, 'home'])->name('home');

Route::get('/about', [PageController::class, 'about'])->name('about');

Route::get('/shop', [PageController::class, 'shop'])->name('shop');

Route::get('/product-details/{id?}', [PageController::class, 'productDetails'])->name('product-details');

Route::get('/cart', [PageController::class, 'cart'])->name('cart');

Route::get('/checkout', [PageController::class, 'checkout'])->name('checkout');

Route::get('/login', [PageController::class, 'login'])->name('login');

Route::get('/register', [PageController::class, 'register'])->name('register');

Route::get('/contact', [PageController::class, 'contact'])->name('contact');

Route::get('/order-confirmation', [PageController::class, 'confirmation'])->name('order-confirmation');

Route::get('/my-account', [PageController::class, 'account'])->name('my-account');

Route::get('/my-orders', [PageController::class, 'orders'])->name('my-orders');

Route::prefix('admin')->name('admin.')->group(function () {

    Route::get('/login', [Admin::class, 'login'])->name('login');

    Route::get('/dashboard', [Admin::class, 'dashboard'])->name('dashboard');

    Route::get('/products', [Admin::class, 'products'])->name('products');

    Route::get('/add-product', [Admin::class, 'addProduct'])->name('add-product');

    Route::get('/edit-product', [Admin::class, 'editProduct'])->name('edit-product');

    Route::get('/orders', [Admin::class, 'orders'])->name('orders');

    Route::get('/customers', [Admin::class, 'customers'])->name('customers');

});
