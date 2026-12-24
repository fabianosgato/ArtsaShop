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
declare(strict_types=1);

namespace Idea\Framework\Repository\Catalog\Brand;

use App\Models\CatalogProductBrand;
use Idea\Framework\Repository\AbstractRepository;
use Idea\Framework\Repository\Catalog\Product\CatalogProductReadRepository;
use Idea\Framework\Repository\Catalog\Product\CatalogProductsWriteRepository;
use Idea\Framework\Repository\Seo\SeoPageRepository;
use Idea\Framework\Repository\System\SysUrlRewriteRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CatalogProductBrandRepository extends AbstractRepository
{

    // Inicializa o Model
    protected static $model = CatalogProductBrand::class;

    /**
     * Retorna uma marca pelo Id
     * @param int $brandId
     * @return \App\Models\CatalogProductBrand|null
     */
    public static function getBrand(int $brandId): ?CatalogProductBrand
    {
        return self::find($brandId);
    }

    /**
     * Metodo usado para listar as marcas com Paginação
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public static function getBrands(int $perPage = 20): LengthAwarePaginator
    {
        return self::getData()
            ->select([
                'brand_id',
                'brand_name',
                'brand_key',
                'brand_url',
            ])
            ->orderBy('brand_name')
            ->paginate($perPage);
    }

    /**
     * Retorna uma marca pelo brand_key
     * @param string $brandKey
     * @return CatalogProductBrand|bool
     */
    public static function getBrandByKey(string $brandKey): ?CatalogProductBrand
    {

        $query = self::getData()
            ->where(
                column: 'brand_key',
                operator: '=',
                value: $brandKey
            );

        if ($query->exists())
            return $query->first();

        return null;

    }

    /**
     * Exclui definitivamente uma marca e suas relações.
     * @param int $brandId
     * @return void
     * @throws \Exception|\Throwable Se a marca tiver produtos associados
     */
    public static function deleteBrand(int $brandId): void
    {
        DB::beginTransaction();

        try {
            // Verifica se a marca tem produtos associados (em qualquer loja:
            // o cascade do banco não respeita o global scope de loja)
            $productsCount = app(CatalogProductReadRepository::class)
                ->countByBrandId($brandId);

            if ($productsCount > 0) {
                throw new \Exception("Não é possível excluir a marca: existem $productsCount produto(s) associado(s).");
            }

            // 1. URL Rewrites (target_type=brand, target_path=brand/{id})
            app(SysUrlRewriteRepository::class)->deleteByTarget(
                targetType: 'brand',
                targetPath: 'brand/' . $brandId
            );

            // 2. SEO Pages (object=brand, object_id=brandId)
            // As tabelas filhas (meta_tags, images, link_tags) sao limpas via FK CASCADE
            app(SeoPageRepository::class)->deleteByObject(
                object: 'brand',
                objectId: (string) $brandId
            );

            // 3. Por fim, exclui a marca
            self::getData()
                ->where('brand_id', '=', $brandId)
                ->delete();

            DB::commit();

        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }


    public static function updateProductBrand(int $productId, int $brandId): void
    {
        app(CatalogProductsWriteRepository::class)->updateProductBrand(
            productId: $productId,
            brandId: $brandId
        );
    }

}
