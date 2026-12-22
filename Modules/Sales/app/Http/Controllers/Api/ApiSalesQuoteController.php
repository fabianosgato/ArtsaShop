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
use Idea\Framework\Concerns\ResultApiResponse;
use Idea\Framework\Repository\Sales\SalesOrderQuoteRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiSalesQuoteController extends Controller
{

    use ResultApiResponse;

    /**
     * Lista os quotes ativos
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request): JsonResponse
    {

        $perPage = min((int) $request->get('per_page', 20), 100);

        $quotes = SalesOrderQuoteRepository::getData()
            ->where('is_active', '=', true)
            ->orderByDesc('quote_id')
            ->paginate($perPage);

        // Contrato enxuto (sem session_id/tokens)
        $quotes->through(fn($quote) => [
            'quoteId' => (int) $quote->quote_id,
            'customerName' => $quote->customer_name,
            'customerEmail' => $quote->customer_email,
            'totalQty' => (int) $quote->total_qty,
            'subtotal' => (float) $quote->subtotal,
            'discountAmount' => (float) $quote->discount_amount,
            'shippingCost' => (float) $quote->shipping_cost,
            'grandTotal' => (float) $quote->grand_total,
            'paymentMethod' => $quote->payment_method,
            'isActive' => (bool) $quote->is_active,
            'createdAt' => $quote->created_at,
        ]);

        return response()->json($this->paginatedResponse($quotes));

    }

    /**
     * Atualiza um quote ativo
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateQuote(Request $request): JsonResponse
    {

        $data = $request->validate([
            'quote_id' => ['required', 'integer', 'exists:sales_order_quote,quote_id'],
            'payment_method' => ['nullable', 'string', 'max:145'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
        ]);

        $quote = SalesOrderQuoteRepository::find((int) $data['quote_id']);

        if (!$quote) {
            return response()->json($this->error('Quote não encontrado.'), 404);
        }

        // Atualiza apenas os campos enviados
        $quote->update(array_filter([
            'payment_method' => $data['payment_method'] ?? null,
            'customer_name' => $data['customer_name'] ?? null,
            'customer_email' => $data['customer_email'] ?? null,
        ], fn($value) => $value !== null));

        return response()->json($this->response([
            'quoteId' => (int) $quote->quote_id,
            'paymentMethod' => $quote->payment_method,
            'customerName' => $quote->customer_name,
            'customerEmail' => $quote->customer_email,
        ]));

    }

}
