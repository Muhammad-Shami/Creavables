<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        // 1. Update Contact Messages table
        Schema::table('Contact Messages', function (Blueprint $table) {
            if (!Schema::hasColumn('Contact Messages', 'phone')) {
                $table->string('phone', 30)->nullable()->after('email');
            }
            if (!Schema::hasColumn('Contact Messages', 'is_read')) {
                $table->boolean('is_read')->default(false)->after('message');
            }
        });

        // 2. Update Products table with stock
        Schema::table('Products', function (Blueprint $table) {
            if (!Schema::hasColumn('Products', 'stock')) {
                $table->integer('stock')->default(50)->after('price');
            }
        });

        // 3. Update Orders status enum to include Processing and Shipped
        try {
            DB::statement("ALTER TABLE `Orders` MODIFY COLUMN `status` ENUM('Pending','Confirmed','Preparing','Processing','Shipped','Delivered','Cancelled') NOT NULL DEFAULT 'Pending'");
        } catch (\Throwable $e) {
            // In case of SQLite (testing environment)
        }
    }

    public function down(): void {
        Schema::table('Contact Messages', function (Blueprint $table) {
            if (Schema::hasColumn('Contact Messages', 'phone')) {
                $table->dropColumn('phone');
            }
            if (Schema::hasColumn('Contact Messages', 'is_read')) {
                $table->dropColumn('is_read');
            }
        });

        Schema::table('Products', function (Blueprint $table) {
            if (Schema::hasColumn('Products', 'stock')) {
                $table->dropColumn('stock');
            }
        });
    }
};
