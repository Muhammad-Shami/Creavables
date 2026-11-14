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

    public function test_customer_can_submit_a_custom_cake_request(): void
    {
        Storage::fake('public');

        $response = $this->post(route('custom-cake.store'), [
            'customer_name' => 'Test Customer',
            'phone' => '03001234567',
            'email' => 'test@example.com',
            'delivery_address' => 'House 1, Test Road',
            'city' => 'Karachi',
            'flavour' => 'Chocolate',
            'size' => '2 LB',
            'design_description' => 'Round birthday cake with flowers',
            'cake_message' => 'Happy Birthday',
            'reference_image' => UploadedFile::fake()->image('cake.jpg'),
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

        $categoryId = DB::table('Categories')->where('category_name', 'Cakes')->value('category_id');
        if (!$categoryId) {
            $categoryId = DB::table('Categories')->insertGetId(['category_name' => 'Cakes']);
        }
        if (!DB::table('Products')->whereRaw('LOWER(name) = ?', ['customized cake'])->exists()) {
            DB::table('Products')->insert([
                'category_id' => $categoryId,
                'name' => 'Customized Cake',
                'description' => 'Custom cake order item',
                'price' => 1500,
                'created_at' => now(),
            ]);
        }
        $customProductId = DB::table('Products')->whereRaw('LOWER(name) = ?', ['customized cake'])->value('product_id');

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
        $this->assertDatabaseHas('Orders', [
            'customer_name' => 'Test Customer',
            'total' => 5000,
            'status' => 'Confirmed',
        ]);
        $this->assertDatabaseHas('Order Details', [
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
