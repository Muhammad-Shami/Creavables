<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'stock')) {
            Schema::table('products', function (Blueprint $table) {
                $table->unsignedInteger('stock')->default(0);
            });
        }

        if (!Schema::hasColumn('contact messages', 'phone')) {
            Schema::table('contact messages', function (Blueprint $table) {
                $table->string('phone')->nullable();
            });
        }

        if (!Schema::hasColumn('contact messages', 'is_read')) {
            Schema::table('contact messages', function (Blueprint $table) {
                $table->boolean('is_read')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('contact messages', 'is_read')) {
            Schema::table('contact messages', function (Blueprint $table) {
                $table->dropColumn('is_read');
            });
        }

        if (Schema::hasColumn('contact messages', 'phone')) {
            Schema::table('contact messages', function (Blueprint $table) {
                $table->dropColumn('phone');
            });
        }

        if (Schema::hasColumn('products', 'stock')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('stock');
            });
        }
    }
};