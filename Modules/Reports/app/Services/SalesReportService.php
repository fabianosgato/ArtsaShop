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
namespace Modules\Reports\Services;

use Carbon\Carbon;
use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Idea\Framework\Repository\Customer\CustomerEntityRepository;
use Idea\Framework\Repository\Sales\SalesOrderItemRepository;
use Idea\Framework\Repository\Sales\SalesOrderRepository;
use Idea\Framework\Repository\Sales\SalesOrderStatusRepository;
use Illuminate\Support\Facades\DB;

class SalesReportService
{

    /**
     * Dados completos do Dashboard
     * @return array
     */
    public function dashboard(): array
    {

        $now = Carbon::now();

        // ==================== PERÍODOS ====================
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();
        $yesterdayStart = $now->copy()->subDay()->startOfDay();
        $yesterdayEnd = $now->copy()->subDay()->endOfDay();
        $monthStart = $now->copy()->startOfMonth();
        $last30DaysStart = $now->copy()->subDays(30)->startOfDay();
        $last7DaysStart = $now->copy()->subDays(7)->startOfDay();

        // ==================== KPIs PRINCIPAIS ====================
        $ordersToday = $this->getOrdersCount($todayStart, $todayEnd);
        $revenueToday = $this->getRevenue($todayStart, $todayEnd);
        $revenueOrdersToday = $this->getOrdersCount($todayStart, $todayEnd, SalesOrderStatusRepository::getRevenueStatusCodes());

        $ordersYesterday = $this->getOrdersCount($yesterdayStart, $yesterdayEnd);
        $revenueYesterday = $this->getRevenue($yesterdayStart, $yesterdayEnd);

        $ordersWeek = $this->getOrdersCount($last7DaysStart, $now);
        $revenueWeek = $this->getRevenue($last7DaysStart, $now);

        $ordersMonth = $this->getOrdersCount($last30DaysStart, $now);
        $revenueMonth = $this->getRevenue($last30DaysStart, $now);
        $revenueOrdersMonth = $this->getOrdersCount($last30DaysStart, $now, SalesOrderStatusRepository::getRevenueStatusCodes());

        // Ticket médio dos pedidos faturados
        $avgTicketToday = $revenueOrdersToday > 0 ? $revenueToday / $revenueOrdersToday : 0;
        $avgTicketMonth = $revenueOrdersMonth > 0 ? $revenueMonth / $revenueOrdersMonth : 0;

        // ==================== VARIAÇÕES % ====================
        $ordersVariation = $ordersYesterday > 0
            ? round((($ordersToday - $ordersYesterday) / $ordersYesterday) * 100, 1)
            : ($ordersToday > 0 ? 100 : 0);

        $revenueVariation = $revenueYesterday > 0
            ? round((($revenueToday - $revenueYesterday) / $revenueYesterday) * 100, 1)
            : ($revenueToday > 0 ? 100 : 0);

        return [

            // KPIs
            'kpis' => [
                'orders_today' => $ordersToday,
                'orders_yesterday' => $ordersYesterday,
                'orders_variation' => $ordersVariation,
                'revenue_today' => $revenueToday,
                'revenue_yesterday' => $revenueYesterday,
                'revenue_variation' => $revenueVariation,
                'avg_ticket_today' => $avgTicketToday,
                'avg_ticket_month' => $avgTicketMonth,
                'orders_week' => $ordersWeek,
                'revenue_week' => $revenueWeek,
                'orders_month' => $ordersMonth,
                'revenue_month' => $revenueMonth,
            ],

            // Distribuição de status
            'status_distribution' => $this->getStatusDistribution($monthStart, $now),

            // Pedidos recentes
            'recent_orders' => SalesOrderRepository::getData()
                ->orderBy('sales_orders.created_at', 'desc')
                ->limit(10)
                ->get(),

            // Top produtos
            'top_products' => $this->getTopProducts($last30DaysStart, $now, 5),

            // Estoque
            'low_stock_products' => $this->getLowStockProducts(),
            'out_of_stock_count' => $this->getOutOfStockCount(),

            // Clientes
            'customers' => $this->getCustomersSummary($monthStart, $todayStart),

            // Pagamentos
            'payment_methods' => $this->getPaymentMethodsDistribution($monthStart, $now),

            // Gráfico vendas por dia
            'sales_by_day' => $this->getSalesByDay($last7DaysStart, $now),

            // Período para exibição
            'period' => [
                'today_start' => $todayStart->format('d/m/Y H:i'),
                'today_end' => $todayEnd->format('d/m/Y H:i'),
                'week_start' => $last7DaysStart->format('d/m/Y'),
                'month_start' => $monthStart->format('d/m/Y'),
            ],
        ];

    }

    /**
     * Conta pedidos no período
     * @param \Carbon\Carbon $start
     * @param \Carbon\Carbon $end
     * @param array|null $statusCodes Status considerados (default: status de venda)
     * @return int
     */
    public function getOrdersCount(Carbon $start, Carbon $end, ?array $statusCodes = null): int
    {

        return SalesOrderRepository::getData()
            ->whereBetween('sales_orders.created_at', [$start, $end])
            ->whereIn('sales_order_status.status', $statusCodes ?? SalesOrderStatusRepository::getSaleStatusCodes())
            ->count();

    }

    /**
     * Soma o faturamento (status faturados) no período
     * @param \Carbon\Carbon $start
     * @param \Carbon\Carbon $end
     * @return float
     */
    public function getRevenue(Carbon $start, Carbon $end): float
    {

        $result = SalesOrderRepository::getData()
            ->whereBetween('sales_orders.created_at', [$start, $end])
            ->whereIn('sales_order_status.status', SalesOrderStatusRepository::getRevenueStatusCodes())
            ->sum('sales_orders.base_grand_total');

        return (float) $result;

    }

