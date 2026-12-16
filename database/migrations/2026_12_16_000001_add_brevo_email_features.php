<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Customer email on each order (guests can order too).
        if (!Schema::hasColumn('orders', 'email')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('email', 150)->nullable();
            });
        }

        // Payment tracking for Payment Successful / Failed emails.
        if (!Schema::hasColumn('orders', 'payment_status')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('payment_status', 20)->default('Unpaid');
            });
        }

        // Product reviews now wait for admin approval. Existing reviews stay visible.
        if (!Schema::hasColumn('product_reviews', 'status')) {
            Schema::table('product_reviews', function (Blueprint $table) {
                $table->string('status', 20)->default('pending');
            });
            DB::table('product_reviews')->update(['status' => 'approved']);
        }

        if (!Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (!Schema::hasTable('user_devices')) {
            Schema::create('user_devices', function (Blueprint $table) {
                $table->increments('device_id');
                $table->unsignedInteger('user_id');
                $table->string('device_hash', 64);
                $table->string('user_agent', 255)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->unique(['user_id', 'device_hash']);
                $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('user_devices');

        if (Schema::hasColumn('product_reviews', 'status')) {
            Schema::table('product_reviews', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }

        if (Schema::hasColumn('orders', 'payment_status')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('payment_status');
            });
        }
    }
};
