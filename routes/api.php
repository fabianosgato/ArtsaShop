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

Route::post('/auth/login', [\App\Http\Controllers\Api\Login::class, 'store'])
    ->name('api.login.store');

Route::post('/auth/logout', [\App\Http\Controllers\Api\Login::class, 'delete'])
    ->middleware('auth:sanctum')
    ->name('api.login.delete');

// Validação de saúde da API (load balancer / monitoramento - sem autenticação)
Route::get('/health', [\App\Http\Controllers\Api\HealthController::class, 'index'])
    ->name('api.health');

