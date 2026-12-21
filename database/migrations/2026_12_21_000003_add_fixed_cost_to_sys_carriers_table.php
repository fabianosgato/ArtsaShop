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
        Schema::table('sys_carriers', function (Blueprint $table) {
            $table->decimal('fixed_cost', 12, 2)
                ->nullable()
                ->default(0)
                ->after('highest_cost_kg')
                ->comment('Valor fixo do frete (pricing_type FIXED)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sys_carriers', function (Blueprint $table) {
            $table->dropColumn('fixed_cost');
        });
    }
};
