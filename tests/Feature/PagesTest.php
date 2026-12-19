<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PagesTest extends TestCase
{
    public function test_public_storefront_pages_are_accessible(): void
    {
        $publicRoutes = [
            '/',
            '/about',
            '/shop',
            '/customize-cake',
            '/product-details',
            '/cart',
            '/login',
            '/register',
            '/contact',
            '/order-confirmation',
            '/admin/login',
        ];

        foreach ($publicRoutes as $uri) {
            $this->get($uri)->assertOk();
        }

        $this->get('/checkout')->assertRedirect('/shop');
    }

    public function test_customers_can_submit_a_review_that_appears_on_homepage(): void
    {
        $this->post(route('reviews.store'), [
            'customer_name' => 'Ayesha Khan',
            'rating' => 5,
            'review' => 'The cake was fresh and beautifully made.',
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('customer_reviews', [
            'customer_name' => 'Ayesha Khan',
            'rating' => 5,
            'review' => 'The cake was fresh and beautifully made.',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Ayesha Khan')
            ->assertSee('The cake was fresh and beautifully made.');
    }

    public function test_homepage_does_not_feature_ice_cream_products(): void
    {
        $categoryId = DB::table('categories')->insertGetId(['category_name' => 'Ice Cream']);
        DB::table('products')->insert([
            'category_id' => $categoryId,
            'name' => 'Chocolate Ice Cream',
            'price' => 200,
            'stock' => 10,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Chocolate Ice Cream')
            ->assertDontSee('Ice Cream');

        $this->assertDatabaseHas('categories', ['category_id' => $categoryId, 'category_name' => 'Ice Cream']);
        $this->assertDatabaseHas('products', ['name' => 'Chocolate Ice Cream']);
    }

    public function test_storefront_hides_ice_cream_category_and_products_without_deleting_them(): void
    {
        $categoryId = DB::table('categories')->insertGetId(['category_name' => 'Ice Cream']);
        $productId = DB::table('products')->insertGetId([
            'category_id' => $categoryId,
            'name' => 'Chocolate Ice Cream',
            'price' => 200,
            'stock' => 10,
        ]);

        $this->get(route('shop'))
            ->assertOk()
            ->assertDontSee('Ice Cream')
            ->assertDontSee('Chocolate Ice Cream');

        $this->get(route('product-details', $productId))->assertNotFound();
        $this->post(route('cart.add', $productId))->assertNotFound();
        $this->assertDatabaseHas('products', ['product_id' => $productId, 'name' => 'Chocolate Ice Cream']);
        $this->assertDatabaseHas('categories', ['category_id' => $categoryId, 'category_name' => 'Ice Cream']);
    }

    public function test_protected_customer_pages_require_customer_authentication(): void
    {
        $this->get('/my-account')->assertRedirect('/login');
        $this->get('/my-orders')->assertRedirect('/login');
    }

    public function test_protected_admin_pages_require_admin_authentication(): void
    {
        $adminRoutes = [
            '/admin/dashboard',
            '/admin/products',
            '/admin/add-product',
            '/admin/edit-product',
            '/admin/orders',
            '/admin/customers',
            '/admin/custom-cake-requests',
        ];

        foreach ($adminRoutes as $uri) {
            $this->get($uri)->assertRedirect('/admin/login');
        }

    }

    public function test_authenticated_customer_can_access_customer_dashboard(): void
    {
        $customer = User::create([
            'name' => 'Sara Test',
            'email' => 'sara@example.com',
            'phone' => '+92 300 1111111',
            'password' => Hash::make('secret123'),
            'role' => 'customer',
        ]);

        $this->actingAs($customer)
            ->get('/my-account')
            ->assertOk()
            ->assertSee('Sara Test');

        $this->actingAs($customer)
            ->get('/my-orders')
            ->assertOk();
    }

    public function test_my_orders_displays_quantity_from_canonical_order_details(): void
    {
        $customer = User::create([
            'name' => 'Order Count Test',
            'email' => 'order-count@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'customer',
        ]);
        $categoryId = DB::table('categories')->insertGetId(['category_name' => 'Order Count Test']);
        $productId = DB::table('products')->insertGetId([
            'category_id' => $categoryId,
            'name' => 'Order Count Cake',
            'price' => 750,
            'stock' => 10,
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'user_id' => $customer->user_id,
            'customer_name' => $customer->name,
            'phone' => '03001234567',
            'address' => 'Test address',
            'total' => 1500,
        ]);
        DB::table('order_details')->insert([
            'order_id' => $orderId,
            'product_id' => $productId,
            'quantity' => 2,
            'unit_price' => 750,
            'subtotal' => 1500,
        ]);

        $this->actingAs($customer)
            ->get('/my-orders')
            ->assertOk()
            ->assertSee('item(s)');
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $owner = User::create([
            'name' => 'Order Owner',
            'email' => 'order-owner@example.test',
            'password' => Hash::make('secret123'),
            'role' => 'customer',
        ]);
        $otherCustomer = User::create([
            'name' => 'Other Customer',
            'email' => 'other-customer@example.test',
            'password' => Hash::make('secret123'),
            'role' => 'customer',
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'user_id' => $otherCustomer->user_id,
            'customer_name' => $otherCustomer->name,
            'phone' => '03001234567',
            'address' => 'Private address',
            'total' => 100,
        ]);

        $this->actingAs($owner)->get(route('my-orders.details', $orderId))->assertNotFound();
    }

    public function test_admin_login_invalid_credentials_notice_is_rendered_once(): void
    {
        $this->from('/admin/login')->post('/admin/login', [
            'email' => 'wrong@example.com',
            'password' => 'wrong-password',
        ])->assertRedirect('/admin/login');

        $response = $this->get('/admin/login')->assertOk();
        $this->assertSame(1, substr_count($response->getContent(), 'Invalid admin email or password.'));
    }

    public function test_authenticated_admin_can_access_admin_dashboard(): void
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Admin Test');

        $this->actingAs($admin)
            ->get('/admin/products')
            ->assertOk();
    }

    public function test_cart_quantity_change_auto_saves_and_recalculates_totals(): void
    {
        $categoryId = DB::table('categories')->insertGetId([
            'category_name' => 'Cart Test '.Str::uuid(),
        ]);
        $productId = DB::table('products')->insertGetId([
            'category_id' => $categoryId,
            'name' => 'Cart Test Brownie',
            'price' => 500,
            'stock' => 10,
        ]);

        $this->withSession(['cart' => [$productId => 1]])
            ->putJson(route('cart.update', $productId), ['quantity' => 3])
            ->assertOk()
            ->assertJson([
                'quantity' => 3,
                'subtotal' => 1500,
                'total' => 1500,
                'cart_count' => 3,
            ]);

        $this->assertSame(3, session('cart')[$productId]);
    }

    public function test_checkout_quantity_is_saved_and_confirmation_shows_order_items(): void
    {
        $categoryId = DB::table('categories')->where('category_name', 'Cakes')->value('category_id');
        if (!$categoryId) {
            $categoryId = DB::table('categories')->insertGetId(['category_name' => 'Cakes']);
        }
        $productId = DB::table('products')->insertGetId([
            'category_id' => $categoryId,
            'name' => 'Vanilla Celebration Cake',
            'price' => 1100,
            'stock' => 10,
        ]);

        $this->withSession(['cart' => [$productId => 1]] + $this->verifiedPhoneSession())
            ->post(route('checkout.place'), [
                'customer_name' => 'Test Buyer',
                'phone' => '03001234567',
                'address' => 'Test delivery address',
                'city' => 'Karachi',
                'payment_method' => 'Cash on Delivery',
                'price' => 1,
                'total' => 1,
                'quantities' => [$productId => 4],
            ])
            ->assertRedirect(route('order-confirmation'));

        $order = DB::table('orders')->where('customer_name', 'Test Buyer')->latest('order_id')->first();

        $this->assertNotNull($order);
        $this->assertEquals(4400, (float) $order->total);
        $this->assertDatabaseHas('order_details', [
            'order_id' => $order->order_id,
            'product_id' => $productId,
            'quantity' => 4,
            'subtotal' => '4400.00',
        ]);

        $this->get(route('order-confirmation'))
            ->assertOk()
            ->assertSee('Vanilla Celebration Cake')
            ->assertSee('Order number')
            ->assertSee('4,400.00');
    }
}
