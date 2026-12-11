<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Products ticked by the admin appear as "Pairs Well With" suggestions in the cart.
        if (!Schema::hasColumn('products', 'pairs_well')) {
            Schema::table('products', function (Blueprint $table) {
                $table->boolean('pairs_well')->default(false);
            });
        }

        // Chocolates are a natural add-on, so start with that category ticked.
        $chocolateCategoryId = DB::table('categories')->where('category_name', 'Chocolate Collection')->value('category_id');
        if ($chocolateCategoryId) {
            DB::table('products')->where('category_id', $chocolateCategoryId)->update(['pairs_well' => true]);
        }

        // Stores the chosen options of a cake made with the Live Cake Designer.
        if (!Schema::hasColumn('order_details', 'custom_details')) {
            Schema::table('order_details', function (Blueprint $table) {
                $table->text('custom_details')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('order_details', 'custom_details')) {
            Schema::table('order_details', function (Blueprint $table) {
                $table->dropColumn('custom_details');
            });
        }

        if (Schema::hasColumn('products', 'pairs_well')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('pairs_well');
            });
        }
    }
};
