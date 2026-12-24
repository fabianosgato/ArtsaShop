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
 ******************************************************
 *
 * @copyright    Copyright (c) Fabiano Gato
 * @author       Fabiano Gato <fabianogattoti@gmail.com>
 *
 */
namespace Modules\Catalog\Services\Frontend;

use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Idea\Framework\Repository\Catalog\Media\CatalogProductMediaRepository;
use Idea\Framework\Services\ServiceCache;
use Modules\Catalog\DTO\ProductDetailDto;
use Modules\Catalog\DTO\ProductDetailResponse;
use Modules\Catalog\Services\CatalogProductService;
use Modules\Catalog\Services\Seo\ProductSeoService;
use Modules\SalesRules\Services\CatalogDiscountService;

class ProductDetailFacade extends CatalogProductService
{
    public function __construct(
        protected ServiceCache $serviceCache,
        protected ProductSeoService $productSeoService
    ) {
        parent::__construct($serviceCache);
    }

    /**
     * Retorna resposta completa: Produto (DTO) + SEO (SeoManager) + Model Eloquent
     * Tudo em um único cache
     */
    public function getProductDetail(int $productId): ?ProductDetailResponse
    {

        // 1. Busca produto base
        $catalogProduct = CatalogProductsRepository::getProductById($productId);

        if (!$catalogProduct) {
            return null;
        }

        // 2. Busca imagens
        $imagesData = CatalogProductMediaRepository::getProductImagesData($catalogProduct);

        // 3. Converte para DTO tipado
        $productData = $catalogProduct->toArray();

        // Regra de catálogo aplicada ao produto (categoria/grupo de atributos)
        $catalogDiscount = app(CatalogDiscountService::class)->resolveForProduct($catalogProduct);

        if ($catalogDiscount) {
            $productData['final_price'] = $catalogDiscount['final_price'];
        }

        $productData['catalog_discount'] = $catalogDiscount;
        $productData['images_data'] = $imagesData;
        $productDto = ProductDetailDto::fromArray($productData);

        // 4. Prepara SEO usando o DTO (com múltiplas imagens)
        $productSeo = $this->productSeoService->prepareProductSeo(
            product: $catalogProduct,
            images: $imagesData,
            price: $catalogDiscount['final_price'] ?? $catalogProduct->final_price ?? null,
            inStock: ($catalogProduct->qty ?? 0) > 0
        );

        // 5. Retorna resposta completa
        return new ProductDetailResponse(
            product: $productDto,
            seoManager: $productSeo, // SeoManager já configurado
            eloquentModel: $catalogProduct // Para compatibilidade com HasSeoResponse se necessário
        );



//        return $this->serviceCache->remember(
//            cacheKey: "product_page_{$productId}",
//            tags: ['catalog_products'],
//            closure: function () use ($productId) {
//
//            }
//        );
    }
}
