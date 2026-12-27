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
        Schema::table('catalog_product', function (Blueprint $table) {
            $table->integer('parent_id')
                ->nullable()
                ->index('fk_product_parent_idx')
                ->comment('ID do produto pai (produtos configuráveis)')
                ->after('product_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('catalog_product', function (Blueprint $table) {
            $table->dropIndex('fk_product_parent_idx');
            $table->dropColumn('parent_id');
        });
    }
};
