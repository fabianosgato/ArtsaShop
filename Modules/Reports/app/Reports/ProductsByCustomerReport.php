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

class ProductsByCustomerReport implements ReportInterface
{

    public function code(): string
    {
        return 'products_by_customer';
    }

    public function title(): string
    {
        return 'Produtos por Cliente';
    }

    public function description(): string
    {
        return 'Produtos comprados por cada cliente no período.';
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
            'customer' => 'Cliente',
            'product_sku' => 'SKU',
            'product_name' => 'Produto',
            'total_qty' => 'Qtd',
            'total_value' => 'Total',
        ];
    }

    public function data(array $filters): array
    {

        $start = Carbon::parse($filters['start_date'] ?? now()->subDays(30))->startOfDay();
        $end = Carbon::parse($filters['end_date'] ?? now())->endOfDay();

        return DB::table('sales_order_item')
            ->join('sales_orders', 'sales_orders.order_id', '=', 'sales_order_item.order_id')
            ->join('sales_order_status', 'sales_order_status.status_id', '=', 'sales_orders.status_id')
            ->join('sales_order_customer', 'sales_order_customer.order_id', '=', 'sales_orders.order_id')
            ->join('customer_entity', 'customer_entity.customer_id', '=', 'sales_order_customer.customer_id')
            ->whereBetween('sales_orders.created_at', [$start, $end])
            ->whereIn('sales_order_status.status', SalesOrderStatusRepository::getSaleStatusCodes())
            ->groupBy(
                'customer_entity.customer_id',
                'customer_entity.customer_name',
                'sales_order_item.product_sku',
                'sales_order_item.product_name'
            )
            ->orderByDesc(DB::raw('SUM(sales_order_item.qty_ordered)'))
            ->limit(500)
            ->get([
                'customer_entity.customer_name as customer',
                'sales_order_item.product_sku',
                'sales_order_item.product_name',
                DB::raw('SUM(sales_order_item.qty_ordered) as total_qty'),
                DB::raw('SUM(sales_order_item.row_total) as total_value'),
            ])
            ->map(fn($row) => [
                'customer' => $row->customer,
                'product_sku' => $row->product_sku,
                'product_name' => $row->product_name,
                'total_qty' => (int) $row->total_qty,
                'total_value' => 'R$ ' . number_format((float) $row->total_value, 2, ',', '.'),
            ])
            ->all();

    }

}
