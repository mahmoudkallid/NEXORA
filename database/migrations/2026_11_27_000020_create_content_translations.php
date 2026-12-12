<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_translations', function (Blueprint $table) {
            $table->id();
            $table->string('translatable_type', 100);
            $table->unsignedBigInteger('translatable_id');
            $table->string('field', 40);
            $table->string('locale', 5);
            $table->string('source_hash', 64);
            $table->text('value');
            $table->string('method', 20)->default('reviewed');
            $table->timestamps();
            $table->unique(['translatable_type', 'translatable_id', 'field', 'locale'], 'content_translation_unique');
        });
        foreach (['malls', 'stores', 'products', 'floors'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->unsignedInteger('translation_version')->default(0));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('content_translations');
        foreach (['malls', 'stores', 'products', 'floors'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('translation_version'));
        }
    }
};
