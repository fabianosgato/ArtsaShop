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
namespace Modules\Sales\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Idea\Framework\Repository\Sales\SalesOrderRepository;
use Idea\Framework\Repository\Sales\SalesOrderStatusRepository;
use Idea\Framework\Repository\Sales\SalesOrdersTrackingRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Modules\Sales\Concerns\OrdersApiResponse;
use Modules\Sales\Emails\SalesOrderTrackingMail;

class ApiSalesOrderController extends Controller
{

    use OrdersApiResponse;

    /**
     * Lista todos os pedidos
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request): JsonResponse
    {

        // Retorna os itens por página (limite de segurança)
        $perPage = min((int) $request->get('per_page', 250), 500);

        // Retorna os pedidos do sistema
        $salesOrder = SalesOrderRepository::getOrdersPagination($perPage);

        return response()->json(
            $this->paginatedResponse($salesOrder)
        );

    }

    /**
     * Exibe as informações de um pedido
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function details(Request $request): JsonResponse
    {

        $data = $request->validate([
            'orderId' => ['required', 'string', 'max:145'],
        ]);

        // Retorna o pedido pelo increment_id
        $order = SalesOrderRepository::getByIncrement($data['orderId'])->first();

        if (!$order) {
            return response()->json($this->resultError(), 404);
        }

        // Retorna as informações completas do pedido
        return response()->json(
            $this->resultSalesOrder(
                salesOrder: SalesOrderRepository::getOrder(
                    orderId: $order->order_id
                )->first()
            )
        );

    }

    /**
     * Atualiza o rastreio/status do pedido
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request): JsonResponse
    {

        $data = $request->validate([
            'orderId' => ['required', 'string', 'max:145'],
            'tracking' => ['required', 'array'],
            'tracking.tracking_number' => ['nullable', 'string', 'max:255'],
            'tracking.carrier_name' => ['nullable', 'string', 'max:255'],
            'tracking.carrier_url' => ['nullable', 'string', 'max:255'],
            'tracking.statusOrder' => ['nullable', 'integer'],
        ]);

        // Retorna o pedido
        $order = SalesOrderRepository::getByIncrement($data['orderId'])->first();

        if (!$order) {
            return response()->json($this->resultError(), 404);
        }

        $tracking = $data['tracking'];

        // Status inicial do pedido
        $orderStatus = $order->status_type;

        // Salva o rastreio do pedido
        $salesOrdersTracking = SalesOrdersTrackingRepository::saveOrUpdateTracking(
            orderId: $order->order_id,
            values: [
                'order_id' => $order->order_id,
                'tracking_code' => $tracking['tracking_number'] ?? '',
                'carrier' => $tracking['carrier_name'] ?? '',
                'method' => $tracking['carrier_name'] ?? '',
                'url' => $tracking['carrier_url'] ?? '',
            ]
        );

        if (!$salesOrdersTracking) {
            return response()->json($this->resultError(), 422);
        }

        // Status do pedido pelo código de rastreio
        $statusCode = match ((int) ($tracking['statusOrder'] ?? 0)) {
            20 => 'complete',
            17 => 'refunded',
            default => 'transit',
        };

        $statusOrder = SalesOrderStatusRepository::getByCode($statusCode);

        if (!$statusOrder) {
            return response()->json($this->resultError(), 422);
        }

        // Atualiza apenas o status (não sobrescreve frete/canal)
        SalesOrderRepository::updateOrder(
            orderId: $order->order_id,
            attributes: [
                'status_id' => $statusOrder->status_id,
                'status_type' => $statusOrder->status,
                'status_code' => $statusOrder->status,
                'status_label' => $statusOrder->label,
            ]
        );

        // Pedido estava aprovado: envia o e-mail de rastreio para o cliente
        if ($orderStatus === 'approved') {

            $customer = SalesOrderRepository::getOrderCustomer(
                orderId: $order->order_id
            )->first();

            if (!empty($customer?->customer_email)) {
                Mail::to($customer->customer_email)
                    ->send(new SalesOrderTrackingMail(
                        SalesOrderRepository::getOrder(
                            orderId: $order->order_id
                        )->first()
                    ));
            }

        }

        // Retorna o Pedido atualizado
        return response()->json(
            $this->resultSalesOrder(
                salesOrder: SalesOrderRepository::getOrder(
                    orderId: $order->order_id
                )->first()
            )
        );

    }

}
