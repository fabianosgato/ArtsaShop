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

class SalesOverviewReport implements ReportInterface
{

    public function code(): string
    {
        return 'sales_overview';
    }

    public function title(): string
    {
        return 'Visão Geral de Vendas';
    }

    public function description(): string
    {
        return 'Resumo de pedidos e faturamento no período.';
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
            'metric' => 'Métrica',
            'value' => 'Valor',
        ];
    }

    public function data(array $filters): array
    {

        $start = Carbon::parse($filters['start_date'] ?? now()->subDays(30))->startOfDay();
        $end = Carbon::parse($filters['end_date'] ?? now())->endOfDay();

        $service = app(SalesReportService::class);

        $orders = $service->getOrdersCount($start, $end);
        $revenue = $service->getRevenue($start, $end);
        $revenueOrders = $service->getOrdersCount($start, $end, \Idea\Framework\Repository\Sales\SalesOrderStatusRepository::getRevenueStatusCodes());

        return [
            ['metric' => 'Pedidos considerados', 'value' => number_format($orders, 0, ',', '.')],
            ['metric' => 'Faturamento', 'value' => 'R$ ' . number_format($revenue, 2, ',', '.')],
            ['metric' => 'Pedidos faturados', 'value' => number_format($revenueOrders, 0, ',', '.')],
            ['metric' => 'Ticket médio', 'value' => 'R$ ' . number_format($revenueOrders > 0 ? $revenue / $revenueOrders : 0, 2, ',', '.')],
        ];

    }

}