    /**
     * Distribuição de pedidos por status
     * @param \Carbon\Carbon $start
     * @param \Carbon\Carbon $end
     * @return array
     */
    public function getStatusDistribution(Carbon $start, Carbon $end): array
    {

        return SalesOrderRepository::getData()
            ->select([
                'sales_order_status.status',
                'sales_order_status.label',
                'sales_order_status.color',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(sales_orders.base_grand_total) as revenue'),
            ])
            ->whereBetween('sales_orders.created_at', [$start, $end])
            ->groupBy('sales_order_status.status_id', 'sales_order_status.status', 'sales_order_status.label', 'sales_order_status.color')
            ->orderBy('total', 'desc')
            ->get()
            ->toArray();

    }

    /**
     * Top produtos vendidos no período
     * @param \Carbon\Carbon $start
     * @param \Carbon\Carbon $end
     * @param int $limit
     * @return array
     */
    public function getTopProducts(Carbon $start, Carbon $end, int $limit = 5): array
    {

        return SalesOrderItemRepository::getData()
            ->select([
                'sales_order_item.product_id',
                'sales_order_item.product_sku',
                'sales_order_item.product_name',
                DB::raw('SUM(sales_order_item.qty_ordered) as total_qty'),
                DB::raw('SUM(sales_order_item.row_total) as total_revenue'),
                DB::raw('COUNT(DISTINCT sales_order_item.order_id) as orders_count'),
            ])
            ->join('sales_orders', 'sales_orders.order_id', '=', 'sales_order_item.order_id')
            ->join('sales_order_status', 'sales_order_status.status_id', '=', 'sales_orders.status_id')
            ->whereBetween('sales_orders.created_at', [$start, $end])
            ->whereIn('sales_order_status.status', SalesOrderStatusRepository::getSaleStatusCodes())
            ->groupBy('sales_order_item.product_id', 'sales_order_item.product_sku', 'sales_order_item.product_name')
            ->orderBy('total_qty', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();

    }

    /**
     * Distribuição de pedidos por método de pagamento
     * @param \Carbon\Carbon $start
     * @param \Carbon\Carbon $end
     * @return array
     */
    public function getPaymentMethodsDistribution(Carbon $start, Carbon $end): array
    {

        return SalesOrderRepository::getData()
            ->select([
                'sales_orders.payment_method',
                'sales_orders.payment_description',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(sales_orders.base_grand_total) as revenue'),
            ])
            ->whereBetween('sales_orders.created_at', [$start, $end])
            ->whereIn('sales_order_status.status', SalesOrderStatusRepository::getSaleStatusCodes())
            ->groupBy('sales_orders.payment_method', 'sales_orders.payment_description')
            ->orderBy('total', 'desc')
            ->get()
            ->toArray();

    }

    /**
     * Vendas por dia no período (preenche dias sem vendas)
     * @param \Carbon\Carbon $start
     * @param \Carbon\Carbon $end
     * @return array
     */
    public function getSalesByDay(Carbon $start, Carbon $end): array
    {

        $results = SalesOrderRepository::getData()
            ->select([
                DB::raw('DATE(sales_orders.created_at) as date'),
                DB::raw('COUNT(*) as orders'),
                DB::raw('SUM(sales_orders.base_grand_total) as revenue'),
            ])
            ->whereBetween('sales_orders.created_at', [$start, $end])
            ->whereIn('sales_order_status.status', SalesOrderStatusRepository::getSaleStatusCodes())
            ->groupBy(DB::raw('DATE(sales_orders.created_at)'))
            ->orderBy('date', 'asc')
            ->get()
            ->keyBy('date')
            ->toArray();

        // Preencher dias sem vendas
        $data = [];
        $current = $start->copy()->startOfDay();

        while ($current <= $end->copy()->endOfDay()) {
            $dateKey = $current->format('Y-m-d');
            $data[$dateKey] = $results[$dateKey] ?? [
                'date' => $dateKey,
                'orders' => 0,
                'revenue' => 0,
            ];
            $current->addDay();
        }

        return array_values($data);

    }

    /**
     * Produtos com estoque baixo
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getLowStockProducts(int $limit = 10)
    {
        return CatalogProductsRepository::getProducts()
            ->where('catalog_product.qty', '>', 0)
            ->where('catalog_product.qty', '<=', 10)
            ->where('catalog_product.status_id', '=', 1)
            ->orderBy('catalog_product.qty', 'asc')
            ->limit($limit)
            ->get();
    }

    /**
     * Produtos sem estoque
     * @return int
     */
    public function getOutOfStockCount(): int
    {
        return CatalogProductsRepository::getProducts()
            ->where('catalog_product.qty', '<=', 0)
            ->where('catalog_product.status_id', '=', 1)
            ->count();
    }

    /**
     * Resumo de clientes
     * @param \Carbon\Carbon $monthStart
     * @param \Carbon\Carbon $todayStart
     * @return array
     */
    public function getCustomersSummary(Carbon $monthStart, Carbon $todayStart): array
    {
        return [
            'new_today' => CustomerEntityRepository::getData()
                ->whereDate('created_at', $todayStart->toDateString())
                ->count(),
            'new_month' => CustomerEntityRepository::getData()
                ->whereDate('created_at', '>=', $monthStart->toDateString())
                ->count(),
            'total' => CustomerEntityRepository::getData()->count(),
        ];
    }

}
