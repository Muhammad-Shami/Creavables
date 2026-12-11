<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dietary_tags', function (Blueprint $table) {
            $table->increments('tag_id');
            $table->string('tag_name', 60)->unique();
        });

        // Products only receive a tag when an admin ticks it after verifying the recipe.
        Schema::create('dietary_tag_product', function (Blueprint $table) {
            $table->unsignedInteger('product_id');
            $table->unsignedInteger('tag_id');
            $table->primary(['product_id', 'tag_id']);
            $table->foreign('product_id')->references('product_id')->on('products')->cascadeOnDelete();
            $table->foreign('tag_id')->references('tag_id')->on('dietary_tags')->cascadeOnDelete();
        });

        if (!Schema::hasColumn('products', 'allergen_info')) {
            Schema::table('products', function (Blueprint $table) {
                $table->text('allergen_info')->nullable();
            });
        }

        // Starter tag names only. No product is tagged automatically.
        DB::table('dietary_tags')->insert([
            ['tag_name' => 'Eggless'],
            ['tag_name' => 'Sugar Free'],
            ['tag_name' => 'Nut Free'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('dietary_tag_product');
        Schema::dropIfExists('dietary_tags');

        if (Schema::hasColumn('products', 'allergen_info')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('allergen_info');
            });
        }
    }
};
