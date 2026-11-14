
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Stores size options and prices for products.
        Schema::create('product_options', function (Blueprint $table) {
            $table->increments('option_id');

            $table->unsignedInteger('product_id');

            $table->string('option_name', 100);

            $table->decimal('price', 10, 2);

            $table->boolean('is_available')->default(true);

            $table->foreign('product_id')
                ->references('product_id')
                ->on('products')
                ->cascadeOnDelete();
        });

        // Stores minimum order quantities for categories.
        Schema::create('product_order_rules', function (Blueprint $table) {
            $table->increments('rule_id');

            $table->unsignedInteger('category_id');

            $table->unsignedInteger('minimum_quantity')->default(1);

            $table->foreign('category_id')
                ->references('category_id')
                ->on('categories')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_order_rules');
        Schema::dropIfExists('product_options');
    }
};
