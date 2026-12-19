<?php

namespace Tests\Feature;

use App\Models\CustomCakeRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomCakeRequestTest extends TestCase
{
    use WithFaker;

    public function test_email_is_required_on_a_custom_cake_request(): void
    {
        $data = [
            'advance_agreed' => '1', 'customer_name' => 'Guest', 'phone' => '03001234567',
            'delivery_address' => 'House 1', 'flavour' => 'Chocolate', 'size' => '2 LB', 'design_description' => 'Round cake',
        ];

        $this->post(route('custom-cake.store'), $data)->assertSessionHasErrors('email');
        $this->post(route('custom-cake.store'), $data + ['email' => 'not-an-email'])->assertSessionHasErrors('email');
        $this->assertDatabaseCount('custom_cake_requests', 0);

        // No account needed: a guest with an email address can send the request.
        $this->post(route('custom-cake.store'), $data + ['email' => 'guest@example.com'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('custom_cake_requests', ['email' => 'guest@example.com', 'user_id' => null]);
    }

    public function test_customer_can_submit_a_custom_cake_request(): void
    {
        Storage::fake('public');

        $response = $this->post(route('custom-cake.store'), [
            'advance_agreed' => '1',
            'customer_name' => 'Test Customer',
            'phone' => '03001234567',
            'email' => 'test@example.com',
            'delivery_address' => 'House 1, Test Road',
            'city' => 'Karachi',
            'flavour' => 'Chocolate',
            'size' => '2 LB',
            'design_description' => 'Round birthday cake with flowers',
            'cake_message' => 'Happy Birthday',
            'reference_image' => UploadedFile::fake()->createWithContent(
                'cake.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/B5sAAAAASUVORK5CYII=')
            ),
        ]);

        $customRequest = CustomCakeRequest::first();
        $this->assertNotNull($customRequest);
        $this->assertSame('New', $customRequest->status);
        $this->assertNotEmpty($customRequest->token);
        Storage::disk('public')->assertExists($customRequest->reference_image);
        $response->assertRedirect(route('custom-cake.track', $customRequest->token));
    }

    public function test_admin_can_convert_a_custom_request_to_an_existing_order(): void
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'custom-admin@example.com',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $categoryId = DB::table('categories')->where('category_name', 'Cakes')->value('category_id');
        if (!$categoryId) {
            $categoryId = DB::table('categories')->insertGetId(['category_name' => 'Cakes']);
        }
        if (!DB::table('products')->whereRaw('LOWER(name) = ?', ['customized cake'])->exists()) {
            DB::table('products')->insert([
                'category_id' => $categoryId,
                'name' => 'Customized Cake',
                'description' => 'Custom cake order item',
                'price' => 1500,
                'created_at' => now(),
            ]);
        }
        $customProductId = DB::table('products')->whereRaw('LOWER(name) = ?', ['customized cake'])->value('product_id');

        $customRequest = CustomCakeRequest::create([
            'token' => (string) \Illuminate\Support\Str::uuid(),
            'customer_name' => 'Test Customer',
            'phone' => '03001234567',
            'delivery_address' => 'House 1, Test Road',
            'city' => 'Karachi',
            'flavour' => 'Chocolate',
            'size' => '2 LB',
            'design_description' => 'Round birthday cake',
            'status' => 'Contacted',
        ]);

        $response = $this->actingAs($admin)->post(
            route('admin.custom-cake-requests.confirm', $customRequest->request_id),
            ['final_price' => 5000, 'advance_amount' => 2000, 'advance_received' => '1']
        );

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Test Customer',
            'total' => 5000,
            'status' => 'Confirmed',
        ]);
        $this->assertDatabaseHas('order_details', [
            'product_id' => $customProductId,
            'quantity' => 1,
            'unit_price' => 5000,
        ]);
        $this->assertDatabaseHas('custom_cake_requests', [
            'request_id' => $customRequest->request_id,
            'status' => 'Confirmed',
            'advance_received' => 1,
        ]);
    }
}
