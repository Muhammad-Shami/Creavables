<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('custom_cake_requests', 'whatsapp_opt_in')) {
            Schema::table('custom_cake_requests', function (Blueprint $table) {
                $table->boolean('whatsapp_opt_in')->default(false);
            });
        }

        // Customers who asked for offers. Birthday and anniversary are optional.
        Schema::create('whatsapp_subscribers', function (Blueprint $table) {
            $table->increments('subscriber_id');
            $table->string('name', 120);
            $table->string('phone', 30)->unique();
            $table->date('birthday')->nullable();
            $table->date('anniversary')->nullable();
            $table->unsignedSmallInteger('birthday_sent_year')->nullable();
            $table->unsignedSmallInteger('anniversary_sent_year')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_subscribers');

        if (Schema::hasColumn('custom_cake_requests', 'whatsapp_opt_in')) {
            Schema::table('custom_cake_requests', function (Blueprint $table) {
                $table->dropColumn('whatsapp_opt_in');
            });
        }
    }
};
