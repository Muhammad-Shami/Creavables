<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductAvailabilityTest extends TestCase
{
    private function product(string $name, int $stock = 5, string $status = 'available', string $category = 'Availability Test'): int
    {
        $categoryId = DB::table('categories')->where('category_name', $category)->value('category_id');
        if (!$categoryId) {
            $categoryId = DB::table('categories')->insertGetId(['category_name' => $category]);
        }

        return DB::table('products')->insertGetId([
            'category_id' => $categoryId,
            'name' => $name . ' ' . Str::random(5),
            'price' => 100,
            'stock' => $stock,
            'availability_status' => $status,
        ]);
    }

    private function checkout(int $productId, int $quantity = 1): array
    {
        return [
            'customer_name' => 'Test Buyer',
            'phone' => '03001234567',
            'address' => 'Test address',
            'payment_method' => 'Cash on Delivery',
            'quantities' => [$productId => $quantity],
        ];
    }

    public function test_out_of_stock_product_cannot_be_added(): void
    {
        $productId = $this->product('Empty product', 0);

        $this->withSession(['cart' => []])
            ->post(route('cart.add', $productId), ['quantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_coming_soon_product_cannot_be_added_or_ordered_directly(): void
    {
        $productId = $this->product('Coming product', 5, 'coming_soon');

        $this->withSession(['cart' => []])
            ->post(route('cart.add', $productId), ['quantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->withSession(['cart' => [$productId => 1]] + $this->verifiedPhoneSession())
            ->post(route('checkout.place'), $this->checkout($productId))
            ->assertRedirect(route('cart'));

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_quantity_cannot_exceed_available_stock_when_cart_is_updated(): void
    {
        $productId = $this->product('Limited product', 3);

        $this->withSession(['cart' => [$productId => 1]])
            ->putJson(route('cart.update', $productId), ['quantity' => 4])
            ->assertStatus(422)
            ->assertJsonStructure(['message']);
    }

    public function test_adding_more_than_remaining_stock_is_rejected(): void
    {
        $productId = $this->product('Add limit product', 3);

        $this->withSession(['cart' => [$productId => 2]])
            ->post(route('cart.add', $productId), ['quantity' => 2])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_product_details_show_coming_soon_without_an_active_add_button(): void
    {
        $productId = $this->product('Visible coming soon product', 5, 'coming_soon');

        $this->get(route('product-details', $productId))
            ->assertOk()
            ->assertSee('Coming Soon')
            ->assertDontSee('Add to Cart');
    }

    public function test_checkout_rechecks_stock_and_decrements_it_after_order(): void
    {
        $productId = $this->product('Stocked product', 3);

        $this->withSession(['cart' => [$productId => 1]] + $this->verifiedPhoneSession())
            ->post(route('checkout.place'), $this->checkout($productId, 2))
            ->assertRedirect(route('order-confirmation'));

        $this->assertDatabaseHas('products', ['product_id' => $productId, 'stock' => 1]);
        $this->assertDatabaseHas('order_details', ['product_id' => $productId, 'quantity' => 2, 'unit_price' => '100.00']);

        $this->withSession(['cart' => [$productId => 2]] + $this->verifiedPhoneSession())
            ->post(route('checkout.place'), $this->checkout($productId, 2))
            ->assertRedirect(route('cart'));
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_cancelling_an_order_returns_stock_once_and_cannot_reopen_it(): void
    {
        $productId = $this->product('Cancel test product', 5);
        $this->withSession(['cart' => [$productId => 1]] + $this->verifiedPhoneSession())
            ->post(route('checkout.place'), $this->checkout($productId, 2))
            ->assertRedirect(route('order-confirmation'));
        $orderId = DB::table('orders')->value('order_id');
        $admin = User::create([
            'name' => 'Inventory Admin',
            'email' => 'inventory-admin@example.test',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $this->actingAs($admin)->put(route('admin.update-order-status', $orderId), ['status' => 'Cancelled'])
            ->assertRedirect(route('admin.orders'));
        $this->assertDatabaseHas('products', ['product_id' => $productId, 'stock' => 5]);

        $this->actingAs($admin)->put(route('admin.update-order-status', $orderId), ['status' => 'Cancelled']);
        $this->assertDatabaseHas('products', ['product_id' => $productId, 'stock' => 5]);

        $this->actingAs($admin)->from(route('admin.order-details', $orderId))
            ->put(route('admin.update-order-status', $orderId), ['status' => 'Confirmed'])
            ->assertRedirect(route('admin.order-details', $orderId));
        $this->assertDatabaseHas('orders', ['order_id' => $orderId, 'status' => 'Cancelled']);
    }

    public function test_admin_cannot_delete_a_product_used_by_order_history(): void
    {
        $productId = $this->product('Historical product', 5);
        $orderId = DB::table('orders')->insertGetId([
            'customer_name' => 'Past Buyer',
            'phone' => '03001234567',
            'address' => 'Past address',
            'total' => 100,
        ]);
        DB::table('order_details')->insert([
            'order_id' => $orderId,
            'product_id' => $productId,
            'quantity' => 1,
            'unit_price' => 100,
            'subtotal' => 100,
        ]);
        $admin = User::create([
            'name' => 'Delete Guard Admin',
            'email' => 'delete-guard@example.test',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $this->actingAs($admin)->delete(route('admin.delete-product', $productId))
            ->assertRedirect(route('admin.products'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('products', ['product_id' => $productId]);
    }

    public function test_cake_option_price_and_name_are_saved_on_order(): void
    {
        $categoryId = DB::table('categories')->insertGetId(['category_name' => 'Cakes for size test']);
        $productId = DB::table('products')->insertGetId([
            'category_id' => $categoryId,
            'name' => 'Size test cake',
            'price' => 100,
            'stock' => 5,
            'availability_status' => 'available',
        ]);
        $optionId = DB::table('product_options')->insertGetId([
            'product_id' => $productId,
            'option_name' => '2 LB',
            'price' => 250,
            'is_available' => true,
        ]);

        $this->withSession(['cart' => []])
            ->post(route('cart.add', $productId), ['quantity' => 1, 'option_id' => $optionId])
            ->assertRedirect(route('cart'));

        $orderData = $this->checkout($productId, 1);
        $orderData['quantities'] = ["{$productId}:{$optionId}" => 1];
        $this->withSession(['cart' => ["{$productId}:{$optionId}" => 1]] + $this->verifiedPhoneSession())
            ->post(route('checkout.place'), $orderData)
            ->assertRedirect(route('order-confirmation'));

        $this->assertDatabaseHas('order_details', [
            'product_id' => $productId,
            'option_name' => '2 LB',
            'unit_price' => '250.00',
            'subtotal' => '250.00',
        ]);
    }

    public function test_mixed_flavours_meet_the_minimum_by_category_not_fixed_id(): void
    {
        $categoryId = DB::table('categories')->insertGetId(['category_name' => 'Mixed flavour test']);
        DB::table('product_order_rules')->insert(['category_id' => $categoryId, 'minimum_quantity' => 12]);
        $first = DB::table('products')->insertGetId([
            'category_id' => $categoryId, 'name' => 'First flavour', 'price' => 10, 'stock' => 20,
            'availability_status' => 'available',
        ]);
        $second = DB::table('products')->insertGetId([
            'category_id' => $categoryId, 'name' => 'Second flavour', 'price' => 10, 'stock' => 20,
            'availability_status' => 'available',
        ]);

        $this->withSession(['cart' => [$first => 6, $second => 6]])
            ->get(route('checkout'))
            ->assertOk();

        $this->withSession(['cart' => [$first => 6, $second => 5]])
            ->get(route('checkout'))
            ->assertRedirect(route('cart'));
    }
}
