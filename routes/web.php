<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Admin\AdminPageController as Admin;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminCustomerController;
use App\Http\Controllers\Admin\AdminContactMessageController;
use App\Http\Middleware\AdminMiddleware;


Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/shop', [PageController::class, 'shop'])->name('shop');
Route::get('/product-details', [PageController::class, 'productDetails'])->name('product-details');
Route::get('/cart', [PageController::class, 'cart'])->name('cart');

// Checkout
Route::get('/checkout', [PageController::class, 'checkout'])->name('checkout');
Route::post('/checkout', [PageController::class, 'processCheckout'])->name('checkout.process');

// Customer Auth placeholders (Member 4)
Route::get('/login', [PageController::class, 'login'])->name('login');
Route::get('/register', [PageController::class, 'register'])->name('register');

// Contact Us (Member 5)
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [PageController::class, 'submitContact'])->name('contact.submit');

// Order Confirmation (Member 5)
Route::get('/order-confirmation', [PageController::class, 'confirmation'])->name('order-confirmation');

// Customer Account & Orders
Route::get('/my-account', [PageController::class, 'account'])->name('my-account');
Route::get('/my-orders', [PageController::class, 'orders'])->name('my-orders');

// Public / General Logout
Route::match(['get', 'post'], '/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect()->route('home')->with('success', 'Logged out successfully.');
})->name('logout');


Route::prefix('admin')->name('admin.')->group(function () {
    // Admin Login GET (Member 4 placeholder view)
    Route::get('/login', [Admin::class, 'login'])->name('login');

    // Admin Login POST handler (standard Laravel Auth integration)
    Route::post('/login', function (Request $request) {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password'], 'role' => 'admin'])) {
            $request->session()->regenerate();
            return redirect()->intended(route('admin.dashboard'))->with('success', 'Welcome back to Craveables Admin!');
        }

        return back()->withErrors(['email' => 'Invalid administrator credentials.'])->withInput();
    })->name('login.post');

    // Admin Logout
    Route::match(['get', 'post'], '/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login')->with('success', 'You have been logged out of the admin panel.');
    })->name('logout');

    // Admin Management Area (Protected: block customers from accessing admin)
    Route::middleware([AdminMiddleware::class])->group(function () {
        // Dashboard
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Products CRUD
        Route::get('/products', [AdminProductController::class, 'index'])->name('products');
        Route::get('/add-product', [AdminProductController::class, 'create'])->name('add-product');
        Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
        Route::get('/edit-product/{id?}', [AdminProductController::class, 'edit'])->name('edit-product');
        Route::put('/products/{id}', [AdminProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{id}', [AdminProductController::class, 'destroy'])->name('products.destroy');

        // Categories CRUD
        Route::prefix('categories')->name('categories.')->group(function () {
            Route::get('/', [AdminCategoryController::class, 'index'])->name('index');
            Route::post('/', [AdminCategoryController::class, 'store'])->name('store');
            Route::put('/{id}', [AdminCategoryController::class, 'update'])->name('update');
            Route::delete('/{id}', [AdminCategoryController::class, 'destroy'])->name('destroy');
        });

        // Orders Management
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders');
        Route::get('/orders/{id}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{id}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.update-status');

        // Customer Management
        Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers');
        Route::get('/customers/{id}', [AdminCustomerController::class, 'show'])->name('customers.show');

        // Contact Messages Management
        Route::prefix('contact-messages')->name('contact-messages.')->group(function () {
            Route::get('/', [AdminContactMessageController::class, 'index'])->name('index');
            Route::get('/{id}', [AdminContactMessageController::class, 'show'])->name('show');
            Route::post('/{id}/toggle-read', [AdminContactMessageController::class, 'toggleRead'])->name('toggle-read');
            Route::delete('/{id}', [AdminContactMessageController::class, 'destroy'])->name('destroy');
        });
    });
});
