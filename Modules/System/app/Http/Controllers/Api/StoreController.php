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
namespace Modules\System\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Idea\Framework\Concerns\ResultApiResponse;
use Idea\Framework\Repository\System\SysStoreRepository;
use Illuminate\Http\JsonResponse;
use Modules\System\Transformers\StoresResource;

class StoreController extends Controller
{

    use ResultApiResponse;

    /**
     * Lista as lojas do sistema
     */
    public function index(): JsonResponse
    {

        return response()->json(
            $this->response(
                StoresResource::collection(
                    SysStoreRepository::getStores()
                )
            )
        );

    }

}
