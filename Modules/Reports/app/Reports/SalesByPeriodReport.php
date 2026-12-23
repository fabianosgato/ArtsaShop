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
use Idea\Framework\Repository\Sales\SalesOrderRepository;
use Modules\Reports\Contracts\ReportInterface;

class SalesByPeriodReport implements ReportInterface
{

    public function code(): string
    {
        return 'sales_by_period';
    }

    public function title(): string
    {
        return 'Pedidos por Período';
    }

    public function description(): string
    {
        return 'Lista os pedidos criados no período informado.';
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
            'order_id' => 'ID',
            'increment_code' => 'Pedido',
            'created_at' => 'Data',
            'status' => 'Status',
            'customer' => 'Cliente',
            'payment' => 'Pagamento',
            'total' => 'Total',
        ];
    }

    public function data(array $filters): array
    {

        $start = Carbon::parse($filters['start_date'] ?? now()->subDays(30))->startOfDay();
        $end = Carbon::parse($filters['end_date'] ?? now())->endOfDay();

        return SalesOrderRepository::getData()
            ->whereBetween('sales_orders.created_at', [$start, $end])
            ->orderByDesc('sales_orders.created_at')
            ->limit(500)
            ->get()
            ->map(fn($order) => [
                'order_id' => $order->order_id,
                'increment_code' => $order->increment_code ?? $order->increment_id,
                'created_at' => $order->created_at?->format('d/m/Y H:i'),
                'status' => $order->label,
                'customer' => $order->customer_name,
                'payment' => $order->payment_method,
                'total' => 'R$ ' . number_format((float) $order->base_grand_total, 2, ',', '.'),
            ])
            ->all();

    }

}
