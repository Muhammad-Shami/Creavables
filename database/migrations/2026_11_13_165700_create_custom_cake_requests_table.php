<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('custom_cake_requests', function (Blueprint $table) {
            $table->bigIncrements('request_id');
            $table->uuid('token')->unique();
            $table->unsignedInteger('user_id')->nullable();
            $table->string('customer_name', 120);
            $table->string('phone', 30);
            $table->string('email', 150)->nullable();
            $table->text('delivery_address');
            $table->string('city', 100)->nullable();
            $table->string('flavour', 100);
            $table->string('size', 50);
            $table->text('design_description');
            $table->string('cake_message', 150)->nullable();
            $table->string('reference_image', 255)->nullable();
            $table->text('special_instructions')->nullable();
            $table->date('preferred_date')->nullable();
            $table->string('status', 40)->default('New');
            $table->text('admin_notes')->nullable();
            $table->decimal('final_price', 10, 2)->nullable();
            $table->decimal('advance_amount', 10, 2)->nullable();
            $table->boolean('advance_received')->default(false);
            $table->unsignedInteger('order_id')->nullable()->unique();
            $table->timestamps();

            $table->foreign('user_id')->references('user_id')->on('Users')->nullOnDelete();
            $table->foreign('order_id')->references('order_id')->on('Orders')->nullOnDelete();
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_cake_requests');
    }
};
