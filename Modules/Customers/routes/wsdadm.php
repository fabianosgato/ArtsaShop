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

use Illuminate\Support\Facades\Route;
use Modules\Customers\Http\Controllers\Wsdadm\CustomersController;

/**
 * Rotas para o admin wsdadm - Customers
 */
Route::prefix('wsdadm')->middleware('auth')->group(function () {

    Route::prefix('customers')->middleware('auth')->group(function () {

        // Listagem de clientes
        Route::get('/', [CustomersController::class, 'index'])
            ->name('wsdadm.customers');

        // Visualização do cliente
        Route::get('view/{id}', [CustomersController::class, 'view'])
            ->name('wsdadm.customers.view');

        // Exportação dos dados do titular (LGPD)
        Route::get('export/{id}', [CustomersController::class, 'export'])
            ->name('wsdadm.customers.export');

        // Anonimização dos dados do titular (LGPD)
        Route::post('anonymize/{id}', [CustomersController::class, 'anonymize'])
            ->name('wsdadm.customers.anonymize');

    });

});
