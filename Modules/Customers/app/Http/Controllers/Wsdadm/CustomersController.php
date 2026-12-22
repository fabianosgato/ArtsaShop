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
namespace Modules\Customers\Http\Controllers\Wsdadm;

use Idea\Framework\Admin\AdminController;
use Idea\Framework\Repository\Customer\CustomerEntityRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Session;
use Modules\Customers\Services\CustomerAuditService;
use Modules\Customers\Services\CustomerPrivacyService;

class CustomersController extends AdminController
{

    // O cliente é criado pelo site, não pelo admin
    public bool $buttonInsert = false;

    /**
     * Listagem dos clientes cadastrados
     * @return \Illuminate\Contracts\View\View
     */
    public function index()
    {
        return view('wsdadm.partials.grids', [
            'componentName' => 'customers::grids.customer-grid'
        ]);
    }

    /**
     * Visualização dos dados do cliente
     * @param $id
     * @return \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
     */
    public function view($id)
    {

        $customer = CustomerEntityRepository::find((int) $id);

        if (!$customer) {
            Session::flash('error', "Cliente inexistente com o ID {$id}!");
            return redirect()->route('wsdadm.customers');
        }

        // Auditoria de acesso (LGPD)
        app(CustomerAuditService::class)->log((int) $customer->customer_id, 'view');

        return view('wsdadm.partials.forms', [
            'componentName' => 'customers::view.customer-view',
            'data' => $customer->toArray(),
        ]);

    }

    /**
     * Exporta os dados do titular (LGPD)
     * @param $id
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function export($id): JsonResponse|RedirectResponse
    {

        $customer = CustomerEntityRepository::find((int) $id);

        if (!$customer) {
            Session::flash('error', "Cliente inexistente com o ID {$id}!");
            return redirect()->route('wsdadm.customers');
        }

        // Auditoria de acesso (LGPD)
        app(CustomerAuditService::class)->log((int) $customer->customer_id, 'export');

        return response()->json(
            app(CustomerPrivacyService::class)->exportData($customer),
            200,
            [
                'Content-Disposition' => "attachment; filename=\"cliente-{$customer->customer_id}.json\"",
            ],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
        );

    }

    /**
     * Anonimiza os dados do titular (LGPD)
     * @param $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function anonymize($id): RedirectResponse
    {

        $customer = CustomerEntityRepository::find((int) $id);

        if (!$customer) {
            Session::flash('error', "Cliente inexistente com o ID {$id}!");
            return redirect()->route('wsdadm.customers');
        }

        // Auditoria de acesso (LGPD)
        app(CustomerAuditService::class)->log((int) $customer->customer_id, 'anonymize');

        app(CustomerPrivacyService::class)->anonymize($customer);

        Session::flash('success', "Os dados pessoais do cliente {$id} foram anonimizados!");

        return redirect()->route('wsdadm.customers');

    }

}
