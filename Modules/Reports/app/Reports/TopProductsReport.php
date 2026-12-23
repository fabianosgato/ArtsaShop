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
use Modules\Reports\Contracts\ReportInterface;
use Modules\Reports\Services\SalesReportService;

class TopProductsReport implements ReportInterface
{

    public function code(): string
    {
        return 'top_products';
    }

    public function title(): string
    {
        return 'Produtos Mais Vendidos';
    }

    public function description(): string
    {
        return 'Produtos com maior quantidade vendida no período.';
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
            'product_sku' => 'SKU',
            'product_name' => 'Produto',
            'total_qty' => 'Qtd vendida',
            'orders_count' => 'Pedidos',
            'total_revenue' => 'Receita',
        ];
    }

    public function data(array $filters): array
    {

        $start = Carbon::parse($filters['start_date'] ?? now()->subDays(30))->startOfDay();
        $end = Carbon::parse($filters['end_date'] ?? now())->endOfDay();

        $rows = app(SalesReportService::class)->getTopProducts($start, $end, 100);

        return array_map(fn(array $row) => [
            'product_sku' => $row['product_sku'],
            'product_name' => $row['product_name'],
            'total_qty' => (int) $row['total_qty'],
            'orders_count' => (int) $row['orders_count'],
            'total_revenue' => 'R$ ' . number_format((float) $row['total_revenue'], 2, ',', '.'),
        ], $rows);

    }

}
