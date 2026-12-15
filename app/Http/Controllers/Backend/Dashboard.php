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
namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Idea\Framework\Repository\Customer\CustomerEntityRepository;
use Idea\Framework\Repository\Sales\SalesOrderItemRepository;
use Idea\Framework\Repository\Sales\SalesOrderRepository;
use Illuminate\Support\Facades\DB;

class Dashboard extends Controller
{
    public function index()
    {
        $now = Carbon::now('America/Sao_Paulo');

        // ==================== PERÍODOS ====================
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();
        $yesterdayStart = $now->copy()->subDay()->startOfDay();
        $yesterdayEnd = $now->copy()->subDay()->endOfDay();
        $weekStart = $now->copy()->startOfWeek();
        $monthStart = $now->copy()->startOfMonth();
        $last30DaysStart = $now->copy()->subDays(30)->startOfDay();
        $last7DaysStart = $now->copy()->subDays(7)->startOfDay();

        // ==================== KPIs PRINCIPAIS ====================

        // Pedidos de hoje
        $ordersToday = $this->getOrdersCount($todayStart, $todayEnd);
        $revenueToday = $this->getRevenue($todayStart, $todayEnd);

        // Pedidos de ontem (para comparação)
        $ordersYesterday = $this->getOrdersCount($yesterdayStart, $yesterdayEnd);
        $revenueYesterday = $this->getRevenue($yesterdayStart, $yesterdayEnd);

        // Últimos 7 dias
        $ordersWeek = $this->getOrdersCount($last7DaysStart, $now);
        $revenueWeek = $this->getRevenue($last7DaysStart, $now);

        // Últimos 30 dias
        $ordersMonth = $this->getOrdersCount($last30DaysStart, $now);
        $revenueMonth = $this->getRevenue($last30DaysStart, $now);

        // Ticket médio
        $avgTicketToday = $ordersToday > 0 ? $revenueToday / $ordersToday : 0;
        $avgTicketMonth = $ordersMonth > 0 ? $revenueMonth / $ordersMonth : 0;

        // ==================== STATUS DOS PEDIDOS ====================
        $statusDistribution = $this->getStatusDistribution($monthStart, $now);

        // ==================== PEDIDOS RECENTES (últimos 10) ====================
        $recentOrders = SalesOrderRepository::getData()
            ->orderBy('sales_orders.created_at', 'desc')
            ->limit(10)
            ->get();

        // ==================== TOP PRODUTOS (últimos 30 dias) ====================
        $topProducts = $this->getTopProducts($last30DaysStart, $now, 5);

        // ==================== PRODUTOS COM ESTOQUE BAIXO ====================
        $lowStockProducts = CatalogProductsRepository::getProducts()
            ->where('catalog_product.qty', '>', 0)
            ->where('catalog_product.qty', '<=', 10)
            ->where('catalog_product.status_id', '=', 1)
            ->orderBy('catalog_product.qty', 'asc')
            ->limit(10)
            ->get();

        // ==================== PRODUTOS SEM ESTOQUE ====================
        $outOfStockCount = CatalogProductsRepository::getProducts()
            ->where('catalog_product.qty', '<=', 0)
            ->where('catalog_product.status_id', '=', 1)
            ->count();

        // ==================== CLIENTES ====================
        $newCustomersToday = CustomerEntityRepository::getData()
            ->whereDate('created_at', $todayStart->toDateString())
            ->count();
        $newCustomersMonth = CustomerEntityRepository::getData()
            ->whereDate('created_at', '>=', $monthStart->toDateString())
            ->count();
        $totalCustomers = CustomerEntityRepository::getData()->count();

        // ==================== MÉTODOS DE PAGAMENTO ====================
        $paymentMethods = $this->getPaymentMethodsDistribution($monthStart, $now);

        // ==================== VENDAS POR DIA (últimos 7 dias) ====================
        $salesByDay = $this->getSalesByDay($last7DaysStart, $now);

        // ==================== VARIAÇÕES % ====================
        $ordersVariation = $ordersYesterday > 0
            ? round((($ordersToday - $ordersYesterday) / $ordersYesterday) * 100, 1)
            : ($ordersToday > 0 ? 100 : 0);

        $revenueVariation = $revenueYesterday > 0
            ? round((($revenueToday - $revenueYesterday) / $revenueYesterday) * 100, 1)
            : ($revenueToday > 0 ? 100 : 0);

        return view('wsdadm.dashboard', [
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
            'status_distribution' => $statusDistribution,

            // Pedidos recentes
            'recent_orders' => $recentOrders,

            // Top produtos
            'top_products' => $topProducts,

            // Estoque
            'low_stock_products' => $lowStockProducts,
            'out_of_stock_count' => $outOfStockCount,

            // Clientes
            'customers' => [
                'new_today' => $newCustomersToday,
                'new_month' => $newCustomersMonth,
                'total' => $totalCustomers,
            ],

            // Pagamentos
            'payment_methods' => $paymentMethods,

            // Gráfico vendas por dia
            'sales_by_day' => $salesByDay,

            // Período para exibição
            'period' => [
                'today_start' => $todayStart->format('d/m/Y H:i'),
                'today_end' => $todayEnd->format('d/m/Y H:i'),
                'week_start' => $weekStart->format('d/m/Y'),
                'month_start' => $monthStart->format('d/m/Y'),
            ],
        ]);
    }

    public function manual()
    {
        return view('wsdadm.manual');
    }

    // ==================== MÉTODOS AUXILIARES ====================

    private function getOrdersCount(Carbon $start, Carbon $end): int
    {
        return SalesOrderRepository::getData()
            ->whereBetween('sales_orders.created_at', [$start, $end])
            ->count();
    }

    private function getRevenue(Carbon $start, Carbon $end): float
    {
        $result = SalesOrderRepository::getData()
            ->whereBetween('sales_orders.created_at', [$start, $end])
            ->where('sales_order_status.is_enabled', '=', 1)
            ->sum('sales_orders.base_grand_total');

        return (float) $result;
    }

    private function getStatusDistribution(Carbon $start, Carbon $end): array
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

    private function getTopProducts(Carbon $start, Carbon $end, int $limit = 5): array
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
            ->whereBetween('sales_orders.created_at', [$start, $end])
            ->where('sales_order_status.is_enabled', '=', 1)
            ->join('sales_order_status', 'sales_order_status.status_id', '=', 'sales_orders.status_id')
            ->groupBy('sales_order_item.product_id', 'sales_order_item.product_sku', 'sales_order_item.product_name')
            ->orderBy('total_qty', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    private function getPaymentMethodsDistribution(Carbon $start, Carbon $end): array
    {
        return SalesOrderRepository::getData()
            ->select([
                'sales_orders.payment_method',
                'sales_orders.payment_description',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(sales_orders.base_grand_total) as revenue'),
            ])
            ->whereBetween('sales_orders.created_at', [$start, $end])
            ->where('sales_order_status.is_enabled', '=', 1)
            ->groupBy('sales_orders.payment_method', 'sales_orders.payment_description')
            ->orderBy('total', 'desc')
            ->get()
            ->toArray();
    }

    private function getSalesByDay(Carbon $start, Carbon $end): array
    {
        $results = SalesOrderRepository::getData()
            ->select([
                DB::raw('DATE(sales_orders.created_at) as date'),
                DB::raw('COUNT(*) as orders'),
                DB::raw('SUM(sales_orders.base_grand_total) as revenue'),
            ])
            ->whereBetween('sales_orders.created_at', [$start, $end])
            ->where('sales_order_status.is_enabled', '=', 1)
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
}
