<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('handoff_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason', 1000)->nullable();
            $table->string('cancellation_actor_name', 100)->nullable();
            $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cancelled_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
        });
        Schema::create('order_cash_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->string('reference', 32)->unique();
            $table->foreignId('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->string('officer_name', 100);
            $table->string('receiver_name', 100);
            $table->decimal('amount', 16, 2);
            $table->string('currency', 3);
            $table->string('payment_method', 30)->default('cash_on_delivery');
            $table->timestamp('collected_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_cash_receipts');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by_user_id');
            $table->dropConstrainedForeignId('cancelled_by_admin_id');
            $table->dropColumn(['handoff_at', 'delivered_at', 'cancelled_at', 'cancellation_reason', 'cancellation_actor_name']);
        });
    }
};
