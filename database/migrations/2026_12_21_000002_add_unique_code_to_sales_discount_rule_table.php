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
        // Normaliza códigos duplicados antes de criar o índice único.
        // Mantém a regra mais antiga (menor rule_id) e renomeia/desativa as demais,
        // preservando histórico (pedidos/quotes podem referenciar os IDs).
        $duplicates = DB::table('sales_discount_rule')
            ->select('code')
            ->groupBy('code')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('code');

        foreach ($duplicates as $code) {

            $ruleIds = DB::table('sales_discount_rule')
                ->where('code', '=', $code)
                ->orderBy('rule_id')
                ->pluck('rule_id');

            foreach ($ruleIds->slice(1) as $ruleId) {

                DB::table('sales_discount_rule')
                    ->where('rule_id', '=', $ruleId)
                    ->update([
                        'code' => $code . '-DUP-' . $ruleId,
                        'is_active' => false,
                    ]);

            }

        }

        // Código da regra/cupom deve ser único
        Schema::table('sales_discount_rule', function (Blueprint $table) {
            $table->unique('code', 'UNQ_SALES_DISCOUNT_RULE_CODE');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_discount_rule', function (Blueprint $table) {
            $table->dropUnique('UNQ_SALES_DISCOUNT_RULE_CODE');
        });
    }
};
