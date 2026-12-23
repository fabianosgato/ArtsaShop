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
 * Rotas para o admin wsdadm - Reports
 */
Route::prefix('wsdadm')->middleware('auth')->group(function () {

    Route::prefix('reports')->group(function () {

        // Página única de relatórios
        Route::get('/', [Modules\Reports\Http\Controllers\ReportsController::class, 'index'])
            ->name('reports.index');

        // Exportação do relatório em CSV
        Route::get('/export/{code}', [Modules\Reports\Http\Controllers\ReportsController::class, 'export'])
            ->name('reports.export');

        // Relatorio de pedidos
        Route::get('/orders', [Modules\Reports\Http\Controllers\ReportsController::class, 'orders'])
            ->name('reports.orders');
        Route::get('/orders-view/{id}', [Modules\Reports\Http\Controllers\ReportsController::class, 'orderReportView'])
            ->name('reports.orders-view');
        Route::get('/orders-show/{id}', [Modules\Reports\Http\Controllers\ReportsController::class, 'orderReportShow'])
            ->name('reports.orders-show');

        // Relatorio de Logs
        Route::get('/logs', [Modules\Reports\Http\Controllers\ReportsController::class, 'logs'])
            ->name('reports.logs');

        // Relatorio de Preços Customizados
        Route::get('/fob-custom', [Modules\Reports\Http\Controllers\ReportsController::class, 'fobCustom'])
            ->name('reports.fob-custom');

        // Relatorio de Pesos Incorretos
        Route::get('/incorrect-weight', [Modules\Reports\Http\Controllers\ReportsController::class, 'incorrectWeight'])
            ->name('reports.incorrect-weight');

    });

});