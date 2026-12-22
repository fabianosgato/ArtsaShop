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
namespace Modules\Customers\Livewire\View;

use Idea\Framework\Repository\Customer\CustomerAddressRepository;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class CustomerView extends Component
{

    public array $data = [];
    public array $params = [];

    /**
     * Recebe os dados do cliente da página do admin
     * @param array $data
     * @param array $params
     * @return void
     */
    public function mount(array $data = [], array $params = []): void
    {
        $this->data = $data;
        $this->params = $params;
    }

    public function render()
    {

        $customerId = (int) ($this->data['customer_id'] ?? 0);

        // Endereços do cliente
        $addresses = CustomerAddressRepository::getAddressesForCustomerId($customerId) ?? collect();

        // Pedidos do cliente
        $orders = DB::table('sales_order_customer')
            ->join('sales_orders', 'sales_orders.order_id', '=', 'sales_order_customer.order_id')
            ->where('sales_order_customer.customer_id', '=', $customerId)
            ->orderByDesc('sales_orders.order_id')
            ->limit(20)
            ->get([
                'sales_orders.order_id',
                'sales_orders.increment_id',
                'sales_orders.status_label',
                'sales_orders.payment_method',
                'sales_orders.base_grand_total',
                'sales_orders.created_at',
            ]);

        return view('customers::wsdadm.view.customer-view', [
            'customer' => $this->data,
            'addresses' => $addresses,
            'orders' => $orders,
        ]);

    }

}
