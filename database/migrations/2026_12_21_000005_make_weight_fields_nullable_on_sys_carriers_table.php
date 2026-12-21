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
        // Campos de peso só se aplicam às transportadoras por peso (Correios)
        Schema::table('sys_carriers', function (Blueprint $table) {
            $table->string('pricing_type', 20)->nullable()->change();
            $table->integer('multiplier')->default(1)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sys_carriers', function (Blueprint $table) {
            $table->string('pricing_type', 20)->nullable(false)->change();
            $table->integer('multiplier')->default(null)->change();
        });
    }
};
