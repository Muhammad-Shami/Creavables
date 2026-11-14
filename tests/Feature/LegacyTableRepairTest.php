<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class LegacyTableRepairTest extends TestCase
{
    public function test_legacy_spaced_tables_are_copied_to_current_table_names(): void
    {
        $categoryId = DB::table('categories')->insertGetId([
            'category_name' => 'Repair '.Str::uuid(),
        ]);
        $productId = DB::table('products')->insertGetId([
            'category_id' => $categoryId,
            'name' => 'Repair test cake',
            'price' => 1200,
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'customer_name' => 'Repair Test',
            'phone' => '03000000000',
            'address' => 'Test address',
            'total' => 1200,
        ]);

        Schema::dropIfExists('order_details');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('Order Details');
        Schema::dropIfExists('Contact Messages');

        Schema::create('Order Details', function ($table) {
            $table->increments('detail_id');
            $table->unsignedInteger('order_id');
            $table->unsignedInteger('product_id');
            $table->integer('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('subtotal', 10, 2);
        });
        DB::table('Order Details')->insert([
            'detail_id' => 73,
            'order_id' => $orderId,
            'product_id' => $productId,
            'quantity' => 1,
            'unit_price' => 1200,
            'subtotal' => 1200,
        ]);

        Schema::create('Contact Messages', function ($table) {
            $table->increments('message_id');
            $table->string('name', 120);
            $table->string('email', 150);
            $table->string('subject', 180);
            $table->text('message');
            $table->timestamp('created_at')->nullable();
        });
        DB::table('Contact Messages')->insert([
            'message_id' => 91,
            'name' => 'Repair Test',
            'email' => 'repair@example.test',
            'subject' => 'Legacy message',
            'message' => 'Keep this message during repair.',
        ]);

        $migration = require database_path('migrations/2026_11_15_000002_repair_legacy_order_and_message_tables.php');
        $migration->up();

        $this->assertDatabaseHas('order_details', [
            'detail_id' => 73,
            'order_id' => $orderId,
            'subtotal' => 1200,
        ]);
        $this->assertDatabaseHas('contact_messages', [
            'message_id' => 91,
            'email' => 'repair@example.test',
            'message' => 'Keep this message during repair.',
        ]);
    }
}
