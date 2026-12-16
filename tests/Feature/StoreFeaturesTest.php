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
        $this->get(route('cake-designer.create'))->assertOk()->assertSee('Live Cake Designer');

        // 400 heart + 3200 2lb + 1500 tiers + 300 red velvet + 150 + 500 toppings
        $this->post(route('cake-designer.store'), $this->design(['price' => 1]))->assertRedirect(route('cart'));
        $key = array_key_first(session('cart'));
        $this->assertStringStartsWith($cakeId . ':cake-', $key);
        $this->assertSame(6050, session('cake_designs.' . explode(':', $key)[1])['price']);

        $this->get(route('cart'))->assertSee('Heart · 2 LB · 2 Tiers');
        $this->post(route('checkout.place'), $this->checkoutData())->assertRedirect(route('order-confirmation'));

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

    // ---------- Order tracking & WhatsApp ----------

    public function test_status_history_is_recorded_and_whatsapp_sent_only_when_opted_in_and_configured(): void
    {
        config(['services.whatsapp.token' => 'test-token', 'services.whatsapp.phone_number_id' => '12345']);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'x']]])]);

        $productId = $this->product();
        $this->withSession(['cart' => [$productId => 1]])
            ->post(route('checkout.place'), $this->checkoutData(['whatsapp_opt_in' => '1']));
        $orderId = DB::table('orders')->max('order_id');

        $this->actingAs($this->user('admin'))
            ->put(route('admin.update-order-status', $orderId), ['status' => 'Out for Delivery'])
            ->assertRedirect(route('admin.orders'));

        $this->assertSame(['Pending', 'Out for Delivery'], DB::table('order_status_updates')->where('order_id', $orderId)->orderBy('update_id')->pluck('status')->all());
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request['to'] === '923001234567' && $request['type'] === 'template');

        $this->get(route('admin.order-details', $orderId))->assertOk()->assertSee('Out for Delivery');
    }

    public function test_whatsapp_is_not_sent_without_opt_in(): void
    {
        config(['services.whatsapp.token' => 'test-token', 'services.whatsapp.phone_number_id' => '12345']);
        Http::fake();
        $productId = $this->product();

        $this->withSession(['cart' => [$productId => 1]])->post(route('checkout.place'), $this->checkoutData());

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
