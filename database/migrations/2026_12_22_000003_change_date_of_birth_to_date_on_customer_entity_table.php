<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Converte datas no formato brasileiro (dd/mm/aaaa) para Y-m-d
        DB::table('customer_entity')
            ->whereNotNull('date_of_birth')
            ->whereRaw("date_of_birth REGEXP '^[0-9]{2}/[0-9]{2}/[0-9]{4}$'")
            ->update([
                'date_of_birth' => DB::raw("DATE_FORMAT(STR_TO_DATE(date_of_birth, '%d/%m/%Y'), '%Y-%m-%d')"),
            ]);

        // Valores inválidos viram null
        DB::table('customer_entity')
            ->whereNotNull('date_of_birth')
            ->whereRaw("STR_TO_DATE(date_of_birth, '%Y-%m-%d') IS NULL")
            ->update(['date_of_birth' => null]);

        Schema::table('customer_entity', function (Blueprint $table) {
            $table->date('date_of_birth')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customer_entity', function (Blueprint $table) {
            $table->string('date_of_birth', 45)->nullable()->change();
        });
    }
};
