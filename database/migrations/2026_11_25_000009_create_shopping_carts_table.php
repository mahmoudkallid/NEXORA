<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopping_carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->char('visitor_key', 64)->nullable()->unique();
            $table->unsignedBigInteger('version')->default(0);
            $table->timestamps();
        });
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shopping_cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->char('selection_key', 64);
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['shopping_cart_id', 'selection_key']);
        });
        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shopping_cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['shopping_cart_id', 'product_id']);
        });
        Schema::create('shopping_imports', function (Blueprint $table) {
            $table->uuid('token')->primary();
            $table->foreignId('shopping_cart_id')->nullable()->constrained()->nullOnDelete();
            $table->char('payload_hash', 64);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopping_imports');
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('shopping_carts');
    }
};
