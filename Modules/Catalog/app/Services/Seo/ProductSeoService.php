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
namespace Modules\Catalog\Services\Seo;

use App\Models\CatalogProduct;
use Idea\Framework\Seo\Data\SeoPageData;
use Idea\Framework\Seo\SeoManager;

class ProductSeoService
{
    public function __construct(
        protected SeoManager $seoManager
    ) {}

    /**
     * Prepara e configura SEO para um produto usando o DTO tipado
     */
    public function prepareProductSeo(CatalogProduct $product, array $images, ?float $price = null, ?bool $inStock = null): SeoManager
    {

        // Monta array de URLs para og:image e productImages
        $ogImageUrls = [];
        $productImageUrls = [];

        foreach ($images as $key => $imageData) {
            if (isset($imageData['product_page'])) {
                $ogImageUrls[] = $imageData['product_page'];
                $productImageUrls[] = $imageData['product_page'];
            }
        }

        // Se não tem imagens, usa fallback
        if (empty($ogImageUrls)) {
            $ogImageUrls = [asset('images/frontend/logo.webp')];
            $productImageUrls = [asset('images/frontend/logo.webp')];
        }

        // Cria SeoPageData com todas as informações do produto
        $seoData = new SeoPageData(
            title: $product->name . ' ~ ' . config('app.name'),
            description: $product->short_description,
            canonicalUrl: $product->slug_key,
            url: $product->slug_key,
            image: $images['default']['product_page'] ?? $ogImageUrls[0],
            ogTitle: $product->name,
            ogDescription: $product->short_description,
            ogType: 'product',
            ogUrl: url($product->slug_key),
            ogSiteName: config('app.name'),           // Múltiplas imagens para Open Graph
            ogImages: $ogImageUrls, // Múltiplas imagens para Schema.org
            productName: $product->name,
            productDescription: $product->description,
            productImage: $product->image,
            productImages: $productImageUrls,
            productSku: $product->sku,
            brand: $product->brand,
            price: $price,
            currency: 'BRL',
            inStock: $inStock ?? true,
            twitterCard: 'summary_large_image',
        );

        // Configura o SeoManager
        $this->seoManager->set($seoData);

        return $this->seoManager;
    }

    /**
     * Prepara SEO a partir do model Eloquent (fallback/compatibilidade)
     */
    public function prepareProductSeoFromModel(\App\Models\CatalogProduct $catalogProduct, array $imagesData = []): SeoManager
    {
        $ogImageUrls = [];
        $productImageUrls = [];

        foreach ($imagesData as $imageData) {
            if (isset($imageData['product_page'])) {
                $ogImageUrls[] = $imageData['product_page'];
                $productImageUrls[] = $imageData['product_page'];
            }
        }

        if (empty($ogImageUrls)) {
            $ogImageUrls = [$catalogProduct->image ?? asset('images/frontend/logo.webp')];
            $productImageUrls = [$catalogProduct->image ?? asset('images/frontend/logo.webp')];
        }

        $seoData = new SeoPageData(
            title: $catalogProduct->name . ' ~ ' . config('app.name'),
            description: $catalogProduct->short_description,
            canonicalUrl: url()->current(),
            url: url()->current(),
            image: $catalogProduct->image ?? $ogImageUrls[0],
            ogTitle: $catalogProduct->name,
            ogDescription: $catalogProduct->short_description,
            ogUrl: url()->current(),
            ogSiteName: config('app.name'),
            ogImages: $ogImageUrls,
            productImages: $productImageUrls,
            productName: $catalogProduct->name,
            productDescription: $catalogProduct->description,
            productImage: $catalogProduct->image ?? $ogImageUrls[0],
            productSku: $catalogProduct->sku,
            brand: $catalogProduct->brand_name ?? null,
            price: $catalogProduct->final_price ?? null,
            currency: 'BRL',
            inStock: ($catalogProduct->qty ?? 0) > 0,
            ogType: 'product',
            twitterCard: 'summary_large_image',
        );

        if (!empty($catalogProduct->video_url)) {
            $seoData->ogVideo = $catalogProduct->video_url;
        }

        $this->seoManager->set($seoData);

        return $this->seoManager;
    }

    /**
     * Retorna HTML renderizado das meta tags SEO
     */
    public function render(): string
    {
        return $this->seoManager->render();
    }

    /**
     * Retorna o DTO SeoPageData para uso direto
     */
    public function getSeoData(): ?SeoPageData
    {
        return $this->seoManager->data();
    }
}
