<?php

namespace Tests\Feature;

use App\Models\ProductReview;
use App\Models\User;
use App\Services\LoginDeviceTracker;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class BrevoEmailTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.brevo.api_key' => 'test-key',
            'services.brevo.sender_email' => 'shop@craveable.test',
            'services.brevo.sender_name' => 'Craveable',
            'services.brevo.admin_email' => 'owner@craveable.test',
            'services.brevo.low_stock_threshold' => 5,
        ]);

        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => '<x@brevo>'], 201)]);
    }

    private function subjects(): array
    {
        return Http::recorded()
            ->filter(fn ($pair) => str_contains($pair[0]->url(), 'api.brevo.com'))
            ->map(fn ($pair) => $pair[0]['to'][0]['email'] . ' | ' . $pair[0]['subject'])
            ->values()
            ->all();
    }

    private function assertEmailSent(string $to, string $subjectContains): void
    {
        Http::assertSent(function (HttpRequest $request) use ($to, $subjectContains) {
            return str_contains($request->url(), 'api.brevo.com/v3/smtp/email')
                && $request->hasHeader('api-key', 'test-key')
                && $request['to'][0]['email'] === $to
                && str_contains($request['subject'], $subjectContains)
                && str_contains($request['htmlContent'], 'Craveable');
        });
    }

    private function product(int $stock = 10): int
    {
        $categoryId = DB::table('categories')->insertGetId(['category_name' => 'Email Test ' . Str::random(4)]);

        return DB::table('products')->insertGetId([
            'category_id' => $categoryId,
            'name' => 'Velvet Cupcake',
            'price' => 250,
            'stock' => $stock,
            'availability_status' => 'available',
        ]);
    }

    private function customer(string $email = 'sara@example.com'): User
    {
        $user = User::create(['name' => 'Sara', 'email' => $email, 'password' => 'password123', 'role' => 'customer']);
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    private function admin(): User
    {
        return User::create(['name' => 'Boss', 'email' => 'boss@example.com', 'password' => 'password123', 'role' => 'admin']);
    }

    private function order(User $user, string $status = 'Pending', ?int $productId = null): int
    {
        $orderId = DB::table('orders')->insertGetId([
            'user_id' => $user->user_id,
            'customer_name' => $user->name,
            'phone' => '03001234567',
            'email' => $user->email,
            'address' => 'House 1, Street 2',
            'city' => 'Lahore',
            'total' => 500,
            'payment_method' => 'Cash on Delivery',
            'status' => $status,
            'order_date' => now(),
        ], 'order_id');

        DB::table('order_details')->insert([
            'order_id' => $orderId, 'product_id' => $productId ?? $this->product(), 'quantity' => 2, 'unit_price' => 250, 'subtotal' => 500,
        ]);

        return $orderId;
    }

    public function test_registration_sends_welcome_and_admin_emails(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ali', 'email' => 'ali@example.com', 'phone' => '03001234567', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect(route('verification.notice'));
        $this->assertGuest();

        $this->assertEmailSent('ali@example.com', 'Verify your email for Craveable');
        $this->assertEmailSent('ali@example.com', 'Welcome to Craveable');
        $this->assertEmailSent('owner@craveable.test', 'New customer registered');
    }

    public function test_login_from_new_device_sends_alert_but_known_device_does_not(): void
    {
        $user = $this->customer();
        $credentials = ['email' => 'sara@example.com', 'password' => 'password123'];

        $this->post(route('login.authenticate'), $credentials)->assertRedirect();
        $this->assertCount(0, $this->subjects(), 'First ever login only registers the device.');
        $cookie = DB::table('user_devices')->where('user_id', $user->user_id)->count();
        $this->assertSame(1, $cookie);

        $this->post(route('logout'));
        $this->flushSession();
        $this->post(route('login.authenticate'), $credentials)->assertRedirect();
        $this->assertEmailSent('sara@example.com', 'New sign-in');
    }

    public function test_known_device_cookie_skips_alert(): void
    {
        $user = $this->customer();
        DB::table('user_devices')->insert(['user_id' => $user->user_id, 'device_hash' => hash('sha256', 'known-device'), 'created_at' => now()]);

        $this->withCookie(LoginDeviceTracker::COOKIE, 'known-device')
            ->post(route('login.authenticate'), ['email' => 'sara@example.com', 'password' => 'password123'])
            ->assertRedirect();

        $this->assertCount(0, $this->subjects());
    }

    public function test_forgot_password_sends_link_and_reset_works(): void
    {
        $user = $this->customer();

        $this->post(route('password.email'), ['email' => 'sara@example.com'])->assertSessionHas('success');
        $this->assertEmailSent('sara@example.com', 'Reset your Craveable password');

        $this->post(route('password.email'), ['email' => 'nobody@example.com'])->assertSessionHas('success');
        $this->assertCount(1, $this->subjects(), 'Unknown emails get the same message but no email.');

        $token = Password::broker()->createToken($user);
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk()->assertSee('Choose a new password');
        $this->post(route('password.update'), [
            'token' => $token, 'email' => 'sara@example.com', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1',
        ])->assertRedirect(route('login'));

        $this->post(route('login.authenticate'), ['email' => 'sara@example.com', 'password' => 'newpassword1'])->assertRedirect(route('my-account'));
    }

    public function test_checkout_sends_order_placed_admin_order_and_low_stock(): void
    {
        $productId = $this->product(6);

        $this->post(route('cart.add', $productId), ['quantity' => 2]);
        $this->withSession($this->verifiedPhoneSession())->post(route('checkout.place'), [
            'customer_name' => 'Guest Buyer', 'phone' => '0300 1234567', 'email' => 'guest@example.com',
            'address' => 'Street 5', 'payment_method' => 'Cash on Delivery',
        ])->assertRedirect(route('order-confirmation'));

        $orderId = DB::table('orders')->value('order_id');
        $this->assertSame('guest@example.com', DB::table('orders')->value('email'));
        $this->assertEmailSent('guest@example.com', "We received your order #{$orderId}");
        $this->assertEmailSent('owner@craveable.test', "New order #{$orderId}");
        $this->assertEmailSent('owner@craveable.test', 'Low stock: Velvet Cupcake (4 left)');
    }

    public function test_status_changes_send_matching_emails(): void
    {
        $admin = $this->admin();
        $orderId = $this->order($this->customer());

        foreach (['Confirmed' => 'is confirmed', 'Baking' => null, 'Out for Delivery' => 'is out for delivery', 'Delivered' => 'has been delivered'] as $status => $subject) {
            $this->actingAs($admin)->put(route('admin.update-order-status', $orderId), ['status' => $status])->assertSessionHas('success');
            if ($subject) {
                $this->assertEmailSent('sara@example.com', $subject);
            }
        }
        $this->assertCount(3, $this->subjects(), 'Baking does not send an email.');

        $second = $this->order(User::where('email', 'sara@example.com')->first());
        $this->actingAs($admin)->put(route('admin.update-order-status', $second), ['status' => 'Cancelled']);
        $this->assertEmailSent('sara@example.com', "Your order #{$second} has been cancelled");
    }

    public function test_payment_received_and_failed_emails(): void
    {
        $admin = $this->admin();
        $orderId = $this->order($this->customer());

        $this->actingAs($admin)->post(route('admin.update-payment-status', $orderId), ['payment_status' => 'Failed', 'payment_note' => 'Customer was not home'])->assertSessionHas('success');
        $this->assertEmailSent('sara@example.com', "Payment issue with order #{$orderId}");

        $this->actingAs($admin)->post(route('admin.update-payment-status', $orderId), ['payment_status' => 'Paid'])->assertSessionHas('success');
        $this->assertEmailSent('sara@example.com', "Payment received for order #{$orderId}");
        $this->assertEmailSent('owner@craveable.test', "Payment received for order #{$orderId}");
        $this->assertSame('Paid', DB::table('orders')->where('order_id', $orderId)->value('payment_status'));
    }

    public function test_delivered_email_links_each_product_to_its_reviews(): void
    {
        $user = $this->customer();
        $productId = $this->product();
        $orderId = $this->order($user, 'Out for Delivery', $productId);

        $this->actingAs($this->admin())->put(route('admin.update-order-status', $orderId), ['status' => 'Delivered']);

        Http::assertSent(fn (HttpRequest $r) => str_contains($r['subject'], 'has been delivered')
            && str_contains($r['htmlContent'], route('product-details', $productId) . '#reviews')
            && !str_contains(strtolower($r['htmlContent']), 'return'));

        $this->actingAs($user)->get(route('my-orders.details', $orderId))
            ->assertOk()
            ->assertSee('Write a review')
            ->assertDontSee('Request a return');
    }

    public function test_review_submission_and_approval_emails(): void
    {
        $user = $this->customer();
        $productId = $this->product();
        $this->order($user, 'Delivered', $productId);

        $this->actingAs($user)->post(route('product-reviews.store', $productId), ['rating' => 4, 'review' => 'Soft and fresh, loved it'])->assertSessionHas('success');
        $this->assertEmailSent('owner@craveable.test', 'New review to approve');

        $review = ProductReview::first();
        $this->actingAs($this->admin())->post(route('admin.reviews.approve', $review->review_id))->assertSessionHas('success');
        $this->assertEmailSent('sara@example.com', 'Your review is now live');
    }

    public function test_admin_stock_edit_triggers_low_stock_once(): void
    {
        $admin = $this->admin();
        $productId = $this->product(20);
        $product = DB::table('products')->where('product_id', $productId)->first();
        $form = ['name' => $product->name, 'category_id' => $product->category_id, 'price' => 250, 'availability_status' => 'available'];

        $this->actingAs($admin)->put(route('admin.update-product', $productId), $form + ['stock' => 3]);
        $this->actingAs($admin)->put(route('admin.update-product', $productId), $form + ['stock' => 2]);

        $this->assertEmailSent('owner@craveable.test', 'Low stock: Velvet Cupcake (3 left)');
        $this->assertCount(1, $this->subjects());
    }

    public function test_custom_cake_request_emails_customer_and_admin(): void
    {
        $this->post(route('custom-cake.store'), [
            'customer_name' => 'Hina', 'phone' => '03001234567', 'email' => 'hina@example.com',
            'delivery_address' => 'House 9', 'city' => 'Karachi', 'flavour' => 'Chocolate', 'size' => '2 lb',
            'design_description' => 'Two tier with roses', 'preferred_date' => now()->addDays(5)->toDateString(), 'advance_agreed' => '1',
        ])->assertRedirect();

        $request = \App\Models\CustomCakeRequest::first();
        $this->assertEmailSent('hina@example.com', 'We received your custom cake request #' . $request->request_id);
        $this->assertEmailSent('owner@craveable.test', 'New custom cake request #' . $request->request_id);
        Http::assertSent(fn (HttpRequest $r) => str_contains($r['htmlContent'], route('custom-cake.track', $request->token)));

        $categoryId = DB::table('categories')->insertGetId(['category_name' => 'Custom']);
        DB::table('products')->insert(['category_id' => $categoryId, 'name' => 'Customized Cake', 'price' => 0, 'stock' => 0, 'availability_status' => 'available']);

        $this->actingAs($this->admin())->post(route('admin.custom-cake-requests.confirm', $request->request_id), [
            'final_price' => 5000, 'advance_amount' => 2000, 'advance_received' => '1',
        ])->assertRedirect();

        $this->assertEmailSent('hina@example.com', 'Your custom cake request #' . $request->request_id . ' is approved');
        $this->assertEmailSent('owner@craveable.test', 'Payment received for order #');
        Http::assertSent(fn (HttpRequest $r) => str_contains($r['htmlContent'], 'Rs. 3,000.00'));
        Http::assertNotSent(fn (HttpRequest $r) => $r['to'][0]['email'] === 'hina@example.com' && str_contains($r['subject'], 'is confirmed'));
    }

    public function test_every_template_renders(): void
    {
        $user = $this->customer();
        $orderId = $this->order($user, 'Delivered');
        $productId = DB::table('order_details')->where('order_id', $orderId)->value('product_id');
        $review = ProductReview::create(['product_id' => $productId, 'user_id' => $user->user_id, 'rating' => 5, 'review' => 'Great stuff', 'status' => 'approved']);

        $emails = app(\App\Services\EmailNotifications::class);
        $emails->welcome($user);
        $emails->verifyEmail($user, 'https://craveable.test/verify/1/abc', '482913');
        $emails->loginAlert($user, ['browser' => 'Chrome on Windows', 'ip' => '1.2.3.4', 'time' => 'now']);
        $emails->forgotPassword($user, 'abc');
        $emails->orderPlaced($orderId);
        $emails->orderConfirmed($orderId);
        $emails->paymentSuccessful($orderId, 500);
        $emails->paymentFailed($orderId, 'Declined');
        $emails->orderShipped($orderId);
        $emails->orderDelivered($orderId);
        $emails->orderCancelled($orderId);
        $emails->reviewApproved($review);
        $emails->adminNewCustomer($user);
        $emails->adminNewOrder($orderId);
        $emails->adminPaymentReceived($orderId, 500);
        $emails->adminLowStock(DB::table('products')->where('product_id', $productId)->first(), 2);
        $emails->adminNewReview($review);
        $cake = \App\Models\CustomCakeRequest::create([
            'token' => (string) Str::uuid(), 'customer_name' => 'Hina', 'phone' => '0300', 'email' => 'hina@example.com',
            'delivery_address' => 'House 9', 'flavour' => 'Vanilla', 'size' => '1 lb', 'design_description' => 'Simple', 'status' => 'New',
        ]);
        $emails->customCakeRequestReceived($cake);
        $emails->adminNewCustomCakeRequest($cake);
        $cake->update(['final_price' => 3000, 'advance_amount' => 1000, 'admin_notes' => 'Internal only']);
        $emails->customCakeRequestApproved($cake, $orderId);

        $this->assertCount(20, $this->subjects());
        Http::assertNotSent(fn (HttpRequest $r) => str_contains($r['htmlContent'], 'Internal only'));

    }

    public function test_nothing_is_sent_when_brevo_is_not_configured(): void
    {
        config(['services.brevo.api_key' => null]);

        $this->post(route('register.store'), [
            'name' => 'Ali', 'email' => 'ali@example.com', 'phone' => '03001234567', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect(route('verification.notice'));

        Http::assertNothingSent();
    }
}
