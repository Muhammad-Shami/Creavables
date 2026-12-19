<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 30% advance for custom cake orders. Normal orders leave these empty.
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'advance_amount')) {
                $table->decimal('advance_amount', 10, 2)->nullable();
            }
            if (!Schema::hasColumn('orders', 'advance_paid_at')) {
                $table->timestamp('advance_paid_at')->nullable();
            }
            if (!Schema::hasColumn('orders', 'balance_amount')) {
                $table->decimal('balance_amount', 10, 2)->nullable();
            }
            if (!Schema::hasColumn('orders', 'balance_paid_at')) {
                $table->timestamp('balance_paid_at')->nullable();
            }
        });

        // Online advance payment for a quoted custom cake request (the order is created only once it is paid).
        Schema::table('custom_cake_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('custom_cake_requests', 'safepay_tracker')) {
                $table->string('safepay_tracker', 100)->nullable();
            }
            if (!Schema::hasColumn('custom_cake_requests', 'balance_received')) {
                $table->boolean('balance_received')->default(false);
            }
        });

        // Copy advance details of already confirmed custom cake requests onto their orders.
        $confirmed = DB::table('custom_cake_requests')
            ->whereNotNull('order_id')
            ->where('advance_received', true)
            ->get();

        foreach ($confirmed as $customRequest) {
            $order = DB::table('orders')->where('order_id', $customRequest->order_id)->first();
            if (!$order || $order->advance_amount !== null) {
                continue;
            }

            $advance = (float) $customRequest->advance_amount;
            DB::table('orders')->where('order_id', $order->order_id)->update([
                'advance_amount' => $advance,
                'advance_paid_at' => $customRequest->updated_at ?? now(),
                'balance_amount' => max(0, (float) $order->total - $advance),
                'balance_paid_at' => $customRequest->balance_received ? ($customRequest->updated_at ?? now()) : null,
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'phone_verified_at')) {
                $table->timestamp('phone_verified_at')->nullable();
            }
            if (!Schema::hasColumn('users', 'pending_phone')) {
                $table->string('pending_phone', 20)->nullable();
            }
        });

        if (!Schema::hasTable('phone_otps')) {
            Schema::create('phone_otps', function (Blueprint $table) {
                $table->bigIncrements('otp_id');
                $table->string('owner', 120);
                $table->string('phone', 20);
                $table->string('code_hash');
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->timestamp('expires_at');
                $table->timestamp('consumed_at')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->index(['owner', 'phone']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('phone_otps');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone_verified_at', 'pending_phone']);
        });

        Schema::table('custom_cake_requests', function (Blueprint $table) {
            $table->dropColumn('safepay_tracker');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['advance_amount', 'advance_paid_at', 'balance_amount', 'balance_paid_at']);
        });
    }
};
