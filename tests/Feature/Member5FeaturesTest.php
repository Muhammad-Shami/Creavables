<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Category;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\ContactMessage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class Member5FeaturesTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();

        // Ensure sqlite in-memory tables exist for these tests if needed
        if (!Schema::hasTable('Users')) {
            Schema::create('Users', function (Blueprint $t) {
                $t->increments('user_id');
                $t->string('name', 120);
                $t->string('email', 150)->unique();
                $t->string('phone', 30)->nullable();
                $t->string('password', 255);
                $t->enum('role', ['customer', 'admin'])->default('customer');
                $t->timestamp('created_at')->useCurrent();
            });
        }
        if (!Schema::hasTable('Categories')) {
            Schema::create('Categories', function (Blueprint $t) {
                $t->increments('category_id');
                $t->string('category_name', 100)->unique();
            });
        }
        if (!Schema::hasTable('Products')) {
            Schema::create('Products', function (Blueprint $t) {
                $t->increments('product_id');
                $t->unsignedInteger('category_id');
                $t->string('name', 150);
                $t->text('description')->nullable();
                $t->decimal('price', 10, 2);
                $t->integer('stock')->default(50);
                $t->string('image', 255)->nullable();
                $t->timestamp('created_at')->useCurrent();
            });
        }
        if (!Schema::hasTable('Orders')) {
            Schema::create('Orders', function (Blueprint $t) {
                $t->increments('order_id');
                $t->unsignedInteger('user_id')->nullable();
                $t->string('customer_name', 120);
                $t->string('phone', 30);
                $t->text('address');
                $t->string('city', 100)->nullable();
                $t->text('instructions')->nullable();
                $t->decimal('total', 10, 2)->default(0);
                $t->string('payment_method', 40)->default('Cash on Delivery');
                $t->string('status', 30)->default('Pending');
                $t->timestamp('order_date')->useCurrent();
            });
        }
        if (!Schema::hasTable('Order Details')) {
            Schema::create('Order Details', function (Blueprint $t) {
                $t->increments('detail_id');
                $t->unsignedInteger('order_id');
                $t->unsignedInteger('product_id');
                $t->integer('quantity');
                $t->decimal('unit_price', 10, 2);
                $t->decimal('subtotal', 10, 2);
            });
        }
        if (!Schema::hasTable('Contact Messages')) {
            Schema::create('Contact Messages', function (Blueprint $t) {
                $t->increments('message_id');
                $t->string('name', 120);
                $t->string('email', 150);
                $t->string('phone', 30)->nullable();
                $t->string('subject', 180);
                $t->text('message');
                $t->boolean('is_read')->default(false);
                $t->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function test_contact_form_submission_stores_message_in_database(): void {
        $response = $this->post('/contact', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '+92 300 1234567',
            'subject' => 'Cake Inquiry',
            'message' => 'I would love to inquire about custom celebration cakes.',
        ]);

        $response->assertRedirect('/contact');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('Contact Messages', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '+92 300 1234567',
            'subject' => 'Cake Inquiry',
            'is_read' => 0,
        ]);
    }

    public function test_contact_form_validation_errors(): void {
        $response = $this->post('/contact', [
            'name' => '',
            'email' => 'not-an-email',
            'subject' => '',
            'message' => '',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'subject', 'message']);
    }

    public function test_checkout_creates_order_and_redirects_to_confirmation(): void {
        $category = Category::create(['category_name' => 'Test Cakes']);
        $product = Product::create([
            'category_id' => $category->category_id,
            'name' => 'Signature Red Velvet',
            'price' => 2000.00,
            'stock' => 20,
        ]);

        $response = $this->post('/checkout', [
            'customer_name' => 'Ayesha Tariq',
            'email' => 'ayesha@example.com',
            'phone' => '+92 321 5556677',
            'address' => 'House 12, Street 3, G-11/2',
            'city' => 'Islamabad',
            'instructions' => 'Please deliver in afternoon.',
            'payment_method' => 'Cash on Delivery',
        ]);

        $this->assertDatabaseHas('Orders', [
            'customer_name' => 'Ayesha Tariq',
            'phone' => '+92 321 5556677',
            'city' => 'Islamabad',
            'status' => 'Pending',
        ]);

        $order = Order::where('customer_name', 'Ayesha Tariq')->first();
        $this->assertNotNull($order);
        $response->assertRedirect('/order-confirmation?order_id=' . $order->order_id);

        $confirmationResponse = $this->get('/order-confirmation?order_id=' . $order->order_id);
        $confirmationResponse->assertOk();
        $confirmationResponse->assertSee('Ayesha Tariq');
        $confirmationResponse->assertSee('#' . $order->order_id);
    }

    public function test_customer_cannot_view_another_customer_order(): void {
        $user1 = User::create([
            'name' => 'Customer One',
            'email' => 'user1@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
        ]);

        $user2 = User::create([
            'name' => 'Customer Two',
            'email' => 'user2@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
        ]);

        $order = Order::create([
            'user_id' => $user1->user_id,
            'customer_name' => 'Customer One',
            'phone' => '03001234567',
            'address' => 'Sample Address',
            'city' => 'Lahore',
            'total' => 1800,
            'status' => 'Pending',
        ]);

        // Customer Two tries to view Customer One's order
        $response = $this->actingAs($user2)->get('/order-confirmation?order_id=' . $order->order_id);
        $response->assertOk();
        $response->assertSee('You are not authorized to view this order.');
    }

    public function test_admin_dashboard_loads_with_statistics(): void {
        $admin = User::create([
            'name' => 'Admin Boss',
            'email' => 'adminboss@example.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get('/admin/dashboard');
        $response->assertOk();
        $response->assertSee('Admin Dashboard');
        $response->assertSee('TOTAL REVENUE');
        $response->assertSee('TOTAL ORDERS');
    }

    public function test_customer_cannot_access_admin_dashboard(): void {
        $customer = User::create([
            'name' => 'Normal Customer',
            'email' => 'normal@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
        ]);

        $response = $this->actingAs($customer)->get('/admin/dashboard');
        $response->assertStatus(403);
    }

    public function test_admin_product_crud(): void {
        $admin = User::create([
            'name' => 'Admin Product Mgr',
            'email' => 'prodmgr@example.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
        ]);

        $category = Category::create(['category_name' => 'Pastries']);

        // Create product
        $response = $this->actingAs($admin)->post('/admin/products', [
            'name' => 'Blueberry Danish',
            'category_id' => $category->category_id,
            'price' => 450.00,
            'stock' => 30,
            'description' => 'Crisp flaky pastry with blueberry compote.',
        ]);

        $response->assertRedirect('/admin/products');
        $this->assertDatabaseHas('Products', [
            'name' => 'Blueberry Danish',
            'price' => 450.00,
        ]);

        $product = Product::where('name', 'Blueberry Danish')->first();

        // Update product
        $updateResponse = $this->actingAs($admin)->put('/admin/products/' . $product->product_id, [
            'name' => 'Blueberry Danish Deluxe',
            'category_id' => $category->category_id,
            'price' => 500.00,
            'stock' => 25,
            'description' => 'Updated description.',
        ]);
        $updateResponse->assertRedirect('/admin/products');
        $this->assertDatabaseHas('Products', [
            'name' => 'Blueberry Danish Deluxe',
            'price' => 500.00,
        ]);

        // Delete product
        $deleteResponse = $this->actingAs($admin)->delete('/admin/products/' . $product->product_id);
        $deleteResponse->assertRedirect('/admin/products');
        $this->assertDatabaseMissing('Products', [
            'product_id' => $product->product_id,
        ]);
    }

    public function test_admin_category_crud_and_safety_check(): void {
        $admin = User::create([
            'name' => 'Admin Category Mgr',
            'email' => 'catmgr@example.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
        ]);

        // Create category
        $response = $this->actingAs($admin)->post('/admin/categories', [
            'category_name' => 'Artisan Tartlets',
        ]);
        $response->assertRedirect('/admin/categories');
        $this->assertDatabaseHas('Categories', ['category_name' => 'Artisan Tartlets']);

        $category = Category::where('category_name', 'Artisan Tartlets')->first();

        // Update category
        $updateResponse = $this->actingAs($admin)->put('/admin/categories/' . $category->category_id, [
            'category_name' => 'French Tartlets',
        ]);
        $updateResponse->assertRedirect('/admin/categories');
        $this->assertDatabaseHas('Categories', ['category_name' => 'French Tartlets']);

        // Add product to test safety prevention
        Product::create([
            'category_id' => $category->category_id,
            'name' => 'Lemon Tartlet',
            'price' => 350.00,
        ]);

        // Delete should be prevented
        $deleteResponse = $this->actingAs($admin)->delete('/admin/categories/' . $category->category_id);
        $deleteResponse->assertRedirect('/admin/categories');
        $deleteResponse->assertSessionHas('error');
        $this->assertDatabaseHas('Categories', ['category_id' => $category->category_id]);
    }

    public function test_admin_order_status_update(): void {
        $admin = User::create([
            'name' => 'Admin Order Mgr',
            'email' => 'ordermgr@example.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
        ]);

        $order = Order::create([
            'customer_name' => 'Bilal Khan',
            'phone' => '+92 300 9998877',
            'address' => 'Street 5, Sector E-7',
            'city' => 'Islamabad',
            'total' => 2500,
            'status' => 'Pending',
        ]);

        $response = $this->actingAs($admin)->post('/admin/orders/' . $order->order_id . '/status', [
            'status' => 'Shipped',
        ]);

        $response->assertSessionHas('success');
        $this->assertEquals('Shipped', $order->fresh()->status);
    }

    public function test_admin_contact_message_management(): void {
        $admin = User::create([
            'name' => 'Admin Msg Mgr',
            'email' => 'msgmgr@example.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
        ]);

        $msg = ContactMessage::create([
            'name' => 'Maria Farooq',
            'email' => 'maria@example.com',
            'phone' => '+92 321 0001122',
            'subject' => 'Catering Inquiry',
            'message' => 'Can you cater a 50-person party this weekend?',
            'is_read' => false,
        ]);

        // Viewing marks as read
        $this->actingAs($admin)->get('/admin/contact-messages/' . $msg->message_id)->assertOk();
        $this->assertTrue($msg->fresh()->is_read);

        // Toggle back to unread
        $toggleResponse = $this->actingAs($admin)->post('/admin/contact-messages/' . $msg->message_id . '/toggle-read');
        $toggleResponse->assertSessionHas('success');
        $this->assertFalse($msg->fresh()->is_read);

        // Delete message
        $deleteResponse = $this->actingAs($admin)->delete('/admin/contact-messages/' . $msg->message_id);
        $deleteResponse->assertRedirect('/admin/contact-messages');
        $this->assertDatabaseMissing('Contact Messages', ['message_id' => $msg->message_id]);
    }

    public function test_admin_logout(): void {
        $admin = User::create([
            'name' => 'Logout Admin',
            'email' => 'logoutadmin@example.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->post('/admin/logout');
        $response->assertRedirect('/admin/login');
        $this->assertGuest();
    }
}
