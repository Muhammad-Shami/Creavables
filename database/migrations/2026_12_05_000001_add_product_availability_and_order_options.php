<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'availability_status')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('availability_status', 20)->default('available');
            });
        }

        if (!Schema::hasColumn('order_details', 'option_name')) {
            Schema::table('order_details', function (Blueprint $table) {
                $table->string('option_name', 100)->nullable();
            });
        }

        if (!Schema::hasColumn('orders', 'stock_deducted')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->boolean('stock_deducted')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('order_details', 'option_name')) {
            Schema::table('order_details', function (Blueprint $table) {
                $table->dropColumn('option_name');
            });
        }

        if (Schema::hasColumn('products', 'availability_status')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('availability_status');
            });
        }

        if (Schema::hasColumn('orders', 'stock_deducted')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('stock_deducted');
            });
        }
    }
};
