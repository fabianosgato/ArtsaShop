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
        Schema::table('sys_carriers', function (Blueprint $table) {
            $table->string('method_code', 50)
                ->nullable()
                ->after('carrier_name')
                ->comment('Código do método de entrega (fixed, free, weight)');

            $table->string('title')
                ->nullable()
                ->after('method_code')
                ->comment('Título exibido no site');

            $table->enum('charge_type', ['order', 'item'])
                ->default('order')
                ->after('fixed_cost')
                ->comment('Cobrança por pedido ou por item');

            $table->decimal('min_subtotal', 12, 4)
                ->nullable()
                ->after('charge_type')
                ->comment('Valor mínimo do pedido para a entrega');

            $table->text('error_message')
                ->nullable()
                ->after('min_subtotal')
                ->comment('Mensagem exibida quando a entrega não está disponível');

            $table->integer('sort_order')
                ->default(0)
                ->after('error_message')
                ->comment('Ordem de exibição');
        });

        // Backfill dos métodos das transportadoras já cadastradas
        DB::table('sys_carriers')->where('carrier_name', 'Valor Fixo')->update(['method_code' => 'fixed']);
        DB::table('sys_carriers')->where('carrier_name', 'Entrega Grátis')->update(['method_code' => 'free']);
        DB::table('sys_carriers')->where('carrier_name', 'Correios')->update(['method_code' => 'weight']);

        // Qualquer outra transportadora recebe um código baseado no ID
        foreach (DB::table('sys_carriers')->whereNull('method_code')->get(['carrier_id']) as $carrier) {
            DB::table('sys_carriers')
                ->where('carrier_id', $carrier->carrier_id)
                ->update(['method_code' => 'carrier-' . $carrier->carrier_id]);
        }

        // Título padrão = nome da transportadora
        DB::statement('UPDATE sys_carriers SET title = carrier_name WHERE title IS NULL');

        // Método obrigatório e indexado (não é único: vários serviços podem usar a mesma estratégia)
        DB::statement('ALTER TABLE sys_carriers MODIFY method_code VARCHAR(50) NOT NULL');

        Schema::table('sys_carriers', function (Blueprint $table) {
            $table->index('method_code', 'IDX_SYS_CARRIERS_METHOD_CODE');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sys_carriers', function (Blueprint $table) {
            $table->dropIndex('IDX_SYS_CARRIERS_METHOD_CODE');
            $table->dropColumn([
                'method_code',
                'title',
                'charge_type',
                'min_subtotal',
                'error_message',
                'sort_order',
            ]);
        });
    }
};
