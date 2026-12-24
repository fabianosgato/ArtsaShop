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

use App\Models\CatalogProduct;
use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Idea\Framework\Repository\Catalog\Media\CatalogProductMediaRepository;
use Idea\Framework\Services\ServiceCache;
use Modules\Catalog\Services\CatalogProductService;

class ProductDetailService extends CatalogProductService
{

    public function __construct(
        protected ServiceCache $serviceCache
    )
    {
        parent::__construct($serviceCache);
    }

    public function productDetail(int $productId): ?CatalogProduct
    {

        // Dados do produto para o frontend
        return $this->serviceCache->remember(
            cacheKey: "product_page_$productId",
            tags: ['catalog_products'],
            closure: function () use ($productId) {
                $catalogProduct = CatalogProductsRepository::getProductById($productId);

                if (!$catalogProduct) {
                    return null;
                }

                // Busca e anexa as imagens do produto (dentro do cache)
                $imagesData = CatalogProductMediaRepository::getProductImagesData($catalogProduct);
                $catalogProduct->setRelation('images_data', $imagesData);

                return $catalogProduct;
            }
        );

    }

}
