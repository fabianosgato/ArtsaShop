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

Route::prefix('wsdadm')->middleware('auth')->group(function () {

    // Define as rotas das transportadoras
    Route::prefix('carriers')->middleware('auth')->group(function () {

        Route::get('/', [\Modules\Carriers\Http\Controllers\Wsdadm\CarriersController::class, 'index'])
            ->middleware('auth')
            ->name('wsdadm.carriers');

        Route::get('insert', [\Modules\Carriers\Http\Controllers\Wsdadm\CarriersController::class, 'insert'])
            ->middleware('auth')
            ->name('wsdadm.carriers.insert');

        Route::get('edit/{id}', [\Modules\Carriers\Http\Controllers\Wsdadm\CarriersController::class, 'edit'])
            ->middleware('auth')
            ->name('wsdadm.carriers.edit');

        Route::post('save', [\Modules\Carriers\Http\Controllers\Wsdadm\CarriersController::class, 'save'])
            ->middleware('auth')
            ->name('wsdadm.carriers.save');

    });

});
