<?php

namespace Tests\Feature;

use App\Models\DietaryTag;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreFeaturesTest extends TestCase
{
    private function product(string $name = 'Feature Product', array $extra = []): int
    {
        $categoryId = DB::table('categories')->where('category_name', 'Feature Test')->value('category_id')
            ?? DB::table('categories')->insertGetId(['category_name' => 'Feature Test']);

        return DB::table('products')->insertGetId($extra + [
            'category_id' => $categoryId,
            'name' => $name,
            'price' => 100,
            'stock' => 10,
            'availability_status' => 'available',
        ]);
    }

    private function user(string $role = 'customer'): User
    {
        return User::create([
            'name' => 'Test ' . $role,
            'email' => Str::random(8) . '@example.com',
            'password' => 'password123',
            'role' => $role,
        ]);
    }

    private function deliveredOrder(User $user, int $productId): int
    {
        $orderId = DB::table('orders')->insertGetId([
            'user_id' => $user->user_id,
            'customer_name' => $user->name,
            'phone' => '03001234567',
            'address' => 'Test address',
            'total' => 100,
            'status' => 'Delivered',
        ], 'order_id');
        DB::table('order_details')->insert([
            'order_id' => $orderId, 'product_id' => $productId, 'quantity' => 1, 'unit_price' => 100, 'subtotal' => 100,
        ]);

        return $orderId;
    }

    private function checkoutData(array $extra = []): array
    {
        return $extra + [
            'customer_name' => 'Test Buyer',
            'phone' => '0300 1234567',
            'address' => 'Test address',
            'payment_method' => 'Cash on Delivery',
        ];
    }

    private function design(array $extra = []): array
    {
        return $extra + [
            'shape' => 'heart', 'size' => '2lb', 'tiers' => '2', 'sponge' => 'red-velvet',
            'frosting' => 'blush-pink', 'toppings' => ['sprinkles', 'macarons'], 'message' => 'Happy Birthday',
        ];
    }

    // ---------- Live Cake Designer ----------

    public function test_designed_cake_is_priced_on_server_and_ordered_without_using_stock(): void
    {
        $cakeId = $this->product('Customized Cake', ['stock' => 0]);
        $this->get(route('custom-cake.create'))->assertOk()->assertSee('LIVE PREVIEW')->assertSee('Send Customization Request');
        $this->get('/cake-designer')->assertRedirect('/customize-cake');

        // 400 heart + 3200 2lb + 1500 tiers + 300 red velvet + 150 + 500 toppings
        $this->post(route('cake-designer.store'), $this->design(['price' => 1]))->assertRedirect(route('cart'));
        $key = array_key_first(session('cart'));
        $this->assertStringStartsWith($cakeId . ':cake-', $key);
        $this->assertSame(6050, session('cake_designs.' . explode(':', $key)[1])['price']);

        $this->get(route('cart'))->assertSee('Heart · 2 LB · 2 Tiers');

        // A designed cake needs the 30% advance paid online, so Cash on Delivery is refused.
        $this->withSession($this->verifiedPhoneSession());
        $this->post(route('checkout.place'), $this->checkoutData())->assertSessionHasErrors('payment_method');
        $this->assertDatabaseCount('orders', 0);

        config(['services.safepay.secret_key' => 'test-secret', 'services.safepay.public_key' => 'test-public']);
        Http::fake([
            '*/order/payments/v3/' => Http::response(['data' => ['tracker' => ['token' => 'track_cake']]]),
            '*/client/passport/v1/token' => Http::response(['data' => 'auth-token']),
        ]);
        $this->post(route('checkout.place'), $this->checkoutData(['payment_method' => 'Safepay']))->assertRedirect();
        Http::assertSent(fn ($request) => str_contains($request->url(), '/order/payments/v3/') && $request['amount'] === 181500);

        $order = DB::table('orders')->first();
        $this->assertEquals(1815, $order->advance_amount);
        $this->assertEquals(4235, $order->balance_amount);
        $this->assertSame('Unpaid', $order->payment_status);
        $this->assertNull($order->advance_paid_at);

        $detail = DB::table('order_details')->where('product_id', $cakeId)->first();
        $this->assertEquals(6050, $detail->unit_price);
        $this->assertStringContainsString('Message: "Happy Birthday"', $detail->custom_details);
        $this->assertSame(0, (int) DB::table('products')->where('product_id', $cakeId)->value('stock'));
    }

    public function test_designer_rejects_unknown_options(): void
    {
        $this->product('Customized Cake');
        $this->post(route('cake-designer.store'), $this->design(['shape' => 'star', 'toppings' => ['diamonds']]))
            ->assertSessionHasErrors(['shape', 'toppings.0']);
    }

    public function test_combined_page_choices_are_saved_with_a_custom_request(): void
    {
        $contact = ['customer_name' => 'Buyer', 'phone' => '03001234567', 'email' => 'buyer@example.com', 'delivery_address' => 'Street 1', 'advance_agreed' => '1'];

        $this->post(route('custom-cake.store'), $this->design() + ['advance_agreed' => '0'] + $contact + ['design_description' => 'Theme'])
            ->assertSessionHasErrors('advance_agreed');
        $this->assertSame(0, DB::table('custom_cake_requests')->count());

        // The description stays required even though the choices are added to it.
        $this->post(route('custom-cake.store'), $this->design() + $contact)->assertSessionHasErrors('design_description');

        $this->post(route('custom-cake.store'), $this->design(['sponge' => 'other']) + $contact + ['design_description' => 'Unicorn theme'])
            ->assertSessionHasNoErrors();

        $saved = DB::table('custom_cake_requests')->first();
        $this->assertSame('Other / Discuss with team', $saved->flavour);
        $this->assertSame('2 LB', $saved->size);
        $this->assertSame('Happy Birthday', $saved->cake_message);
        $this->assertStringContainsString('Shape: Heart', $saved->design_description);
        $this->assertStringContainsString('Unicorn theme', $saved->design_description);

        $this->post(route('cake-designer.store'), $this->design(['sponge' => 'other']))->assertSessionHasErrors('sponge');
    }

    // ---------- Order tracking & WhatsApp ----------

    public function test_custom_cake_whatsapp_messages_and_offers(): void
    {
        config(['services.whatsapp.api_key' => 'test-key', 'services.whatsapp.sender' => '923000000000',
            'services.whatsapp.update_template' => '7', 'services.whatsapp.offer_template' => '8']);
        \Illuminate\Support\Facades\Http::fake(['api.brevo.com/*' => \Illuminate\Support\Facades\Http::response(['messageId' => 'x'], 201)]);

        $data = ['customer_name' => 'Ali', 'phone' => '0300 1234567', 'email' => 'ali@example.com', 'delivery_address' => 'Street 1',
            'flavour' => 'Vanilla', 'size' => '2 LB', 'design_description' => 'Theme', 'advance_agreed' => '1',
            'whatsapp_opt_in' => '1', 'marketing_opt_in' => '1', 'birthday' => now('Asia/Karachi')->subYears(20)->toDateString()];
        $this->post(route('custom-cake.store'), $data)->assertSessionHasNoErrors();
        $id = DB::table('custom_cake_requests')->value('request_id');

        $admin = $this->user('admin');
        $this->actingAs($admin)->post(route('admin.custom-cake-requests.quote', $id), ['final_price' => 5000])->assertSessionHas('success');
        $this->actingAs($admin)->patch(route('admin.custom-cake-requests.status', $id), ['status' => 'Declined']);
        $this->actingAs($admin)->get(route('admin.custom-cake-requests.show', $id))->assertOk();
        $this->actingAs($admin)->get(route('admin.whatsapp-offers'))->assertOk()->assertSee('923001234567');
        $this->actingAs($admin)->post(route('admin.whatsapp-offers.send'), ['type' => 'offer', 'message' => 'Ten percent off'])->assertSessionHas('success');

        $greetings = new \App\Console\Commands\SendWhatsAppGreetings();
        $greetings->setLaravel($this->app);
        foreach ([1, 2] as $run) {
            $greetings->run(new \Symfony\Component\Console\Input\ArrayInput([]), new \Symfony\Component\Console\Output\NullOutput());
        }

        $messages = \Illuminate\Support\Facades\Http::recorded()->map(fn ($pair) => $pair[0]['params']['MESSAGE']);
        $this->assertCount(5, $messages); // received, price, rejected, offer, one birthday greeting
        $this->assertStringContainsString('Rs. 1,500', $messages[1]);
    }

    public function test_status_history_is_recorded_and_whatsapp_sent_only_when_opted_in_and_configured(): void
    {
        config(['services.whatsapp.api_key' => 'test-key', 'services.whatsapp.sender' => '923000000000', 'services.whatsapp.update_template' => '7']);
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'x'], 201)]);

        $productId = $this->product();
        $this->withSession(['cart' => [$productId => 1]] + $this->verifiedPhoneSession())
            ->post(route('checkout.place'), $this->checkoutData(['whatsapp_opt_in' => '1']));
        $orderId = DB::table('orders')->max('order_id');

        $this->actingAs($this->user('admin'))
            ->put(route('admin.update-order-status', $orderId), ['status' => 'Out for Delivery'])
            ->assertRedirect(route('admin.orders'));

        $this->assertSame(['Pending', 'Out for Delivery'], DB::table('order_status_updates')->where('order_id', $orderId)->orderBy('update_id')->pluck('status')->all());
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request['contactNumbers'] === ['923001234567'] && $request['templateId'] === 7);

        $this->get(route('admin.order-details', $orderId))->assertOk()->assertSee('Out for Delivery');
    }

    public function test_whatsapp_is_not_sent_without_opt_in(): void
    {
        config(['services.whatsapp.api_key' => 'test-key', 'services.whatsapp.sender' => '923000000000', 'services.whatsapp.update_template' => '7']);
        Http::fake();
        $productId = $this->product();

        $this->withSession(['cart' => [$productId => 1]] + $this->verifiedPhoneSession())->post(route('checkout.place'), $this->checkoutData());

        $this->assertDatabaseCount('orders', 1);
        Http::assertNothingSent();
    }

    public function test_customer_sees_tracking_timeline_with_times(): void
    {
        $user = $this->user();
        $orderId = $this->deliveredOrder($user, $this->product());
        DB::table('order_status_updates')->insert(['order_id' => $orderId, 'status' => 'Baking', 'created_at' => '2026-12-01 10:30:00']);

        $this->actingAs($user)->get(route('my-orders.details', $orderId))
            ->assertOk()->assertSee('Out for Delivery')->assertSee('01 Dec, 10:30 AM');
    }

    // ---------- Product reviews ----------

    public function test_only_customers_with_delivered_purchase_can_review_once(): void
    {
        Storage::fake('public');
        $productId = $this->product();
        $user = $this->user();
        $review = ['rating' => 5, 'review' => 'Absolutely delicious cake!'];

        $this->actingAs($user)->post(route('product-reviews.store', $productId), $review)->assertSessionHas('error');
        $this->assertSame(0, ProductReview::count());

        $this->deliveredOrder($user, $productId);
        $this->actingAs($user)->post(route('product-reviews.store', $productId), $review + [
            'photos' => [UploadedFile::fake()->createWithContent(
                'cake.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/B5sAAAAASUVORK5CYII=')
            )],
        ])->assertSessionHas('success');

        $saved = ProductReview::first();
        Storage::disk('public')->assertExists($saved->photos[0]);

        $this->actingAs($user)->post(route('product-reviews.store', $productId), $review)->assertSessionHas('error');
        $this->assertSame(1, ProductReview::count());

        $this->assertSame('pending', $saved->status);
        $this->get(route('product-details', $productId))->assertDontSee('Absolutely delicious cake!');

        $this->actingAs($this->user('admin'))->post(route('admin.reviews.approve', $saved->review_id))->assertSessionHas('success');

        $this->get(route('product-details', $productId))->assertSee('Absolutely delicious cake!')->assertSee('5.0');
    }

    public function test_review_photos_must_be_images(): void
    {
        Storage::fake('public');
        $productId = $this->product();
        $user = $this->user();
        $this->deliveredOrder($user, $productId);

        $this->actingAs($user)->post(route('product-reviews.store', $productId), [
            'rating' => 4, 'review' => 'Very tasty indeed!',
            'photos' => [UploadedFile::fake()->create('virus.php', 10, 'text/plain')],
        ])->assertSessionHasErrors('photos.0');
    }

    public function test_guest_cannot_post_review(): void
    {
        $this->post(route('product-reviews.store', $this->product()), ['rating' => 5, 'review' => 'Nice nice nice'])
            ->assertRedirect(route('login'));
    }

    // ---------- Pairs well with ----------

    public function test_party_add_ons_are_seeded_once_and_suggested_in_the_cart(): void
    {
        (new \Database\Seeders\PartyAddOnSeeder())->run();
        (new \Database\Seeders\PartyAddOnSeeder())->run();
        $this->assertSame(10, DB::table('products')->where('pairs_well', true)->count());

        $cake = $this->product('Plain Cake');
        $this->post(route('cart.add', $cake), ['quantity' => 1]);

        $this->get(route('cart'))->assertOk()->assertSee('Party Add-ons')
            ->assertSee('Birthday Candles')->assertSee('Cake Knife')
            ->assertSee('photo-1711995559220-1fafa7aa31d5', false);
    }

    public function test_cart_suggests_pairs_well_products_and_they_can_be_added(): void
    {
        $cartProduct = $this->product('Cart Cake');
        $candle = $this->product('Birthday Candle', ['pairs_well' => true]);
        $this->product('Hidden Card', ['pairs_well' => true, 'stock' => 0]);

        $this->withSession(['cart' => [$cartProduct => 1]])->get(route('cart'))
            ->assertSee('Pairs Well With')->assertSee('Birthday Candle')->assertDontSee('Hidden Card');

        $this->post(route('cart.add', $candle), ['quantity' => 1])->assertRedirect(route('cart'));
        $this->assertSame(1, session('cart')[$candle]);
    }

    // ---------- Dietary tags ----------

    public function test_admin_manages_dietary_tags_and_shop_shows_them(): void
    {
        $admin = $this->user('admin');
        $productId = $this->product('Eggless Brownie');

        $this->actingAs($admin)->post(route('admin.dietary-tags.store'), ['tag_name' => 'Gluten Free'])
            ->assertRedirect(route('admin.dietary-tags.index'));
        $this->actingAs($admin)->get(route('admin.dietary-tags.index'))->assertOk()->assertSee('Gluten Free');
        $this->actingAs($admin)->get(route('admin.add-product'))->assertOk()->assertSee('Verified Dietary Tags');
        $this->actingAs($admin)->get(route('admin.edit-product', $productId))->assertOk()->assertSee('Pairs Well With');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Out for Delivery');
        $tagIds = DietaryTag::whereIn('tag_name', ['Eggless', 'Gluten Free'])->pluck('tag_id')->all();

        $this->actingAs($admin)->put(route('admin.update-product', $productId), [
            'name' => 'Eggless Brownie', 'category_id' => DB::table('products')->where('product_id', $productId)->value('category_id'),
            'price' => 100, 'stock' => 10, 'availability_status' => 'available',
            'dietary_tags' => $tagIds, 'allergen_info' => 'Contains milk and wheat.',
        ])->assertRedirect(route('admin.products'));

        $this->assertEqualsCanonicalizing(['Eggless', 'Gluten Free'], Product::find($productId)->dietaryTags->pluck('tag_name')->all());
        $this->get(route('shop'))->assertSee('data-dietary="eggless gluten-free"', false);
        $this->get(route('product-details', $productId))->assertSee('Contains milk and wheat.')->assertSee('cross contact');
    }

    public function test_products_are_not_tagged_automatically_and_customers_cannot_manage_tags(): void
    {
        $this->assertSame(0, DB::table('dietary_tag_product')->count());

        $this->actingAs($this->user())->post(route('admin.dietary-tags.store'), ['tag_name' => 'Vegan'])
            ->assertRedirect();
        $this->assertFalse(DietaryTag::where('tag_name', 'Vegan')->exists());
    }
}
