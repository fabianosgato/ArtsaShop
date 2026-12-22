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
namespace Modules\Catalog\Concerns;

use App\Models\CatalogProduct;
use App\Models\CatalogProductStatus;
use Illuminate\Support\Number;
use Modules\Catalog\Services\CatalogCategoryProductService;
use Modules\SalesRules\Services\CatalogDiscountService;

trait ProductApi
{

    /**
     * Normaliza os dados do produto para listagens
     * @param \App\Models\CatalogProduct $product
     * @return array
     */
    private function productData(CatalogProduct $product): array
    {

        $store = null
            ? null
            : app('currentStore');

        // Regra de catálogo aplicada ao produto (categoria/grupo de atributos)
        $catalogDiscount = app(CatalogDiscountService::class)->resolveForProduct($product);

        $finalPrice = $catalogDiscount['final_price'] ?? $product->final_price ?? $product->price;

        return [
            'product_id' => $product->product_id,
            'attribute_set_id' => $product->attribute_set_id,
            'status_id' => $product->status_id,
            'sku' => $product->sku,
            'ean' => $product->ean,
            'name' => $product->name,
            'video_url' => $product->video_url,
            'slug_key' => $product->slug_key,
            'short_description' => $product->short_description,
            'description' => $product->description,
            'qty' => $product->qty,
            'weight' => $product->weight,
            'volume_weight' => $product->volume_weight,
            'height' => $product->height,
            'width' => $product->width,
            'length' => $product->length,

            'image' => $product->image,
            'thumbnail' => $product->thumbnail,

            'status' => $product->status,
            'status_key' => $product->status_key,

            'is_excluded' => $product->is_excluded,
            'attribute_set_key' => $product->attribute_set_key,
            'attribute_set_name' => $product->attribute_set_name,

            'brand' => [
                'brand_name' => $product->brand_name,
                'brand_key' => $product->brand_key,
            ],

            'category' => $this->productCategory($product),

            'price_id' => $product->price_id,
            'price' => Number::currency($product->price, in: 'BRL', locale: 'pt_BR'),
            'final_price' => Number::currency($finalPrice, in: 'BRL', locale: 'pt_BR'),
            'price_discount' => Number::currency($product->price_discount ?? 0, in: 'BRL', locale: 'pt_BR'),
            'has_pix_discount' => true, // (bool) ($product->has_pix_discount ?? false),
            'catalog_discount' => $catalogDiscount ? [
                'rule_id' => $catalogDiscount['rule_id'],
                'label' => $catalogDiscount['label'],
                'discount_type' => $catalogDiscount['discount_type'],
                'discount_value' => $catalogDiscount['discount_value'],
                'discount_amount' => Number::currency($catalogDiscount['discount_amount'], in: 'BRL', locale: 'pt_BR'),
            ] : null,

            'currency' => [
                'code' => $store->currency_code ?? 'BRL',
                'symbol' => $store->currency_symbol ?? 'R$',
                'locale' => $store->locale ?? 'pt_BR',
                'decimals' => $store->currency_decimals ?? 2,
                'thousands_separator' => $store->currency_thousands_sep ?? '.',
                'decimal_separator' => $store->currency_decimal_sep ?? ',',
                'symbol_position' => $store->currency_symbol_position ?? 'before',
                'space_between' => $store->currency_space_between ?? true,
            ]
        ];

    }

    /**
     * Retorna o Id do status de produtos
     * @param int $productQuantity
     * @return int
     */
    private function productStatusId(int $productQuantity): int
    {

        if ($productQuantity > 0) {
            $status = CatalogProductStatus::query()->where(
                column: 'status_key',
                operator: '=',
                value: 'in-stock'
            );
        } else {
            $status = CatalogProductStatus::query()->where(
                column: 'status_key',
                operator: '=',
                value: 'out-of-stock'
            );
        }

        if ($status->exists())
            // Retorna o status do produto pela quantidade
            return $status->first()->status_id;

        // retorna o status de Aguardando Processamento por padrão
        return CatalogProductStatus::query()->find(2)->status_id;

    }

    /**
     * Última categoria do sistema
     * @param $product
     * @return array
     */
    private function productCategory($product): array
    {
        if (empty($product->category_name) && empty($product->category_slug_key)) {
            // Retorna a categoria do Grupo de Atributos
            $category = CatalogCategoryProductService::getCategoryByAttributeSetId(
                attributeSetId:$product->attribute_set_id
            );

            // O grupo de atributos pode não ter categoria vinculada
            if (!$category) {
                return [
                    'categorySlug' => '',
                    'categoryName' => '',
                ];
            }

            return [
                'categorySlug' => $category->slug_key,
                'categoryName' => $category->category,
            ];

        } else {
            return [
                'categorySlug' => $product->category_slug_key ?? '',
                'categoryName' => $product->category_name ?? '',
            ];

        }

    }

}
