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
namespace Modules\Brands\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Idea\Framework\Concerns\ResultApiResponse;
use Idea\Framework\Repository\Catalog\Brand\CatalogProductBrandRepository;
use Illuminate\Http\Request;
use Modules\Brands\Services\CatalogProductBrandService;

class CatalogBrandController extends Controller
{

    use ResultApiResponse;

    /**
     * Lista todas as Marcas do sistema
     */
    public function index(Request $request)
    {

        // Retorna os itens por página
        $perPage = min((int) $request->get('per_page', 20), 100);

        // Retorna as Marcas do sistema
        $brands = CatalogProductBrandRepository::getBrands($perPage);

        // Padroniza o contrato com store/update (camelCase)
        $brands->through(fn($brand) => [
            'brandId' => (int) $brand->brand_id,
            'brandName' => $brand->brand_name,
            'brandKey' => $brand->brand_key,
            'brandUrl' => $brand->brand_url,
        ]);

        // Response Json
        return response()->json(
            $this->paginatedResponse($brands)
        );

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

        $data = $request->validate([
            'brandName' => 'required|string|max:255',
            'brandKey' => 'required|string|max:255',
            'brandUrl' => 'nullable|string|max:255',
        ]);

        $catalogProductBrand = CatalogProductBrandService::saveBrands($data);

        return response()->json(
            $this->response($catalogProductBrand),
            201
        );

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $key)
    {

        $data = $request->validate([
            'brandName' => 'required|string|max:255',
            'brandUrl' => 'nullable|string|max:255',
        ]);

        // A marca é identificada pela key da rota
        $catalogProductBrand = CatalogProductBrandRepository::getBrandByKey(
            brandKey: $key
        );

        if (!$catalogProductBrand) {
            return response()->json(
                $this->error("Marca não encontrada para a key {$key}."),
                404
            );
        }

        // Mantém a key da rota: evita criar uma nova marca quando a key do body muda
        $catalogProductBrand = CatalogProductBrandService::saveBrands([
            'brandName' => $data['brandName'],
            'brandKey' => $key,
            'brandUrl' => $data['brandUrl'] ?? null,
        ]);

        return response()->json(
            $this->response($catalogProductBrand)
        );

    }

    /**
     * Remove uma marca do sistema.
     * Bloqueia a exclusão quando existirem produtos associados.
     */
    public function destroy(string $key)
    {

        // Retorna a marca pela key
        $catalogProductBrand = CatalogProductBrandRepository::getBrandByKey(
            brandKey: $key
        );

        if (!$catalogProductBrand) {
            return response()->json(
                $this->error("Marca não encontrada para a key {$key}."),
                404
            );
        }

        try {

            // Exclui a marca, o SEO e os UrlRewrites (bloqueia com produtos)
            CatalogProductBrandRepository::deleteBrand(
                brandId: (int) $catalogProductBrand->brand_id
            );

        } catch (\Throwable $e) {

            return response()->json(
                $this->error($e->getMessage()),
                422
            );

        }

        return response()->json(
            $this->response([
                'brand_id' => (int) $catalogProductBrand->brand_id,
                'brand_key' => $catalogProductBrand->brand_key,
            ])
        );

    }

}
