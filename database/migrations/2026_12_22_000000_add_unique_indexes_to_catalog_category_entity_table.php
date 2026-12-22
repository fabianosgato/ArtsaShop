<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Evita caminhos/slugs duplicados na árvore de categorias
        Schema::table('catalog_category_entity', function (Blueprint $table) {
            $table->unique('category_path', 'UNQ_CATALOG_CATEGORY_PATH');
            $table->unique('slug_key', 'UNQ_CATALOG_CATEGORY_SLUG');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('catalog_category_entity', function (Blueprint $table) {
            $table->dropUnique('UNQ_CATALOG_CATEGORY_PATH');
            $table->dropUnique('UNQ_CATALOG_CATEGORY_SLUG');
        });
    }
};
