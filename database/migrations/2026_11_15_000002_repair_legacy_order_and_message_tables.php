<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('order_details')) {
            Schema::create('order_details', function (Blueprint $table) {
                $table->increments('detail_id');
                $table->unsignedInteger('order_id');
                $table->unsignedInteger('product_id');
                $table->integer('quantity');
                $table->decimal('unit_price', 10, 2);
                $table->decimal('subtotal', 10, 2);
                $table->foreign('order_id')
                    ->references('order_id')
                    ->on('orders')
                    ->cascadeOnDelete();
                $table->foreign('product_id')
                    ->references('product_id')
                    ->on('products');
            });

            $this->copyLegacyRows('Order Details', 'order_details');
        }

        if (!Schema::hasTable('contact_messages')) {
            Schema::create('contact_messages', function (Blueprint $table) {
                $table->increments('message_id');
                $table->string('name', 120);
                $table->string('email', 150);
                $table->string('subject', 180);
                $table->text('message');
                $table->string('phone')->nullable();
                $table->boolean('is_read')->default(false);
                $table->timestamp('created_at')->useCurrent();
            });

            $this->copyLegacyRows('Contact Messages', 'contact_messages');
        }
    }

    private function copyLegacyRows(string $source, string $destination): void
    {
        if (!Schema::hasTable($source)) {
            return;
        }

        $destinationColumns = array_flip(Schema::getColumnListing($destination));
        $rows = DB::table($source)->get()->map(function ($row) use ($destinationColumns) {
            return array_filter(
                array_intersect_key((array) $row, $destinationColumns),
                static fn ($value) => $value !== null
            );
        })->filter()->values()->all();

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($destination)->insertOrIgnore($chunk);
        }
    }

    public function down(): void
    {
        // Retain compatibility tables and copied customer data on rollback.
    }
};
