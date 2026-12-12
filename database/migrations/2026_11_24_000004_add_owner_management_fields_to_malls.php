<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('malls', function (Blueprint $table) {
            $table->string('cover')->default('mall-hero.jpg');
            $table->string('cover_path')->nullable();
            $table->unsignedInteger('version')->default(0);
            $table->unique(['name', 'city']);
        });
    }

    public function down(): void
    {
        Schema::table('malls', function (Blueprint $table) {
            $table->dropUnique(['name', 'city']);
            $table->dropColumn(['cover', 'cover_path', 'version']);
        });
    }
};
