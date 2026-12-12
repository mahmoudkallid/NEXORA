<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('floors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mall_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);
            $table->unsignedInteger('capacity')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->unique(['mall_id', 'name']);
        });

        Schema::table('stores', function (Blueprint $table) {
            // Nullable fields preserve existing stores without inventing floor assignments.
            $table->foreignId('floor_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('category', 30)->nullable();
            $table->string('unit', 100)->nullable();
            $table->boolean('pending_approval')->default(false);
            $table->unsignedInteger('version')->default(0);
            $table->unique(['floor_id', 'unit']);
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropForeign(['floor_id']);
            $table->dropUnique(['floor_id', 'unit']);
            $table->dropColumn(['floor_id', 'category', 'unit', 'pending_approval', 'version']);
        });
        Schema::dropIfExists('floors');
    }
};
