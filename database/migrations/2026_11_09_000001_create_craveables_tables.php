<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('users', function(Blueprint $t){$t->increments('user_id');$t->string('name',120);$t->string('email',150)->unique();$t->string('phone',30)->nullable();$t->string('password',255);$t->enum('role',['customer','admin'])->default('customer');$t->timestamp('created_at')->useCurrent();});
  Schema::create('categories', function(Blueprint $t){$t->increments('category_id');$t->string('category_name',100)->unique();});
  Schema::create('products', function(Blueprint $t){$t->increments('product_id');$t->unsignedInteger('category_id');$t->string('name',150);$t->text('description')->nullable();$t->decimal('price',10,2);$t->string('image',255)->nullable();$t->timestamp('created_at')->useCurrent();$t->foreign('category_id')->references('category_id')->on('categories');});
  Schema::create('cart', function(Blueprint $t){$t->increments('cart_id');$t->unsignedInteger('user_id');$t->unsignedInteger('product_id');$t->integer('quantity')->default(1);$t->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();$t->foreign('product_id')->references('product_id')->on('products')->cascadeOnDelete();});
  Schema::create('orders', function(Blueprint $t){$t->increments('order_id');$t->unsignedInteger('user_id')->nullable();$t->string('customer_name',120);$t->string('phone',30);$t->text('address');$t->string('city',100)->nullable();$t->text('instructions')->nullable();$t->decimal('total',10,2)->default(0);$t->string('payment_method',40)->default('Cash on Delivery');$t->enum('status',['Pending','Confirmed','Preparing','Delivered','Cancelled'])->default('Pending');$t->timestamp('order_date')->useCurrent();$t->foreign('user_id')->references('user_id')->on('users')->nullOnDelete();});
  Schema::create('order_details', function(Blueprint $t){$t->increments('detail_id');$t->unsignedInteger('order_id');$t->unsignedInteger('product_id');$t->integer('quantity');$t->decimal('unit_price',10,2);$t->decimal('subtotal',10,2);$t->foreign('order_id')->references('order_id')->on('orders')->cascadeOnDelete();$t->foreign('product_id')->references('product_id')->on('products');});
  Schema::create('contact_messages', function(Blueprint $t){$t->increments('message_id');$t->string('name',120);$t->string('email',150);$t->string('subject',180);$t->text('message');$t->timestamp('created_at')->useCurrent();});
 }
 public function down(): void {
  Schema::dropIfExists('contact_messages');Schema::dropIfExists('order_details');Schema::dropIfExists('cart');Schema::dropIfExists('orders');Schema::dropIfExists('products');Schema::dropIfExists('categories');Schema::dropIfExists('users');
 }
};
