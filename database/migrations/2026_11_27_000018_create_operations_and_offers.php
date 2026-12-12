<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->foreignId('mall_id')->constrained()->restrictOnDelete();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->enum('type', ['percent', 'fixed']);
            $table->decimal('value', 12, 2);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->boolean('enabled')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedInteger('content_version')->default(1);
            $table->string('decision', 20)->nullable();
            $table->unsignedInteger('reviewed_version')->nullable();
            $table->boolean('requires_review')->default(false);
            $table->string('reason', 1000)->default('');
            $table->uuid('creation_token');
            $table->string('request_hash', 64);
            $table->timestamps();
            $table->unique(['store_id', 'creation_token']);
            $table->index(['product_id', 'enabled', 'ends_at']);
        });
        Schema::create('offer_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offer_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('content_version');
            $table->string('decision', 20);
            $table->string('reason', 1000)->default('');
            $table->foreignId('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_name', 100);
            $table->timestamps();
        });
        Schema::create('store_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->unique()->constrained()->restrictOnDelete();
            $table->string('contact', 160)->default('');
            $table->string('hours', 160)->default('');
            $table->enum('compact', ['yes', 'no'])->default('no');
            $table->string('logo_path')->nullable();
            $table->string('hero_path')->nullable();
            $table->timestamps();
        });
        Schema::create('platform_preferences', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('version')->default(1);
            $table->string('name', 80)->default('NEXORA');
            $table->string('contact', 180)->default('');
            $table->string('logo_path')->nullable();
            $table->enum('order', ['name', 'activity'])->default('name');
            $table->boolean('show_paused')->default(false);
            $table->boolean('alerts')->default(true);
            $table->timestamps();
        });
        Schema::table('orders', fn (Blueprint $table) => $table->decimal('discount_total', 16, 2)->default(0));
        Schema::table('sub_orders', fn (Blueprint $table) => $table->decimal('discount_total', 16, 2)->default(0));
        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('base_unit_price', 12, 2)->nullable();
            $table->string('offer_reference', 32)->nullable();
        });
        Schema::create('operation_events', function (Blueprint $table) {
            $table->id();
            $table->string('source_key', 160)->unique();
            $table->string('kind', 40);
            $table->json('context');
            $table->timestamps();
        });
        Schema::create('portal_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operation_event_id')->constrained()->restrictOnDelete();
            $table->string('recipient_type', 10);
            $table->unsignedBigInteger('recipient_id');
            $table->string('portal', 20);
            $table->string('ability', 64);
            $table->foreignId('mall_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('store_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('title', 140);
            $table->string('message', 250);
            $table->string('destination', 180);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unique(['operation_event_id', 'recipient_type', 'recipient_id', 'portal'], 'notice_recipient_unique');
            $table->index(['recipient_type', 'recipient_id', 'portal', 'id'], 'notice_recipient_feed');
        });
    }

    public function down(): void
    {
        foreach (['portal_notices', 'operation_events', 'platform_preferences', 'store_preferences', 'offer_reviews', 'offers'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('discount_total'));
        Schema::table('sub_orders', fn (Blueprint $table) => $table->dropColumn('discount_total'));
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn(['base_unit_price', 'offer_reference']));
    }
};
