<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TestingSeeder extends Seeder
{
    /**
     * Dados de referência para o banco de testes (sem dados de clientes)
     */
    public function run(): void
    {

        // Grupo padrão de usuários (FK de sys_users.group_id)
        DB::table('sys_group')->updateOrInsert(
            ['group_id' => 1],
            ['group_name' => 'Administradores', 'status' => 1]
        );

        // Entidades de avaliação (produto/marca)
        foreach (['product', 'brand'] as $entity) {
            DB::table('review_entity')->updateOrInsert(
                ['entity_code' => $entity],
                ['entity_code' => $entity]
            );
        }

        // Status do fluxo de pedidos
        $orderStatuses = [
            'pending' => 'Pendente',
            'pending_payment' => 'Pagamento Pendente',
            'approved' => 'Aprovado',
            'processing' => 'Em Processamento',
            'transit' => 'Pedido em Transporte',
            'complete' => 'Entregue',
            'canceled' => 'Cancelado',
            'refunded' => 'Reembolsado',
            'fraud' => 'Suspeita de fraude',
        ];

        foreach ($orderStatuses as $status => $label) {
            DB::table('sales_order_status')->updateOrInsert(
                ['status' => $status],
                ['label' => $label]
            );
        }

        // Status de produtos (o id 2 é o fallback do sistema)
        $productStatuses = [
            1 => ['status' => 'Em Estoque', 'status_key' => 'in-stock'],
            2 => ['status' => 'Aguardando Processamento', 'status_key' => 'pending'],
            3 => ['status' => 'Fora de Estoque', 'status_key' => 'out-of-stock'],
        ];

        foreach ($productStatuses as $id => $data) {
            DB::table('catalog_product_status')->updateOrInsert(
                ['status_id' => $id],
                $data
            );
        }
    }
}
