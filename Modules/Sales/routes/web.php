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

/**
 * Rotas do frontend do módulo Sales
 * As rotas de admin estão em routes/wsdadm.php
 */
Route::prefix('sales')->middleware('auth.customer')->group(function () {

    Route::prefix('order')->middleware('auth.customer')->group(function () {

        // Página com detalhes do pedido do cliente
        Route::get('index/{id}', [\Modules\Sales\Http\Controllers\Frontend\SalesOrderController::class, 'index'])
            ->middleware('auth.customer')
            ->name('sales.order.index');

    });


});
