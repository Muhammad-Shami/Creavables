<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Admin\AdminPageController as Admin;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminContactMessageController;
use App\Http\Controllers\Admin\AdminCustomerController;
use App\Http\Controllers\Admin\AdminDietaryTagController;
use App\Http\Controllers\Admin\AdminReviewController;
use App\Http\Controllers\Admin\CustomCakeRequestController as AdminCustomCakeRequests;
use App\Http\Controllers\CustomCakeController;
use App\Http\Controllers\CakeDesignerController;
use App\Http\Controllers\SafepayController;

/*
|--------------------------------------------------------------------------
| Public Storefront Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [PageController::class, 'home'])->name('home');
Route::post('/reviews', [PageController::class, 'submitReview'])->name('reviews.store');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/shop', [PageController::class, 'shop'])->name('shop');

// Customized cake enquiries are separate from normal cart checkout.
Route::get('/customize-cake', [CustomCakeController::class, 'create'])->name('custom-cake.create');
Route::post('/customize-cake', [CustomCakeController::class, 'store'])->name('custom-cake.store');
Route::get('/customize-cake/request/{token}', [CustomCakeController::class, 'track'])->name('custom-cake.track');
Route::post('/customize-cake/request/{token}/pay-advance', [CustomCakeController::class, 'payAdvance'])
    ->middleware('throttle:6,1')
    ->name('custom-cake.pay-advance');

// The live designer is part of the Customize Cake page; this adds a designed cake to the cart.
Route::redirect('/cake-designer', '/customize-cake');
Route::post('/cake-designer', [CakeDesignerController::class, 'store'])->name('cake-designer.store');

// Optional ID allows the product card to open the selected product.
// Without an ID, the controller redirects the visitor back to the shop.
Route::get('/product-details/{id?}', [PageController::class, 'productDetails'])
    ->name('product-details');

/*
|--------------------------------------------------------------------------
| Cart and Checkout Routes (Member 3)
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
| Customer Authentication Routes (Member 4)
|--------------------------------------------------------------------------
*/

Route::get('/login', [CustomerAuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [CustomerAuthController::class, 'login'])
    ->name('login.authenticate');

Route::controller(\App\Http\Controllers\Auth\EmailVerificationController::class)->group(function () {
    Route::get('/verify-email', 'notice')->name('verification.notice');
    Route::post('/verify-email/change', 'changeEmail')->middleware('throttle:5,1')->name('verification.change');
    Route::post('/verify-email/resend', 'resend')->middleware('throttle:6,1')->name('verification.send');
    Route::get('/verify-email/{id}/{hash}', 'verify')->middleware('throttle:12,1')->name('verification.verify');
});

Route::get('/register', [CustomerAuthController::class, 'showRegister'])
    ->name('register');

Route::post('/register', [CustomerAuthController::class, 'register'])
    ->name('register.store');

Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])
    ->name('password.request');

Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])
    ->name('password.email');

Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])
    ->name('password.reset');

Route::post('/reset-password', [PasswordResetController::class, 'reset'])
    ->name('password.update');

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

// Phone number verification (SMS code).
Route::middleware('auth.customer')->controller(\App\Http\Controllers\Auth\PhoneVerificationController::class)->group(function () {
    Route::get('/verify-phone', 'notice')->name('phone.verify.notice');
    Route::post('/verify-phone/send', 'send')->middleware('throttle:6,1')->name('phone.verify.send');
    Route::post('/verify-phone/confirm', 'confirm')->middleware('throttle:15,1')->name('phone.verify.confirm');
    Route::post('/verify-phone/cancel-change', 'cancelChange')->name('phone.verify.cancel-change');
});

// Guests verify the number they order with, for this browser session.
Route::controller(\App\Http\Controllers\Auth\PhoneVerificationController::class)->group(function () {
    Route::post('/phone-code/send', 'sendForVisitor')->middleware('throttle:6,1')->name('phone.visitor.send');
    Route::post('/phone-code/verify', 'verifyForVisitor')->middleware('throttle:15,1')->name('phone.visitor.verify');
});

Route::post('/logout', [CustomerAuthController::class, 'logout'])
    ->middleware('auth.customer')
    ->name('logout');

Route::middleware(['auth.customer', 'phone.verified'])->group(function () {

    Route::get('/my-account', [PageController::class, 'account'])
        ->name('my-account');

    Route::get('/my-orders', [PageController::class, 'orders'])
        ->name('my-orders');

    Route::get('/my-orders/{id}', [PageController::class, 'orderDetails'])
        ->name('my-orders.details');

    Route::post('/product-details/{id}/reviews', [PageController::class, 'storeProductReview'])
        ->name('product-reviews.store');

    Route::put('/my-account/update', [PageController::class, 'updateProfile'])
        ->name('my-account.update');

    Route::put('/my-account/change-password', [PageController::class, 'changePassword'])
        ->name('my-account.change-password');
});

