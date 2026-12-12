<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('malls', fn (Blueprint $table) => $table->unsignedInteger('finance_version')->default(1));
        Schema::table('stores', fn (Blueprint $table) => $table->unsignedInteger('wallet_version')->default(1));
        Schema::table('sub_orders', function (Blueprint $table) {
            $table->unsignedSmallInteger('commission_basis_points')->nullable();
            $table->string('commission_source', 80)->nullable();
            $table->timestamp('commission_captured_at')->nullable();
        });
        Schema::create('mall_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mall_id')->unique()->constrained()->restrictOnDelete();
            $table->string('contact', 180)->default('');
            $table->unsignedInteger('low_stock')->default(3);
            $table->boolean('review_offers')->default(false);
            $table->boolean('show_alerts')->default(true);
            $table->timestamps();
        });
        Schema::create('commission_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mall_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('basis_points');
            $table->timestamp('effective_at');
            $table->foreignId('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_name', 100);
            $table->timestamps();
            $table->index(['mall_id', 'effective_at']);
        });
        Schema::create('store_contracts', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->foreignId('mall_id')->constrained()->restrictOnDelete();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('renewed_from_id')->nullable()->constrained('store_contracts')->restrictOnDelete();
            $table->uuid('creation_token');
            $table->string('request_hash', 64);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->unique(['mall_id', 'creation_token']);
        });
        Schema::create('contract_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_contract_id')->constrained()->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->unsignedSmallInteger('basis_points');
            $table->boolean('paused')->default(false);
            $table->string('action', 20);
            $table->string('note', 1500)->default('');
            $table->timestamp('effective_at');
            $table->foreignId('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_name', 100);
            $table->timestamps();
        });
        Schema::create('vendor_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('mall_id')->constrained()->restrictOnDelete();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_cash_receipt_id')->constrained()->restrictOnDelete();
            $table->decimal('gross', 16, 2);
            $table->unsignedSmallInteger('basis_points');
            $table->decimal('commission', 16, 2);
            $table->decimal('net', 16, 2);
            $table->string('currency', 3);
            $table->string('rate_source', 80);
            $table->timestamp('earned_at');
            $table->timestamps();
            $table->index(['store_id', 'earned_at']);
        });
        Schema::create('vendor_payouts', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->uuid('token');
            $table->string('request_hash', 64);
            $table->foreignId('mall_id')->constrained()->restrictOnDelete();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_name', 100);
            $table->decimal('amount', 16, 2);
            $table->string('currency', 3);
            $table->string('receiver_name', 100);
            $table->string('payment_reference', 80);
            $table->timestamp('paid_at');
            $table->timestamps();
            $table->unique(['mall_id', 'token']);
            $table->unique(['mall_id', 'payment_reference']);
            $table->index(['store_id', 'paid_at']);
        });
    }

    public function down(): void
    {
        foreach (['vendor_payouts', 'vendor_earnings', 'contract_revisions', 'store_contracts', 'commission_rates', 'mall_preferences'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('sub_orders', fn (Blueprint $table) => $table->dropColumn(['commission_basis_points', 'commission_source', 'commission_captured_at']));
        Schema::table('stores', fn (Blueprint $table) => $table->dropColumn('wallet_version'));
        Schema::table('malls', fn (Blueprint $table) => $table->dropColumn('finance_version'));
    }
};
