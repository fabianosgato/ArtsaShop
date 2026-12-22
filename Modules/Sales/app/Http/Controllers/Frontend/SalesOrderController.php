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
namespace Modules\Sales\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Idea\Framework\Repository\Sales\SalesOrderRepository;
use Idea\Framework\Repository\Sales\SalesOrdersTrackingRepository;
use Illuminate\Support\Facades\Auth;

class SalesOrderController extends Controller
{

    /**
     * Mostra detalhes de um pedido na conta do cliente
     * @param $id
     * @return \Illuminate\Contracts\View\View
     */
    public function index($id)
    {

        // Cliente autenticado (middleware auth.customer)
        $customer = Auth::guard('customer')->user();

        // Retorna apenas pedidos do próprio cliente
        $salesOrder = SalesOrderRepository::getOrdersByCustomerId(
            customerId: $customer->customer_id
        )->where(
            column: 'sales_orders.order_id',
            operator: '=',
            value: (int) $id
        )->first();

        // Pedido inexistente ou de outro cliente
        if (!$salesOrder) {
            abort(404);
        }

        // Tracking do pedido (quando existir)
        $salesOrderTracking = SalesOrdersTrackingRepository::getOrderTracking(
            $salesOrder->order_id
        );

        return view('sales::frontend.order-details', [
            'order' => $salesOrder,
            'tracking' => $salesOrderTracking->exists() ? $salesOrderTracking->first() : null,
        ]);

    }

}
