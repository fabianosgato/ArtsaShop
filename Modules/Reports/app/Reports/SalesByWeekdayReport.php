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

class SalesByWeekdayReport implements ReportInterface
{

    public function code(): string
    {
        return 'sales_by_weekday';
    }

    public function title(): string
    {
        return 'Vendas por Dia da Semana';
    }

    public function description(): string
    {
        return 'Pedidos e faturamento agrupados pelo dia da semana.';
    }

    public function filters(): array
    {
        return [
            ['name' => 'start_date', 'label' => 'Data inicial', 'type' => 'date', 'default' => now()->subDays(90)->toDateString()],
            ['name' => 'end_date', 'label' => 'Data final', 'type' => 'date', 'default' => now()->toDateString()],
        ];
    }

    public function columns(): array
    {
        return [
            'weekday' => 'Dia da semana',
            'orders' => 'Pedidos',
            'revenue' => 'Faturamento',
        ];
    }

    public function data(array $filters): array
    {

        $start = Carbon::parse($filters['start_date'] ?? now()->subDays(90))->startOfDay();
        $end = Carbon::parse($filters['end_date'] ?? now())->endOfDay();

        // DAYOFWEEK: 1 = Domingo ... 7 = Sábado
        $names = [
            1 => 'Domingo',
            2 => 'Segunda-feira',
            3 => 'Terça-feira',
            4 => 'Quarta-feira',
            5 => 'Quinta-feira',
            6 => 'Sexta-feira',
            7 => 'Sábado',
        ];

        $rows = DB::table('sales_orders')
            ->join('sales_order_status', 'sales_order_status.status_id', '=', 'sales_orders.status_id')
            ->whereBetween('sales_orders.created_at', [$start, $end])
            ->whereIn('sales_order_status.status', SalesOrderStatusRepository::getSaleStatusCodes())
            ->groupBy(DB::raw('DAYOFWEEK(sales_orders.created_at)'))
            ->orderBy(DB::raw('DAYOFWEEK(sales_orders.created_at)'))
            ->get([
                DB::raw('DAYOFWEEK(sales_orders.created_at) as weekday'),
                DB::raw('COUNT(*) as orders'),
                DB::raw('SUM(sales_orders.base_grand_total) as revenue'),
            ]);

        return $rows->map(fn($row) => [
            'weekday' => $names[(int) $row->weekday] ?? $row->weekday,
            'orders' => (int) $row->orders,
            'revenue' => 'R$ ' . number_format((float) $row->revenue, 2, ',', '.'),
        ])->all();

    }

}
