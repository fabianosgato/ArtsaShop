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
namespace Modules\Catalog\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Idea\Framework\Concerns\ResultApiResponse;
use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Catalog\Concerns\ProductsApiResponse;
use Modules\Catalog\Services\Backend\ProductCrudService;
use Modules\Catalog\Services\Media\CatalogProductMediaService;

class CatalogProductController extends Controller
{
    use ProductsApiResponse, ResultApiResponse {
        ResultApiResponse::paginatedResponse as paginatedResultResponse;
    }

    public function __construct(
        protected CatalogProductsRepository $catalogProductsRepository
    )
    {
    }

    /**
     * Lista todos os produtos do sistema
     */
    public function index(Request $request): JsonResponse
    {

        if ($request->accepts(['application/json'])) {

            // Retorna os itens por página
            $perPage = $request->input('per_page', 20);

            // Retorna as Marcas do sistema
            $catalogProducts = $this->catalogProductsRepository->getProductsPagination($perPage);

            // Response Json
            return response()->json(
                $this->paginatedResponse($catalogProducts)
            );

        }

        return response()->json(
            $this->resultError()
        );

    }

    /**
     * Insere um produto.
     */
    public function store(Request $request): JsonResponse
    {

        if (!$request->accepts(['application/json'])) {
            return response()->json($this->resultError());
        }

        // Array data vindos da API
        $arrayData = $request->all();

        if (!$arrayData) {
            return response()->json($this->resultErrorEmpty('Dados Vazios'));
        }

        // Retorna o primeiro SKU enviado
        $productSku = collect($arrayData['skus'] ?? [])->pluck('productSku')->filter()->first();

        if (!$productSku) {
            return response()->json($this->resultErrorEmpty('SKU não informado'), 422);
        }

        // Insere o produto (o service percorre todos os skus do payload)
        $catalogProduct = app(ProductCrudService::class)->saveOrUpdate(
            productSku: $productSku,
            payload: $arrayData
        );

        if (!$catalogProduct) {
            return response()->json($this->resultErrorEmpty('Não foi possível salvar o produto'), 422);
        }

        return response()->json(
            $this->resultCatalogProduct($catalogProduct)
        );

    }

    /**
     * Atualiza as imagens do sistema
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     * @throws \Exception
     */
    public function updateImages(Request $request): JsonResponse
    {

        if ($request->accepts(['application/json'])) {

            // Array data vindos da API
            $arrayData = $request->all();

            if ($arrayData) {

                // Retorna o produto da base
                $catalogProduct = $this->catalogProductsRepository->getProductBySku(
                    $arrayData['product']['sku']
                );

                if ($catalogProduct) {

                    // Valida se o produto possui imagens
                    $productImages = CatalogProductMediaService::getProductImages(
                        catalogProduct: $catalogProduct
                    );

                    // Atualiza as imagens do produto
                    if (empty($productImages)) {

                        // Atualiza as imagens do produto
                        app(CatalogProductMediaService::class)->processImages(
                            images: $arrayData['product']['images'] ?? [],
                            catalogProduct: $catalogProduct
                        );

                        // Retorna a lista de imagens processadas
                        return response()->json(
                            $this->response(
                                request: CatalogProductMediaService::getProductImages(
                                    $catalogProduct
                                )
                            )
                        );

                    } else {

                        // Retorna a lista de imagens processadas
                        return response()->json(
                            $this->response(
                                request: $productImages
                            )
                        );

                    }

                }

            } else {
                // Retorna a lista de imagens processadas
                return response()->json(
                    data: $this->error(
                        'Dados enviados sao incorretos'
                    ),
                    status: 500
                );

            }

        }

        // Retorna a lista de imagens processadas
        return response()->json(
            data: $this->error(
                'Dados Vazios'
            ),
            status: 500
        );

    }

    /**
     * Atualiza o produto vindo da API
     */
    public function update(Request $request): JsonResponse
    {
        $arrayData = $request->json()->all();

        if (empty($arrayData)) {
            return response()->json(
                $this->resultErrorEmpty('Dados Vazios'),
                400
            );
        }

        // Retorna o primeiro SKU enviado
        $productSku = collect($arrayData['skus'] ?? [])->pluck('productSku')->filter()->first();

        if (!$productSku) {
            return response()->json($this->resultErrorEmpty('SKU não informado'), 422);
        }

        // Atualiza o produto (o service percorre todos os skus do payload)
        $catalogProduct = app(ProductCrudService::class)->saveOrUpdate(
            productSku: $productSku,
            payload: $arrayData
        );

        if (!$catalogProduct) {
            return response()->json($this->resultErrorEmpty('Não foi possível atualizar o produto'), 422);
        }

        return response()->json(
            $this->resultCatalogProduct($catalogProduct)
        );

    }

    /**
     * Exibe as informações de um produto
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Request $request): JsonResponse
    {

        if ($request->accepts(['application/json'])) {

            if ($request->input('productSku')) {

                // Retorna o produto pelo SKU
                $catalogProduct = $this->catalogProductsRepository->getProductBySku(
                    productSku: $request->input('productSku')
                );

                if ($catalogProduct != null)
                    return response()->json(
                        $this->resultCatalogProduct(
                            catalogProduct: $catalogProduct
                        )
                    );
                else
                    return response()->json($this->resultNone());

            }

        }

        return response()->json($this->resultError());

    }

}
