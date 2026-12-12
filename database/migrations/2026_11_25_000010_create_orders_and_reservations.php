<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('malls', function (Blueprint $table) {
            $table->decimal('delivery_fee', 10, 2)->nullable();
        });
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('reserved_stock')->default(0);
        });
        Schema::table('product_variants', function (Blueprint $table) {
            $table->unsignedBigInteger('reserved_stock')->default(0);
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->uuid('checkout_token');
            $table->char('request_hash', 64);
            $table->string('currency', 3)->default('USD');
            $table->string('method', 20);
            $table->string('payment_method', 30);
            $table->string('payment_status', 20)->default('unpaid');
            $table->unsignedTinyInteger('status')->default(0);
            $table->unsignedBigInteger('version')->default(1);
            $table->string('customer_name', 100);
            $table->string('customer_phone', 25);
            $table->string('customer_city', 100);
            $table->string('customer_area', 100);
            $table->string('customer_address', 300)->nullable();
            $table->text('notes')->nullable();
            $table->decimal('items_total', 16, 2);
            $table->decimal('delivery_fee', 16, 2);
            $table->decimal('total', 16, 2);
            $table->timestamps();
            $table->unique(['user_id', 'checkout_token']);
        });
        Schema::create('sub_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('mall_id')->constrained()->restrictOnDelete();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->string('reference', 40)->unique();
            $table->string('mall_name', 100);
            $table->string('store_name', 100);
            $table->string('floor_name', 100)->nullable();
            $table->string('unit', 100)->nullable();
            $table->unsignedTinyInteger('status')->default(0);
            $table->unsignedBigInteger('version')->default(1);
            $table->decimal('items_total', 16, 2);
            $table->timestamp('preparing_at')->nullable();
            $table->timestamp('prepared_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'store_id']);
        });
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('category', 60);
            $table->string('color_key', 50)->nullable();
            $table->string('color_name', 50)->nullable();
            $table->string('size', 50)->nullable();
            $table->string('image_path')->nullable();
            $table->string('image_category', 30);
            $table->decimal('unit_price', 12, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 16, 2);
            $table->string('reservation_status', 20)->default('held');
            $table->timestamps();
        });
        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('sub_order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 30);
            $table->unsignedTinyInteger('from_status')->nullable();
            $table->unsignedTinyInteger('to_status');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_events');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('sub_orders');
        Schema::dropIfExists('orders');
        Schema::table('product_variants', fn (Blueprint $table) => $table->dropColumn('reserved_stock'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('reserved_stock'));
        Schema::table('malls', fn (Blueprint $table) => $table->dropColumn('delivery_fee'));
    }
};
