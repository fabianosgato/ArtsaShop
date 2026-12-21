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
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->integer('discount_rule_id')
                ->nullable()
                ->after('base_discount_amount')
                ->comment('ID da regra/cupom de desconto aplicada no pedido');

            $table->index('discount_rule_id', 'idx_orders_discount_rule');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_discount_rule');
            $table->dropColumn('discount_rule_id');
        });
    }
};
