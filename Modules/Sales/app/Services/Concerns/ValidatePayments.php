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
namespace Modules\Sales\Services\Concerns;

use App\Models\SalesOrder;
use App\Models\SalesOrderPayment;
use Idea\Framework\Repository\Sales\SalesOrderPaymentRepository;
use Idea\Framework\Repository\Sales\SalesOrderRepository;
use Idea\Framework\Repository\Sales\SalesOrderStatusRepository;
use Illuminate\Support\Facades\Log;
use Modules\Payments\Facade\PaymentFacade;

trait ValidatePayments
{

    /**
     * Descrição amigável do método de pagamento
     * @param string|null $paymentMethod
     * @return string
     */
    public function paymentDescription(?string $paymentMethod): string
    {

        return match ($paymentMethod) {
            'boleto' => 'Boleto Bancário',
            'credit_card' => 'Cartão de Crédito',
            'debit_card' => 'Cartão de Débito',
            'pix' => 'Pix',
            default => 'Pagamento',
        };

    }

    /**
     * Metodo responsavel por validar os Pagamentos
     * @param \App\Models\SalesOrder $salesOrder
     * @param \App\Models\SalesOrderPayment $salesOrderPayment
     * @param array $payload
     * @return \App\Models\SalesOrder|null
     */
    public function validatePayment(
        SalesOrder $salesOrder,
        SalesOrderPayment $salesOrderPayment,
        array $payload = []
    ): ?SalesOrder
    {

        // Status padrão: pagamento não processado
        $statusCode = 'canceled';
        $paymentInformation = null;

        try {

            // Método de pagamento do gateway ativo (Strategy)
            $paymentMethod = app(PaymentFacade::class)
                ->method($salesOrderPayment->method);

            // Autoriza o pagamento no gateway ativo
            $paymentInformation = $paymentMethod->authorize(
                $salesOrder,
                $payload['payment'] ?? []
            );

            // Status retornado pelo gateway
            $paymentStatus = $paymentInformation['status'] ?? 'failed';

            $statusCode = match (true) {
                in_array($paymentStatus, ['paid', 'approved', 'captured'], true) => 'approved',
                $paymentStatus === 'authorized' => 'pending_payment',
                default => 'canceled',
            };

        } catch (\Throwable $e) {

            Log::error('Erro ao validar pagamento', [
                'order_id' => $salesOrder->order_id,
                'method' => $salesOrderPayment->method,
                'error' => $e->getMessage(),
            ]);

        }

        // Salva as informações retornadas pelo gateway
        if (!empty($paymentInformation)) {
            $this->savePaymentInformation($salesOrderPayment, $paymentInformation);
        }

        $statusOrder = SalesOrderStatusRepository::getByCode($statusCode);

        if (!$statusOrder) {
            return $salesOrder;
        }

        // Atualiza apenas o status (frete e canal do pedido são preservados)
        SalesOrderRepository::updateOrder(
            orderId: $salesOrder->order_id,
            attributes: [
                'status_id' => $statusOrder->status_id,
                'status_type' => $statusOrder->status,
                'status_code' => $statusOrder->status,
                'status_label' => $statusOrder->label,
            ]
        );

        // Retorna as informações do pedido
        return SalesOrderRepository::getOrder($salesOrder->order_id)->first();

    }

    /**
     * Salva as informações do gateway no pagamento
     * @param \App\Models\SalesOrderPayment $salesOrderPayment
     * @param array $paymentInformation
     * @return void
     */
    private function savePaymentInformation(SalesOrderPayment $salesOrderPayment, array $paymentInformation): void
    {

        SalesOrderPaymentRepository::getData()
            ->find($salesOrderPayment->entity_id)
            ?->update([
                'additional_information' => json_encode($paymentInformation),
            ]);

    }

}
