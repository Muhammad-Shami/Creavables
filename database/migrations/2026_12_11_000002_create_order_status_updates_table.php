<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The old enum column only allowed five values. A plain string keeps every
        // existing value and allows the new tracking stages.
        Schema::table('orders', function (Blueprint $table) {
            $table->string('status', 40)->default('Pending')->change();
        });

        DB::table('orders')->where('status', 'Preparing')->update(['status' => 'Baking']);

        if (!Schema::hasColumn('orders', 'whatsapp_opt_in')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->boolean('whatsapp_opt_in')->default(false);
            });
        }

        Schema::create('order_status_updates', function (Blueprint $table) {
            $table->increments('update_id');
            $table->unsignedInteger('order_id');
            $table->string('status', 40);
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('order_id')->references('order_id')->on('orders')->cascadeOnDelete();
            $table->index('order_id');
        });

        // Give existing orders a starting point in their tracking history.
        $orders = DB::table('orders')->select('order_id', 'order_date')->get();
        foreach ($orders as $order) {
            DB::table('order_status_updates')->insert([
                'order_id' => $order->order_id,
                'status' => 'Pending',
                'created_at' => $order->order_date ?? now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_updates');

        if (Schema::hasColumn('orders', 'whatsapp_opt_in')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('whatsapp_opt_in');
            });
        }
        // The status column stays a string so no order data is lost on rollback.
    }
};
