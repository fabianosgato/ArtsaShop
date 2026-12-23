<?php
/**
 * Fabiano Gato
 *
 * NOTICE OF LICENSE
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 *
 * É concedida permissão, gratuitamente, a qualquer pessoa que obtenha uma cópia
 * deste software e arquivos de documentação associados
 *
 *****************************************************
 *
 * @copyright    Copyright (c) Fabiano Gato
 * @author       Fabiano Gato <fabianogattoti@gmail.com>
 *
 */
namespace Modules\Reports\Reports;

use Carbon\Carbon;
use Idea\Framework\Repository\Sales\SalesOrderStatusRepository;
use Illuminate\Support\Facades\DB;
use Modules\Reports\Contracts\ReportInterface;

class SalesByRegionReport implements ReportInterface
{

    public function code(): string
    {
        return 'sales_by_region';
    }

    public function title(): string
    {
        return 'Vendas por Estado (UF)';
    }

    public function description(): string
    {
        return 'Pedidos e faturamento agrupados pelo estado do endereço de cobrança.';
    }

    public function filters(): array
    {
        return [
            ['name' => 'start_date', 'label' => 'Data inicial', 'type' => 'date', 'default' => now()->subDays(30)->toDateString()],
            ['name' => 'end_date', 'label' => 'Data final', 'type' => 'date', 'default' => now()->toDateString()],
        ];
    }

    public function columns(): array
    {
        return [
            'region' => 'UF',
            'orders' => 'Pedidos',
            'revenue' => 'Faturamento',
        ];
    }

    public function data(array $filters): array
    {

        $start = Carbon::parse($filters['start_date'] ?? now()->subDays(30))->startOfDay();
        $end = Carbon::parse($filters['end_date'] ?? now())->endOfDay();

        return DB::table('sales_order_address')
            ->join('sales_orders', 'sales_orders.order_id', '=', 'sales_order_address.order_id')
            ->join('sales_order_status', 'sales_order_status.status_id', '=', 'sales_orders.status_id')
            ->whereBetween('sales_orders.created_at', [$start, $end])
            ->whereIn('sales_order_status.status', SalesOrderStatusRepository::getSaleStatusCodes())
            ->where('sales_order_address.address_type', '=', 'billing')
            ->groupBy('sales_order_address.region')
            ->orderByDesc(DB::raw('COUNT(*)'))
            ->get([
                DB::raw("COALESCE(NULLIF(sales_order_address.region, ''), 'Não informado') as region"),
                DB::raw('COUNT(*) as orders'),
                DB::raw('SUM(sales_orders.base_grand_total) as revenue'),
            ])
            ->map(fn($row) => [
                'region' => $row->region,
                'orders' => (int) $row->orders,
                'revenue' => 'R$ ' . number_format((float) $row->revenue, 2, ',', '.'),
            ])
            ->all();

    }

}
