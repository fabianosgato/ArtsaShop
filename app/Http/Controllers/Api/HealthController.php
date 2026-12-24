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

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    /**
     * Valida a saúde da API: aplicação e conexão com o banco de dados.
     *
     * Endpoint destinado a load balancers e monitoramento, não exige autenticação.
     */
    public function index(): JsonResponse
    {

        try {
            DB::connection()->getPdo();
            $database = 'connected';
        } catch (\Throwable $e) {
            $database = 'disconnected';
        }

        $healthy = $database === 'connected';

        return response()->json([
            'status' => $healthy ? 'up' : 'down',
            'timestamp' => date('Y-m-d H:i:s'),
            'environment' => config('app.env'),
            'database' => $database,
            'version' => config('app.version', '1.0.0'),
        ], $healthy ? 200 : 503);
    }

}
