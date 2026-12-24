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

namespace Modules\Catalog\Services\Frontend;

use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Illuminate\Database\Eloquent\Collection;
use Modules\Catalog\Concerns\ProductApi;
use Modules\Catalog\Services\CatalogProductService;

class ProductListingService extends CatalogProductService
{

    use ProductApi;

    /**
     * Retorna "Novos Produtos"
     * @param int $limit
     * @return \Illuminate\Support\Collection
     */
    public function getNewProducts(int $limit = 10): \Illuminate\Support\Collection
    {

        return $this->serviceCache->remember(
            cacheKey: "catalog:product-block:newProducts:limit:$limit",
            tags: [
                'homepage',
                'catalog_products'
            ],
            closure: function () use ($limit) {
                return app(CatalogProductsRepository::class)->getNewProducts(limit: $limit)
                    ->map(fn($product) => $this->productData($product));
            }
        );

    }

    /**
     * Retornar produtos do grupo de atributos específico
     * @param int $eavAttributeSetId
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getCategoryProductsBlock(int $eavAttributeSetId, int $limit = 4): Collection
    {

        return $this->serviceCache->remember(
            cacheKey: "catalog:product-block:set:$eavAttributeSetId:limit:$limit",
            tags: [
                'homepage',
                'catalog_products'
            ],
            closure: function () use ($eavAttributeSetId, $limit) {
                return app(CatalogProductsRepository::class)->getProductsBlock(
                    limit: $limit,
                    eavAttributeId: $eavAttributeSetId
                );
            }
        );

    }


}
