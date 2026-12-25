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
            $table->string('product_type', 20)
                ->default('simple')
                ->comment('Tipo do produto: simple ou configurable')
                ->after('status_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('catalog_product', function (Blueprint $table) {
            $table->dropColumn('product_type');
        });
    }
};
