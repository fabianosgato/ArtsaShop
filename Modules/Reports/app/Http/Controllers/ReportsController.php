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
namespace Modules\Reports\Http\Controllers;

use Idea\Framework\Admin\AdminController;
use Idea\Framework\Repository\Reports\ReportOrderRepository;
use Idea\Framework\Repository\Sales\SalesOrderRepository;
use Illuminate\Http\Request;
use Modules\Reports\Services\ReportRegistry;

class ReportsController extends AdminController
{

    // Define se o sistema ira apresentar o botao de inserir
    public bool $buttonInsert = false;

    /**
     * Action de listagem de todos os pedidos.
     */
    /**
     * Página única de relatórios
     * @return \Illuminate\Contracts\View\View
     */
    public function index()
    {
        return view('reports::wsdadm.report-page');
    }

    /**
     * Exporta o relatório em CSV
     * @param string $code
     * @param \Illuminate\Http\Request $request
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function export(string $code, Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {

        $report = app(ReportRegistry::class)->get($code);

        abort_if(!$report, 404);

        $filters = $request->only(array_column($report->filters(), 'name'));
        $rows = $report->data($filters);
        $columns = $report->columns();

        return response()->streamDownload(function () use ($rows, $columns) {

            $out = fopen('php://output', 'w');

            // Cabeçalho
            fputcsv($out, array_values($columns), ';');

            foreach ($rows as $row) {
                fputcsv($out, array_map(fn($key) => $row[$key] ?? '', array_keys($columns)), ';');
            }

            fclose($out);

        }, "{$code}-" . now()->format('Ymd_His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);

    }

    public function orders()
    {
        return view('wsdadm.partials.grids', ['componentName' => 'reports::grids.report-order-grid']);
    }

    /**
     * Action de listagem de todos os Logs
     */
    public function logs()
    {
        return view('wsdadm.partials.grids', ['componentName' => 'reports::grids.report-log-grid']);
    }

    /**
     * Action de listagem de todos os Logs
     */
    public function fobCustom()
    {
        return view('wsdadm.partials.grids', ['componentName' => 'reports::grids.report-fob-custom-grid']);
    }

    /**
     * Action de listagem de todos os Logs
     */
    public function incorrectWeight()
    {
        return view('wsdadm.partials.grids', ['componentName' => 'reports::grids.report-incorrect-weight-grid']);
    }

    /**
     * Action de Visualização do Pedido que esta no log
     */
    public function orderReportView($id)
    {

        // Retorna as informacoes do pedido
        $order = SalesOrderRepository::getOrder($id)->first();

        return view('reports::orders.view', [
            'order' => $order->toArray(),
            'customer' => SalesOrderRepository::getOrderCustomer(
                orderId: $id
            )->first(),
            'billing' => SalesOrderRepository::getOrderAddress(
                orderId: $id,
                addressType: 'billing'
            )->first(),
            'shipping' => SalesOrderRepository::getOrderAddress(
                orderId: $id,
                addressType: 'shipping'
            )->first(),
            'products' => SalesOrderRepository::getOrderItens(
                orderId: $id
            )->get()->toArray(),
            'historics' => ReportOrderRepository::getData(
                orderId:$order->order_id
            )->get()->toArray()
        ]);

    }


}
