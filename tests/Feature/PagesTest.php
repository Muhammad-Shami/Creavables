<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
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
}
