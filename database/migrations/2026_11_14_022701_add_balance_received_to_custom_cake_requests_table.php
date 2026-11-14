
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_cake_requests', function (Blueprint $table) {
            $table->boolean('balance_received')
                ->default(false)
                ->after('advance_received');
        });
    }

    public function down(): void
    {
        Schema::table('custom_cake_requests', function (Blueprint $table) {
            $table->dropColumn('balance_received');
        });
    }
};
