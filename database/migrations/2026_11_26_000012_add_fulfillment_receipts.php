<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sub_orders', function (Blueprint $table) {
            $table->text('collection_nonce')->nullable();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('assembled_at')->nullable();
        });
        Schema::table('order_events', function (Blueprint $table) {
            $table->foreignId('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_name', 100)->nullable();
        });
        Schema::create('fulfillment_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->string('officer_name', 100);
            $table->string('method', 20)->default('qr');
            $table->timestamp('received_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fulfillment_receipts');
        Schema::table('order_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admin_id');
            $table->dropColumn('actor_name');
        });
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('assembled_at'));
        Schema::table('sub_orders', fn (Blueprint $table) => $table->dropColumn('collection_nonce'));
    }
};
