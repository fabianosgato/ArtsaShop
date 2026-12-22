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
namespace Modules\Customers\Services;

use App\Models\CustomerEntity;
use Idea\Framework\Repository\Customer\CustomerAddressRepository;
use Idea\Framework\Repository\Customer\CustomerWishlistEntityRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CustomerPrivacyService
{

    /**
     * Exporta os dados pessoais do titular (LGPD - acesso/portabilidade)
     * @param \App\Models\CustomerEntity $customer
     * @return array
     */
    public function exportData(CustomerEntity $customer): array
    {

        // Pedidos do cliente (mantidos por obrigação legal/fiscal)
        $orders = DB::table('sales_order_customer')
            ->join('sales_orders', 'sales_orders.order_id', '=', 'sales_order_customer.order_id')
            ->where('sales_order_customer.customer_id', '=', $customer->customer_id)
            ->orderByDesc('sales_orders.order_id')
            ->get([
                'sales_orders.increment_id',
                'sales_orders.status_label',
                'sales_orders.payment_method',
                'sales_orders.base_subtotal',
                'sales_orders.base_discount_amount',
                'sales_orders.base_shipping_amount',
                'sales_orders.base_grand_total',
                'sales_orders.created_at',
            ]);

        return [
            'exportado_em' => now()->format('Y-m-d H:i:s'),
            'titular' => [
                'customer_id' => $customer->customer_id,
                'nome' => $customer->customer_name,
                'email' => $customer->customer_email,
                'documento' => $customer->vat_number,
                'data_nascimento' => $customer->date_of_birth,
                'cadastrado_em' => $customer->created_at?->format('Y-m-d H:i:s'),
                'consentimento_termos' => $customer->terms_accepted_at?->format('Y-m-d H:i:s'),
                'consentimento_privacidade' => $customer->privacy_accepted_at?->format('Y-m-d H:i:s'),
            ],
            'enderecos' => CustomerAddressRepository::getAddressesForCustomerId($customer->customer_id)?->toArray() ?? [],
            'favoritos' => CustomerWishlistEntityRepository::getProduts($customer->customer_id)?->toArray() ?? [],
            'pedidos' => $orders->toArray(),
        ];

    }

    /**
     * Anonimiza os dados pessoais do titular (LGPD - eliminação).
     * Os pedidos permanecem por obrigação legal/fiscal.
     * @param \App\Models\CustomerEntity $customer
     * @return void
     * @throws \Throwable
     */
    public function anonymize(CustomerEntity $customer): void
    {

        DB::transaction(function () use ($customer) {

            // Remove endereços e favoritos
            CustomerAddressRepository::getData()
                ->where('customer_id', '=', $customer->customer_id)
                ->delete();

            CustomerWishlistEntityRepository::getData()
                ->where('customer_id', '=', $customer->customer_id)
                ->delete();

            // Remove tokens de recuperação de senha
            DB::table('sys_password_reset_tokens')
                ->where('email', '=', $customer->customer_email)
                ->delete();

            // Anonimiza os dados pessoais (pedidos permanecem)
            $customer->forceFill([
                'customer_name' => 'Cliente removido',
                'customer_email' => "removido_{$customer->customer_id}@anonimo.local",
                'vat_number' => null,
                'date_of_birth' => null,
                'customer_passwd' => Hash::make(Str::random(40)),
            ])->save();

        });

    }

}
