<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lets guests receive order emails too (logged-in customers fall back to their account email).
        if (!Schema::hasColumn('orders', 'email')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('email', 150)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'email')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('email');
            });
        }
    }
};
