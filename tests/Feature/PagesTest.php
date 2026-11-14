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
            ->assertSee('2 item(s)');
    }

    public function test_admin_login_invalid_credentials_notice_is_rendered_once(): void
    {
        $this->post('/admin/login', [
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
        ]);

        $this->withSession(['cart' => [$productId => 1]])
            ->post(route('checkout.place'), [
                'customer_name' => 'Test Buyer',
                'phone' => '03001234567',
                'address' => 'Test delivery address',
                'city' => 'Karachi',
                'payment_method' => 'Cash on Delivery',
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
