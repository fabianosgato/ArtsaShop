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
use Modules\Review\Http\Controllers\Wsdadm\ReviewsController;

/**
 * Rotas para o admin wsdadm - Review
 */
Route::prefix('wsdadm')->middleware('auth')->group(function () {

    Route::prefix('reviews')->middleware('auth')->group(function () {

        // Listagem/moderação das avaliações
        Route::get('/', [ReviewsController::class, 'index'])
            ->name('wsdadm.reviews');

        // Visualização da avaliação
        Route::get('view/{id}', [ReviewsController::class, 'view'])
            ->name('wsdadm.reviews.view');

    });

});
