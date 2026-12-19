<?php

namespace Tests\Feature;

use App\Models\CustomCakeRequest;
use App\Models\User;
use App\Services\PhoneVerificationService;
use App\Services\SmsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class BusinessRulesTest extends TestCase
{
    // SMS messages "sent" during the test, so codes can be read back.
    private array $sms = [];
    private bool $smsWorks = true;

    protected function setUp(): void
    {
        parent::setUp();

        $test = $this;
        $this->app->instance(SmsService::class, new class($test) extends SmsService {
            public function __construct(private $test) {}
            public function isConfigured(): bool { return true; }
            public function send(string $to, string $message): bool { return $this->test->recordSms($to, $message); }
        });

        config([
            'services.sms.phone_verification' => true,
            'services.safepay.secret_key' => 'test-secret',
            'services.safepay.public_key' => 'test-public',
            'services.safepay.webhook_secret' => 'hook-secret',
        ]);
    }

    public function recordSms(string $to, string $message): bool
    {
        if ($this->smsWorks) {
            $this->sms[] = ['to' => $to, 'message' => $message];
        }

        return $this->smsWorks;
    }

    private function lastCode(): string
    {
        preg_match('/\b(\d{6})\b/', end($this->sms)['message'], $match);

        return $match[1];
    }

    private function product(string $name = 'Rule Cake', int $stock = 10, float $price = 1000): int
    {
        $categoryId = DB::table('categories')->where('category_name', 'Rules')->value('category_id')
            ?? DB::table('categories')->insertGetId(['category_name' => 'Rules'], 'category_id');

        return DB::table('products')->insertGetId([
            'category_id' => $categoryId, 'name' => $name, 'price' => $price, 'stock' => $stock, 'availability_status' => 'available',
        ], 'product_id');
    }

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => Hash::make('password123'), 'role' => 'admin']);
    }

    private function customer(bool $phoneVerified = true, string $phone = '+923001234567', string $email = 'sara@example.com'): User
    {
        $user = User::create(['name' => 'Sara', 'email' => $email, 'phone' => $phone, 'password' => Hash::make('password123'), 'role' => 'customer']);
        $user->forceFill(['email_verified_at' => now(), 'phone_verified_at' => $phoneVerified ? now() : null])->save();

        return $user->fresh();
    }

    private function order(array $extra = []): int
    {
        return DB::table('orders')->insertGetId($extra + [
            'customer_name' => 'Buyer', 'phone' => '+923001234567', 'address' => 'Street 1', 'total' => 6000,
            'payment_method' => 'Cash on Delivery', 'status' => 'Pending', 'order_date' => now(),
        ], 'order_id');
    }

    private function webhook(array $payload)
    {
        $body = json_encode($payload);

        return $this->call('POST', route('safepay.webhook'), [], [], [], [
            'HTTP_X_SFPY_SIGNATURE' => hash_hmac('sha512', $body, 'hook-secret'),
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], $body);
    }

    private function fakeSafepay(string $tracker = 'track_1'): void
    {
        Http::fake([
            '*/order/payments/v3/' => Http::response(['data' => ['tracker' => ['token' => $tracker]]]),
            '*/client/passport/v1/token' => Http::response(['data' => 'auth-token']),
            '*' => Http::response([], 200),
        ]);
    }

    private function checkout(array $extra = []): array
    {
        return $extra + ['customer_name' => 'Buyer', 'phone' => '03001234567', 'address' => 'Street 1', 'payment_method' => 'Cash on Delivery'];
    }

    private function cakeRequest(array $extra = []): CustomCakeRequest
    {
        $this->product('Customized Cake', 0, 0);

        return CustomCakeRequest::create($extra + [
            'token' => (string) Str::uuid(), 'customer_name' => 'Cake Buyer', 'phone' => '0300 7654321',
            'delivery_address' => 'Street 9', 'flavour' => 'Chocolate', 'size' => '2 LB',
            'design_description' => 'Unicorn', 'status' => 'Awaiting Customer', 'final_price' => 5000,
        ]);
    }

    // ---------- 1. Delivered orders are final ----------

    public function test_delivered_order_status_cannot_be_changed_by_form_or_direct_request(): void
    {
        $orderId = $this->order(['status' => 'Delivered']);
        $admin = $this->admin();

        foreach (['Pending', 'Confirmed', 'Baking', 'Out for Delivery', 'Cancelled'] as $status) {
            $this->actingAs($admin)->put(route('admin.update-order-status', $orderId), ['status' => $status])
                ->assertSessionHas('error', 'This order has been delivered. Its status is final and cannot be changed.');
            $this->actingAs($admin)->putJson(route('admin.update-order-status', $orderId), ['status' => $status]);
        }

        $this->assertSame('Delivered', DB::table('orders')->where('order_id', $orderId)->value('status'));
        $this->assertSame(0, DB::table('order_status_updates')->where('order_id', $orderId)->count());

        $this->actingAs($admin)->get(route('admin.order-details', $orderId))->assertOk()
            ->assertSee('its status is final', false)
            ->assertDontSee('name="status"', false);
        $this->actingAs($admin)->get(route('admin.orders'))->assertOk()->assertSee('Final');
    }

    public function test_other_statuses_follow_the_normal_workflow(): void
    {
        $orderId = $this->order();
        $admin = $this->admin();

        foreach (['Confirmed', 'Baking', 'Pending', 'Out for Delivery', 'Delivered'] as $status) {
            $this->actingAs($admin)->put(route('admin.update-order-status', $orderId), ['status' => $status])->assertSessionHas('success');
        }

        $this->assertSame('Delivered', DB::table('orders')->where('order_id', $orderId)->value('status'));
        $this->actingAs($admin)->get(route('admin.order-details', $this->order()))->assertSee('name="status"', false);
    }

    // ---------- 2. 30% advance for custom cake orders ----------

    public function test_unpaid_custom_cake_order_cannot_be_confirmed_but_can_be_cancelled(): void
    {
        $orderId = $this->order(['payment_method' => 'Safepay', 'payment_status' => 'Unpaid', 'advance_amount' => 1800, 'balance_amount' => 4200]);
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.update-order-status', $orderId), ['status' => 'Confirmed'])->assertSessionHas('error');
        $this->assertSame('Pending', DB::table('orders')->where('order_id', $orderId)->value('status'));

        $this->actingAs($admin)->get(route('admin.order-details', $orderId))->assertSee('Awaiting Payment')->assertSee('cannot be confirmed until the advance is paid', false);

        // Marking the whole order as paid by hand is refused too.
        $this->actingAs($admin)->post(route('admin.update-payment-status', $orderId), ['payment_status' => 'Paid'])->assertSessionHas('error');
        $this->actingAs($admin)->post(route('admin.mark-balance-paid', $orderId))->assertSessionHas('error');

        $this->actingAs($admin)->put(route('admin.update-order-status', $orderId), ['status' => 'Cancelled'])->assertSessionHas('success');
    }

    public function test_designed_cake_checkout_charges_only_the_advance_and_webhook_confirms_it(): void
    {
        $cakeId = $this->product('Customized Cake', 0, 0);
        $plainId = $this->product('Brownie', 10, 500);
        $designKey = 'cake-abc12345';
        $this->fakeSafepay('track_mix');

        $session = $this->verifiedPhoneSession() + [
            'cart' => ["{$cakeId}:{$designKey}" => 1, $plainId => 2],
            'cake_designs' => [$designKey => ['summary' => 'Heart cake', 'price' => 6000]],
        ];

        // Price sent from the browser is ignored; the advance is 30% of the cake only.
        $this->withSession($session)->get(route('checkout'))->assertOk()
            ->assertSee('Rs. 1,800.00')->assertSee('Rs. 4,200.00')->assertDontSee('value="Cash on Delivery"', false);

        $this->withSession($session)->post(route('checkout.place'), $this->checkout(['payment_method' => 'Safepay', 'total' => 1, 'advance_amount' => 1]))
            ->assertRedirect();
        Http::assertSent(fn ($request) => str_contains($request->url(), '/order/payments/v3/') && $request['amount'] === 180000);

        $order = DB::table('orders')->first();
        $this->assertEquals(7000, $order->total);
        $this->assertEquals(1800, $order->advance_amount);
        $this->assertEquals(5200, $order->balance_amount);
        $this->assertSame('track_mix', $order->safepay_tracker);

        // A payment for the wrong amount is rejected.
        $this->webhook(['type' => 'payment.succeeded', 'data' => ['tracker' => ['token' => 'track_mix'], 'amount' => 700000]])->assertStatus(422);
        $this->assertSame('Unpaid', DB::table('orders')->value('payment_status'));

        // A failed payment leaves the order unconfirmed.
        $this->webhook(['type' => 'payment.failed', 'data' => ['tracker' => ['token' => 'track_mix']]])->assertOk();
        $this->assertNull(DB::table('orders')->value('advance_paid_at'));

        $this->webhook(['type' => 'payment.succeeded', 'data' => ['tracker' => ['token' => 'track_mix'], 'amount' => 180000, 'reference' => 'ref-1']])->assertOk();
        $order = DB::table('orders')->first();
        $this->assertSame('Advance Paid', $order->payment_status);
        $this->assertNotNull($order->advance_paid_at);

        // Now the admin can confirm, then collect the balance.
        $admin = $this->admin();
        $this->actingAs($admin)->put(route('admin.update-order-status', $order->order_id), ['status' => 'Confirmed'])->assertSessionHas('success');
        $this->actingAs($admin)->get(route('admin.order-details', $order->order_id))->assertSee('Mark Balance as Paid');
        $this->actingAs($admin)->post(route('admin.mark-balance-paid', $order->order_id))->assertSessionHas('success');
        $order = DB::table('orders')->first();
        $this->assertSame('Paid', $order->payment_status);
        $this->assertNotNull($order->balance_paid_at);
    }

    public function test_cancelled_advance_payment_does_not_place_the_order(): void
    {
        $cakeId = $this->product('Customized Cake', 0, 0);
        $this->fakeSafepay('track_cancel');
        $session = $this->verifiedPhoneSession() + [
            'cart' => ["{$cakeId}:cake-zz" => 1],
            'cake_designs' => ['cake-zz' => ['summary' => 'Round cake', 'price' => 3000]],
        ];

        $this->withSession($session)->post(route('checkout.place'), $this->checkout())->assertSessionHasErrors('payment_method');
        $this->withSession($session)->post(route('checkout.place'), $this->checkout(['payment_method' => 'Safepay']))->assertRedirect();
        $this->get(route('safepay.cancel'))->assertRedirect(route('checkout'));

        $order = DB::table('orders')->first();
        $this->assertSame('Cancelled', $order->status);
        $this->assertSame('Failed', $order->payment_status);
        $this->assertNull($order->advance_paid_at);
    }

    public function test_normal_orders_do_not_need_an_advance(): void
    {
        $productId = $this->product('Plain Cake', 10, 1200);
        $this->fakeSafepay('track_full');

        $this->withSession(['cart' => [$productId => 1]] + $this->verifiedPhoneSession())
            ->post(route('checkout.place'), $this->checkout())->assertRedirect(route('order-confirmation'));
        $this->assertNull(DB::table('orders')->value('advance_amount'));

        $this->withSession(['cart' => [$productId => 1]] + $this->verifiedPhoneSession())
            ->post(route('checkout.place'), $this->checkout(['payment_method' => 'Safepay']))->assertRedirect();
        Http::assertSent(fn ($request) => str_contains($request->url(), '/order/payments/v3/') && $request['amount'] === 120000);

        $this->webhook(['type' => 'payment.succeeded', 'data' => ['tracker' => ['token' => 'track_full'], 'amount' => 120000]])->assertOk();
        $this->assertSame('Paid', DB::table('orders')->where('safepay_tracker', 'track_full')->value('payment_status'));
    }

    public function test_quoted_custom_cake_request_is_ordered_only_after_online_advance(): void
    {
        $customRequest = $this->cakeRequest();
        $this->fakeSafepay('track_quote');

        $this->get(route('custom-cake.track', $customRequest->token))->assertOk()
            ->assertSee('Rs. 1,500.00')->assertSee('Rs. 3,500.00')->assertSee('Advance (Safepay)')
            ->assertDontSee('verify the phone number', false);

        // The customer pays straight from the request page; no SMS code is needed.
        $this->post(route('custom-cake.pay-advance', $customRequest->token))->assertRedirect();
        Http::assertSent(fn ($request) => str_contains($request->url(), '/order/payments/v3/') && $request['amount'] === 150000
            && $request['metadata'] === ['order_id' => 'CAKE-REQUEST-' . $customRequest->request_id]);
        $this->assertSame('track_quote', $customRequest->fresh()->safepay_tracker);
        $this->assertDatabaseCount('orders', 0);

        $this->webhook(['type' => 'payment.succeeded', 'data' => ['tracker' => ['token' => 'track_quote'], 'amount' => 999]])->assertStatus(422);
        $this->assertDatabaseCount('orders', 0);

        $this->webhook(['type' => 'payment.succeeded', 'data' => ['tracker' => ['token' => 'track_quote'], 'amount' => 150000]])->assertOk();
        $this->webhook(['type' => 'payment.succeeded', 'data' => ['tracker' => ['token' => 'track_quote'], 'amount' => 150000]])->assertOk();

        $this->assertDatabaseCount('orders', 1);
        $order = DB::table('orders')->first();
        $this->assertSame('Confirmed', $order->status);
        $this->assertSame('Advance Paid', $order->payment_status);
        $this->assertEquals(1500, $order->advance_amount);
        $this->assertEquals(3500, $order->balance_amount);
        $this->assertSame($order->order_id, $customRequest->fresh()->order_id);

        $this->get(route('safepay.complete', ['tracker' => 'track_quote']))->assertRedirect(route('custom-cake.track', $customRequest->token));
        $this->get(route('custom-cake.track', $customRequest->token))->assertSee('Advance paid')->assertSee('Rs. 3,500.00');
    }

    public function test_sending_a_price_emails_the_customer_the_advance_and_payment_link(): void
    {
        config([
            'services.brevo.api_key' => 'test-key',
            'services.brevo.sender_email' => 'shop@craveable.test',
        ]);
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'x'], 201)]);

        $customRequest = $this->cakeRequest(['email' => 'cake@example.com', 'status' => 'New', 'final_price' => null]);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.custom-cake-requests.quote', $customRequest->request_id), ['final_price' => 5000])
            ->assertSessionHas('success', 'Price saved and sent to the customer by email.');

        Http::assertSent(fn ($request) => str_contains($request->url(), 'api.brevo.com/v3/smtp/email')
            && $request['to'][0]['email'] === 'cake@example.com'
            && str_contains($request['subject'], 'price is ready')
            && str_contains($request['htmlContent'], 'Rs. 5,000.00')
            && str_contains($request['htmlContent'], 'Rs. 1,500.00')
            && str_contains($request['htmlContent'], 'Rs. 3,500.00')
            && str_contains($request['htmlContent'], route('custom-cake.track', $customRequest->token)));

        $this->assertSame('Awaiting Customer', $customRequest->fresh()->status);

        // Without an email address the admin is told the customer was not notified.
        $other = CustomCakeRequest::create([
            'token' => (string) Str::uuid(), 'customer_name' => 'No Email', 'phone' => '03001112222',
            'delivery_address' => 'Street', 'flavour' => 'Vanilla', 'size' => '1 LB', 'design_description' => 'Plain', 'status' => 'New',
        ]);
        $this->actingAs($admin)->post(route('admin.custom-cake-requests.quote', $other->request_id), ['final_price' => 2000])
            ->assertSessionHas('error');
        $this->assertSame('Awaiting Customer', $other->fresh()->status);
    }

    public function test_paid_advance_is_confirmed_when_the_customer_returns_without_a_webhook(): void
    {
        $customRequest = $this->cakeRequest();
        Http::fake([
            '*/order/payments/v3/' => Http::response(['data' => ['tracker' => ['token' => 'track_back']]]),
            '*/client/passport/v1/token' => Http::response(['data' => 'auth-token']),
            '*/reporter/api/v1/payments/track_back' => Http::sequence()
                ->push(['data' => ['tracker' => ['state' => 'TRACKER_STARTED']]])
                ->push(['data' => ['tracker' => ['state' => 'TRACKER_ENDED']]]),
        ]);

        $this->post(route('custom-cake.pay-advance', $customRequest->token))->assertRedirect();

        // Not paid yet: the page still asks for the advance.
        $this->get(route('custom-cake.track', $customRequest->token))->assertSee('Advance (Safepay)');
        $this->assertDatabaseCount('orders', 0);

        // Safepay now reports the payment as finished: returning confirms the order.
        $this->get(route('safepay.complete', ['tracker' => 'track_back']))
            ->assertRedirect(route('custom-cake.track', $customRequest->token))
            ->assertSessionHas('success');

        $order = DB::table('orders')->first();
        $this->assertSame('Confirmed', $order->status);
        $this->assertSame('Advance Paid', $order->payment_status);
        $this->assertEquals(1500, $order->advance_amount);
        $this->assertSame('Confirmed', $customRequest->fresh()->status);

        $this->get(route('custom-cake.track', $customRequest->token))->assertSee('Your customized cake order is confirmed')
            ->assertDontSee('Advance (Safepay)');
    }

    public function test_safepay_order_is_marked_paid_when_the_customer_returns_without_a_webhook(): void
    {
        $productId = $this->product('Plain Cake', 10, 1200);
        Http::fake([
            '*/order/payments/v3/' => Http::response(['data' => ['tracker' => ['token' => 'track_plain']]]),
            '*/client/passport/v1/token' => Http::response(['data' => 'auth-token']),
            '*/reporter/api/v1/payments/track_plain' => Http::response(['data' => ['tracker' => ['state' => 'TRACKER_ENDED']]]),
        ]);

        $this->withSession(['cart' => [$productId => 1]] + $this->verifiedPhoneSession())
            ->post(route('checkout.place'), $this->checkout(['payment_method' => 'Safepay']))->assertRedirect();

        $this->get(route('safepay.complete', ['tracker' => 'track_plain']))->assertRedirect();
        $this->assertSame('Paid', DB::table('orders')->value('payment_status'));
    }

    public function test_payment_state_is_read_from_either_safepay_response_layout(): void
    {
        $this->assertSame('TRACKER_ENDED', \App\Services\SafepayService::trackerState(['data' => ['tracker' => ['state' => 'TRACKER_ENDED']]]));
        $this->assertSame('TRACKER_ENDED', \App\Services\SafepayService::trackerState(['data' => ['state' => 'TRACKER_ENDED']]));
        $this->assertNull(\App\Services\SafepayService::trackerState(['data' => null]));

        Http::fake(['*/order/payments/v3/track_x' => Http::response(['data' => ['state' => 'TRACKER_ENDED']])]);
        $this->assertTrue(app(\App\Services\SafepayService::class)->verifyPayment('track_x'));
    }

    public function test_admin_sees_why_an_offline_confirmation_was_refused(): void
    {
        $customRequest = $this->cakeRequest(['final_price' => 5999.86]);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.custom-cake-requests.show', $customRequest->request_id))
            ->assertSee('value="1799.96"', false);

        $this->actingAs($admin)->from(route('admin.custom-cake-requests.show', $customRequest->request_id))
            ->followingRedirects()
            ->post(route('admin.custom-cake-requests.confirm', $customRequest->request_id), [
                'final_price' => 5999.86, 'advance_amount' => 1799, 'advance_received' => '1',
            ])
            ->assertSee('The advance must be at least 30% of the final price (Rs. 1,799.96).', false);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_admin_offline_confirmation_needs_at_least_thirty_percent(): void
    {
        $customRequest = $this->cakeRequest();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.custom-cake-requests.confirm', $customRequest->request_id), [
            'final_price' => 5000, 'advance_amount' => 1499, 'advance_received' => '1',
        ])->assertSessionHasErrors('advance_amount');

        $this->actingAs($admin)->post(route('admin.custom-cake-requests.confirm', $customRequest->request_id), [
            'final_price' => 5000, 'advance_amount' => 1500, 'advance_received' => '1',
        ])->assertRedirect();

        $order = DB::table('orders')->first();
        $this->assertEquals(1500, $order->advance_amount);
        $this->assertNotNull($order->advance_paid_at);
    }

    // ---------- 3. Product validation ----------

    public function test_new_product_needs_positive_whole_stock_and_valid_price(): void
    {
        $admin = $this->admin();
        $categoryId = DB::table('categories')->insertGetId(['category_name' => 'Cakes'], 'category_id');
        $form = ['name' => 'Test', 'category_id' => $categoryId, 'price' => 500, 'stock' => 5, 'availability_status' => 'available'];

        foreach ([0, -1, '1.5', 'abc', '1e2', '+3', ''] as $stock) {
            $this->actingAs($admin)->post(route('admin.store-product'), ['stock' => $stock] + $form)->assertSessionHasErrors('stock');
        }
        foreach ([0, -5, 'abc', '1e3', '12.345', '-0.5'] as $price) {
            $this->actingAs($admin)->post(route('admin.store-product'), ['price' => $price] + $form)->assertSessionHasErrors('price');
        }
        $this->actingAs($admin)->postJson(route('admin.store-product'), ['stock' => -3] + $form)->assertStatus(422)->assertJsonValidationErrors('stock');
        $this->assertDatabaseCount('products', 0);

        $this->actingAs($admin)->post(route('admin.store-product'), $form)->assertRedirect(route('admin.products'));
        $this->assertDatabaseHas('products', ['name' => 'Test', 'stock' => 5]);

        $this->actingAs($admin)->get(route('admin.add-product'))->assertOk()->assertSee('data-number="stock"', false);
    }

    public function test_existing_product_may_reach_zero_but_never_negative(): void
    {
        $admin = $this->admin();
        $productId = $this->product('Edit Me', 2, 300);
        $categoryId = DB::table('products')->where('product_id', $productId)->value('category_id');
        $form = ['name' => 'Edit Me', 'category_id' => $categoryId, 'price' => 300, 'availability_status' => 'available'];

        // Sold out after an order.
        $this->withSession(['cart' => [$productId => 2]] + $this->verifiedPhoneSession())
            ->post(route('checkout.place'), $this->checkout())->assertRedirect(route('order-confirmation'));
        $this->assertSame(0, (int) DB::table('products')->where('product_id', $productId)->value('stock'));

        $this->actingAs($admin)->put(route('admin.update-product', $productId), $form + ['stock' => 0])->assertSessionHasNoErrors();
        $this->actingAs($admin)->put(route('admin.update-product', $productId), $form + ['stock' => -1])->assertSessionHasErrors('stock');
        $this->actingAs($admin)->put(route('admin.update-product', $productId), ['stock' => 3, 'price' => 0] + $form)->assertSessionHasErrors('price');
        $this->assertSame(0, (int) DB::table('products')->where('product_id', $productId)->value('stock'));
    }

    // ---------- 4. Phone verification ----------

    public function test_registration_needs_a_valid_unused_pakistani_mobile_number(): void
    {
        $data = ['name' => 'Ali', 'email' => 'ali@example.com', 'password' => 'password123', 'password_confirmation' => 'password123'];

        foreach (['', '12345', '0412345678', '+44 7700 900123', '0300123456'] as $phone) {
            $this->post(route('register.store'), $data + ['phone' => $phone])->assertSessionHasErrors('phone');
        }

        $this->customer(true, '+923001234567', 'owner@example.com');
        $this->post(route('register.store'), $data + ['phone' => '0300-1234567'])->assertSessionHasErrors('phone');

        $this->post(route('register.store'), $data + ['phone' => '0092 321 7654321'])->assertSessionHasNoErrors();
        $user = User::where('email', 'ali@example.com')->first();
        $this->assertSame('+923217654321', $user->phone);
        $this->assertNull($user->phone_verified_at);
    }

    public function test_unverified_customer_must_verify_before_using_account_or_ordering(): void
    {
        $user = $this->customer(false);
        $productId = $this->product();

        $this->actingAs($user)->get(route('my-account'))->assertRedirect(route('phone.verify.notice'));
        $this->actingAs($user)->get(route('my-orders'))->assertRedirect(route('phone.verify.notice'));
        $this->actingAs($user)->withSession(['cart' => [$productId => 1]])->get(route('checkout'))->assertRedirect(route('phone.verify.notice'));
        $this->actingAs($user)->withSession(['cart' => [$productId => 1]])->post(route('checkout.place'), $this->checkout())->assertRedirect(route('phone.verify.notice'));
        $this->actingAs($user)->getJson(route('my-account'))->assertForbidden();
        $this->assertDatabaseCount('orders', 0);

        $this->actingAs($user)->get(route('phone.verify.notice'))->assertOk()->assertSee('03001234567', false)->assertSee('Send Code');
    }

    public function test_otp_is_hashed_single_use_and_verifies_the_account(): void
    {
        $user = $this->customer(false);

        $this->actingAs($user)->post(route('phone.verify.send'))->assertSessionHas('success');
        $this->assertCount(1, $this->sms);
        $this->assertSame('+923001234567', $this->sms[0]['to']);
        $code = $this->lastCode();

        $otp = DB::table('phone_otps')->first();
        $this->assertNotSame($code, $otp->code_hash);
        $this->assertTrue(Hash::check($code, $otp->code_hash));

        $wrong = $code === '000000' ? '111111' : '000000';
        $this->actingAs($user)->post(route('phone.verify.confirm'), ['code' => $wrong])->assertSessionHasErrors(['code' => 'Incorrect code. You have 4 tries left.']);

        $this->actingAs($user)->post(route('phone.verify.confirm'), ['code' => $code])->assertRedirect(route('my-account'));
        $this->assertNotNull($user->fresh()->phone_verified_at);

        // The same code cannot be used again.
        $user->forceFill(['phone_verified_at' => null])->save();
        $this->actingAs($user->fresh())->post(route('phone.verify.confirm'), ['code' => $code])->assertSessionHasErrors('code');

        $this->actingAs($user->fresh())->get(route('phone.verify.notice'))->assertOk();
    }

    public function test_expired_codes_attempt_limit_resend_cooldown_and_old_codes(): void
    {
        $user = $this->customer(false);

        $this->actingAs($user)->post(route('phone.verify.send'));
        $first = $this->lastCode();

        // Resend is blocked during the cooldown.
        $this->actingAs($user)->post(route('phone.verify.send'))->assertSessionHas('error');
        $this->assertCount(1, $this->sms);

        // Expired after 5 minutes.
        $this->travel(6)->minutes();
        $this->actingAs($user)->post(route('phone.verify.confirm'), ['code' => $first])->assertSessionHasErrors(['code' => 'This code has expired. Please request a new code.']);

        // A new code replaces the old one.
        $this->actingAs($user)->post(route('phone.verify.send'))->assertSessionHas('success');
        $second = $this->lastCode();
        $this->travel(2)->minutes();
        $this->actingAs($user)->post(route('phone.verify.send'));
        $third = $this->lastCode();
        if ($second !== $third) {
            $this->actingAs($user)->post(route('phone.verify.confirm'), ['code' => $second])->assertSessionHasErrors('code');
        }
        $this->assertSame(1, DB::table('phone_otps')->whereNull('consumed_at')->count());

        // Five wrong tries lock the code, even if the right one comes next.
        $wrong = $third === '000000' ? '111111' : '000000';
        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)->post(route('phone.verify.confirm'), ['code' => $wrong]);
        }
        $this->actingAs($user)->post(route('phone.verify.confirm'), ['code' => $third])->assertSessionHasErrors('code');
        $this->assertNull($user->fresh()->phone_verified_at);
    }

    public function test_sms_failure_and_numbers_verified_on_another_account(): void
    {
        $this->customer(true, '+923009999999', 'first@example.com');
        $user = $this->customer(false, '+923009999999', 'second@example.com');

        $this->actingAs($user)->post(route('phone.verify.send'))->assertSessionHasErrors('phone');
        $this->assertCount(0, $this->sms);

        $this->smsWorks = false;
        $this->actingAs($user)->post(route('phone.verify.send'), ['phone' => '03001112222'])->assertSessionHas('error', 'We could not send the SMS right now. Please check the number and try again in a moment.');
        $this->assertDatabaseCount('phone_otps', 0);

        // A visitor whose SMS failed is not shown a code box for a code that never went out.
        $this->post(route('phone.visitor.send'), ['phone' => '03004445555'])->assertSessionHas('error')->assertSessionMissing('visitor_phone_pending');
    }

    public function test_changing_phone_number_needs_new_verification(): void
    {
        $user = $this->customer(true);

        $this->actingAs($user)->put(route('my-account.update'), ['name' => 'Sara', 'phone' => '0333 5556666'])->assertRedirect(route('phone.verify.notice'));
        $user->refresh();
        $this->assertSame('+923001234567', $user->phone);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertSame('+923335556666', $user->pending_phone);

        $this->actingAs($user)->get(route('my-account'))->assertOk()->assertSee('Verified')->assertSee('waiting for verification');

        $this->actingAs($user)->post(route('phone.verify.send'))->assertSessionHas('success');
        $this->assertSame('+923335556666', end($this->sms)['to']);
        $this->actingAs($user)->post(route('phone.verify.confirm'), ['code' => $this->lastCode()]);

        $user->refresh();
        $this->assertSame('+923335556666', $user->phone);
        $this->assertNull($user->pending_phone);
        $this->assertNotNull($user->phone_verified_at);
    }

    public function test_guest_checkout_needs_an_sms_verified_number(): void
    {
        $productId = $this->product();

        $this->withSession(['cart' => [$productId => 1]])->post(route('checkout.place'), $this->checkout())->assertSessionHasErrors('phone');
        $this->assertDatabaseCount('orders', 0);
        $this->withSession(['cart' => [$productId => 1]])->get(route('checkout'))->assertOk()->assertSee('Verify Your Mobile Number');

        $this->from(route('checkout'))->post(route('phone.visitor.send'), ['phone' => '0300 1234567'])->assertSessionHas('success');
        $this->from(route('checkout'))->post(route('phone.visitor.verify'), ['phone' => '+923001234567', 'code' => $this->lastCode()])->assertSessionHas('success');

        // A different number than the verified one is still refused.
        $this->post(route('checkout.place'), $this->checkout(['phone' => '03019998888']))->assertSessionHasErrors('phone');

        $this->post(route('checkout.place'), $this->checkout(['phone' => '0300-1234567']))->assertRedirect(route('order-confirmation'));
        $this->assertSame('+923001234567', DB::table('orders')->value('phone'));
    }

    public function test_signed_in_customer_always_orders_with_their_verified_number(): void
    {
        $user = $this->customer(true);
        $productId = $this->product();

        $this->actingAs($user)->withSession(['cart' => [$productId => 1]])->get(route('checkout'))->assertOk()
            ->assertDontSee('Verify Your Mobile Number')->assertSee('03001234567', false);
        $this->actingAs($user)->withSession(['cart' => [$productId => 1]])
            ->post(route('checkout.place'), $this->checkout(['phone' => '03019998888']))
            ->assertRedirect(route('order-confirmation'));

        $this->assertSame('+923001234567', DB::table('orders')->value('phone'));
    }

    public function test_log_sms_driver_is_refused_in_production(): void
    {
        config(['services.sms.driver' => 'log']);
        $sms = new SmsService();

        $this->assertTrue($sms->isConfigured());
        $this->app['env'] = 'production';
        $this->assertFalse($sms->isConfigured());
        $this->assertFalse($sms->send('+923001234567', 'test'));
    }

    public function test_with_phone_verification_off_nobody_is_asked_for_a_code(): void
    {
        config(['services.sms.phone_verification' => false]);
        $productId = $this->product();

        // Guest orders with a correctly formatted number, no SMS code.
        $this->withSession(['cart' => [$productId => 1]])->get(route('checkout'))->assertOk()->assertDontSee('Verify Your Mobile Number');
        $this->withSession(['cart' => [$productId => 1]])->post(route('checkout.place'), $this->checkout(['phone' => '0300-7778888']))
            ->assertRedirect(route('order-confirmation'));
        $this->assertSame('+923007778888', DB::table('orders')->value('phone'));
        $this->withSession(['cart' => [$productId => 1]])->post(route('checkout.place'), $this->checkout(['phone' => '12345']))->assertSessionHasErrors('phone');

        // A customer whose number was never verified can still use the account and order.
        $user = $this->customer(false);
        $this->actingAs($user)->get(route('my-account'))->assertOk()->assertDontSee('Unverified');
        $this->actingAs($user)->get(route('phone.verify.notice'))->assertRedirect(route('my-account'));
        $this->actingAs($user)->withSession(['cart' => [$productId => 1]])->post(route('checkout.place'), $this->checkout())
            ->assertRedirect(route('order-confirmation'));

        // Changing the number saves it straight away.
        $this->actingAs($user)->put(route('my-account.update'), ['name' => 'Sara', 'phone' => '0333 1112222'])->assertRedirect(route('my-account'));
        $this->assertSame('+923331112222', $user->fresh()->phone);
        $this->assertCount(0, $this->sms);
    }

    public function test_phone_numbers_are_normalized(): void
    {
        foreach (['03001234567', '0300 1234567', '0300-1234567', '+923001234567', '+92 300 1234567', '923001234567', '00923001234567'] as $phone) {
            $this->assertSame('+923001234567', PhoneVerificationService::normalize($phone), $phone);
        }
        foreach (['0300123456', '04235761234', '+9230012345678', 'abc', ''] as $phone) {
            $this->assertNull(PhoneVerificationService::normalize($phone), $phone);
        }
    }
}
