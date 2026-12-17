<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    /* -------------------------------------------------------------
     * Customer Registration Tests
     * ----------------------------------------------------------- */

    public function test_customer_can_register_with_valid_data(): void
    {
        $response = $this->post('/register', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '+92 300 1234567',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        // New accounts must verify their email before they are signed in.
        $response->assertRedirect('/verify-email');
        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
            'role' => 'customer',
        ]);

        $user = User::where('email', 'john@example.com')->first();
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_customer_registration_fails_with_duplicate_email(): void
    {
        User::create([
            'name' => 'Existing User',
            'email' => 'duplicate@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'customer',
        ]);

        $response = $this->post('/register', [
            'name' => 'Another User',
            'email' => 'duplicate@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_customer_registration_fails_when_password_confirmation_does_not_match(): void
    {
        $response = $this->post('/register', [
            'name' => 'John Doe',
            'email' => 'john_mismatch@example.com',
            'password' => 'password123',
            'password_confirmation' => 'different123',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_customer_registration_fails_when_password_is_too_short(): void
    {
        $response = $this->post('/register', [
            'name' => 'John Doe',
            'email' => 'john_short@example.com',
            'password' => '12345',
            'password_confirmation' => '12345',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    /* -------------------------------------------------------------
     * Customer Login Tests
     * ----------------------------------------------------------- */

    public function test_customer_can_login_with_correct_credentials(): void
    {
        $user = User::create([
            'name' => 'Customer User',
            'email' => 'customer_login@example.com',
            'password' => Hash::make('customer123'),
            'role' => 'customer',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        $response = $this->post('/login', [
            'email' => 'customer_login@example.com',
            'password' => 'customer123',
        ]);

        $response->assertRedirect('/my-account');
        $this->assertAuthenticatedAs($user);
    }

    public function test_customer_cannot_login_with_invalid_password(): void
    {
        User::create([
            'name' => 'Customer User',
            'email' => 'customer_wrong@example.com',
            'password' => Hash::make('correctpassword'),
            'role' => 'customer',
        ]);

        $response = $this->post('/login', [
            'email' => 'customer_wrong@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_customer_cannot_login_with_unregistered_email(): void
    {
        $response = $this->post('/login', [
            'email' => 'nonexistent@example.com',
            'password' => 'password123',
        ]);

        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_admin_cannot_login_through_customer_portal(): void
    {
        User::create([
            'name' => 'Admin User',
            'email' => 'admin_test@example.com',
            'password' => Hash::make('adminpass123'),
            'role' => 'admin',
        ]);

        $response = $this->post('/login', [
            'email' => 'admin_test@example.com',
            'password' => 'adminpass123',
        ]);

        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    /* -------------------------------------------------------------
     * Admin Login Tests
     * ----------------------------------------------------------- */

    public function test_admin_can_login_with_correct_credentials(): void
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'super_admin@example.com',
            'password' => Hash::make('adminsecret'),
            'role' => 'admin',
        ]);

        $response = $this->post('/admin/login', [
            'email' => 'super_admin@example.com',
            'password' => 'adminsecret',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_cannot_login_with_incorrect_password(): void
    {
        User::create([
            'name' => 'Super Admin',
            'email' => 'super_admin@example.com',
            'password' => Hash::make('adminsecret'),
            'role' => 'admin',
        ]);

        $response = $this->post('/admin/login', [
            'email' => 'super_admin@example.com',
            'password' => 'wrongsecret',
        ]);

        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_live_admin_login_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from('/admin/login')->post('/admin/login', [
                'email' => 'rate-limit@example.com',
                'password' => 'wrong-password',
            ])->assertRedirect('/admin/login');
        }

        $this->from('/admin/login')->post('/admin/login', [
            'email' => 'rate-limit@example.com',
            'password' => 'wrong-password',
        ])->assertRedirect('/admin/login')->assertSessionHas('error', fn ($message) => str_contains($message, 'Too many login attempts'));
    }

    public function test_regular_customer_cannot_login_through_admin_portal(): void
    {
        User::create([
            'name' => 'Regular Customer',
            'email' => 'customer_portal@example.com',
            'password' => Hash::make('custsecret'),
            'role' => 'customer',
        ]);

        $response = $this->post('/admin/login', [
            'email' => 'customer_portal@example.com',
            'password' => 'custsecret',
        ]);

        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    /* -------------------------------------------------------------
     * Logout Tests
     * ----------------------------------------------------------- */

    public function test_customer_can_logout_successfully(): void
    {
        $customer = User::create([
            'name' => 'Sara Khan',
            'email' => 'sara_logout@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        $response = $this->actingAs($customer)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_admin_can_logout_successfully(): void
    {
        $admin = User::create([
            'name' => 'Admin Logout',
            'email' => 'admin_logout@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->post('/admin/logout');

        $response->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    /* -------------------------------------------------------------
     * Role-Based Access Control and Redirection Tests
     * ----------------------------------------------------------- */

    public function test_unauthenticated_user_redirected_to_login_when_accessing_account(): void
    {
        $response = $this->get('/my-account');
        $response->assertRedirect('/login');
    }

    public function test_unauthenticated_user_redirected_to_admin_login_when_accessing_admin_dashboard(): void
    {
        $response = $this->get('/admin/dashboard');
        $response->assertRedirect('/admin/login');
    }

    public function test_customer_cannot_access_admin_dashboard(): void
    {
        $customer = User::create([
            'name' => 'Hacker Customer',
            'email' => 'hacker@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        $response = $this->actingAs($customer)->get('/admin/dashboard');

        // Customer is redirected back to admin login with access denied
        $response->assertRedirect('/admin/login');
        $response->assertSessionHas('error');
    }

    public function test_admin_accessing_customer_account_is_redirected_to_admin_dashboard(): void
    {
        $admin = User::create([
            'name' => 'Store Admin',
            'email' => 'store_admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get('/my-account');

        $response->assertRedirect('/admin/dashboard');
    }

    public function test_authenticated_customer_visiting_login_redirected_to_account(): void
    {
        $customer = User::create([
            'name' => 'Logged Customer',
            'email' => 'logged_in@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        $this->actingAs($customer)
            ->get('/login')
            ->assertRedirect('/my-account');
    }

    public function test_authenticated_admin_visiting_admin_login_redirected_to_admin_dashboard(): void
    {
        $admin = User::create([
            'name' => 'Logged Admin',
            'email' => 'logged_admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get('/admin/login')
            ->assertRedirect('/admin/dashboard');
    }
}