/*
|--------------------------------------------------------------------------
| Admin Authentication Routes (Member 5)
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [Admin::class, 'login'])->name('login');

    Route::post('/login', [Admin::class, 'authenticate'])
        ->name('authenticate');
});

/*
|--------------------------------------------------------------------------
| Protected Admin Routes (Member 5)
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

        Route::get('/edit-product', function () {
            return redirect()->route('admin.products');
        });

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

        Route::post('/orders/{id}/mark-balance-paid', [Admin::class, 'markBalanceAsPaid'])
            ->name('mark-balance-paid');

        Route::post('/orders/{id}/payment-status', [Admin::class, 'updatePaymentStatus'])
            ->name('update-payment-status');

        Route::get('/reviews', [AdminReviewController::class, 'index'])
            ->name('reviews.index');
        Route::post('/reviews/{id}/approve', [AdminReviewController::class, 'approve'])
            ->name('reviews.approve');
        Route::delete('/reviews/{id}', [AdminReviewController::class, 'destroy'])
            ->name('reviews.destroy');

        Route::get('/customers', [AdminCustomerController::class, 'index'])
            ->name('customers');

        Route::get('/customers/{id}', [AdminCustomerController::class, 'show'])
            ->name('customers.show');

        Route::get('/categories', [AdminCategoryController::class, 'index'])
            ->name('categories.index');
        Route::post('/categories', [AdminCategoryController::class, 'store'])
            ->name('categories.store');
        Route::put('/categories/{id}', [AdminCategoryController::class, 'update'])
            ->name('categories.update');
        Route::delete('/categories/{id}', [AdminCategoryController::class, 'destroy'])
            ->name('categories.destroy');

        Route::get('/dietary-tags', [AdminDietaryTagController::class, 'index'])
            ->name('dietary-tags.index');
        Route::post('/dietary-tags', [AdminDietaryTagController::class, 'store'])
            ->name('dietary-tags.store');
        Route::put('/dietary-tags/{id}', [AdminDietaryTagController::class, 'update'])
            ->name('dietary-tags.update');
        Route::delete('/dietary-tags/{id}', [AdminDietaryTagController::class, 'destroy'])
            ->name('dietary-tags.destroy');

        Route::get('/contact-messages', [AdminContactMessageController::class, 'index'])
            ->name('contact-messages.index');
        Route::get('/contact-messages/{id}', [AdminContactMessageController::class, 'show'])
            ->name('contact-messages.show');
        Route::post('/contact-messages/{id}/toggle-read', [AdminContactMessageController::class, 'toggleRead'])
            ->name('contact-messages.toggle-read');
        Route::post('/contact-messages/{id}/reply', [AdminContactMessageController::class, 'reply'])
            ->name('contact-messages.reply');
        Route::delete('/contact-messages/{id}', [AdminContactMessageController::class, 'destroy'])
            ->name('contact-messages.destroy');

        Route::get('/custom-cake-requests', [AdminCustomCakeRequests::class, 'index'])
            ->name('custom-cake-requests');
        Route::get('/custom-cake-requests/{id}', [AdminCustomCakeRequests::class, 'show'])
            ->name('custom-cake-requests.show');
        Route::patch('/custom-cake-requests/{id}/status', [AdminCustomCakeRequests::class, 'updateStatus'])
            ->name('custom-cake-requests.status');
        Route::post('/custom-cake-requests/{id}/confirm-order', [AdminCustomCakeRequests::class, 'confirmOrder'])
            ->name('custom-cake-requests.confirm');
        Route::post('/custom-cake-requests/{id}/quote', [AdminCustomCakeRequests::class, 'sendQuote'])
            ->name('custom-cake-requests.quote');
        Route::get('/whatsapp-offers', [\App\Http\Controllers\Admin\WhatsAppOfferController::class, 'index'])
            ->name('whatsapp-offers');
        Route::post('/whatsapp-offers', [\App\Http\Controllers\Admin\WhatsAppOfferController::class, 'send'])
            ->name('whatsapp-offers.send');
        Route::delete('/whatsapp-offers/{id}', [\App\Http\Controllers\Admin\WhatsAppOfferController::class, 'destroy'])
            ->name('whatsapp-offers.destroy');
    });
Route::match(['get', 'post'], '/payments/safepay/complete', [SafepayController::class, 'complete'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])->name('safepay.complete');
Route::get('/payments/safepay/cancel', [SafepayController::class, 'cancel'])->name('safepay.cancel');
Route::get('/payments/safepay/result', [SafepayController::class, 'finish'])
    ->middleware('signed')
    ->name('safepay.result');
Route::post('/payments/safepay/webhook', [SafepayController::class, 'webhook'])
    ->name('safepay.webhook');
