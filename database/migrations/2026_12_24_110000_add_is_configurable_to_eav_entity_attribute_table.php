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
        Schema::table('eav_entity_attribute', function (Blueprint $table) {
            $table->tinyInteger('is_configurable')
                ->default(0)
                ->comment('Indica se o atributo pode ser usado para criar produtos configuráveis (apenas tipo select)')
                ->after('is_required');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('eav_entity_attribute', function (Blueprint $table) {
            $table->dropColumn('is_configurable');
        });
    }
};
