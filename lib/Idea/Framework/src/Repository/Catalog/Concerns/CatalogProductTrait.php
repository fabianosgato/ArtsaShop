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
namespace Idea\Framework\Repository\Catalog\Concerns;

trait CatalogProductTrait
{

    /**
     * Retorna uma array das colunas de produtos mais simples
     * @return string[]
     */
    public static function catalogSimpleColumns(): array
    {
        return [
            'catalog_product.product_id',
            'catalog_product.product_type',
            'catalog_product.parent_id',
            'catalog_product.sku',
            'catalog_product.name',
            'catalog_product.image',
            'catalog_product.slug_key',
            'catalog_product.thumbnail',
            'catalog_product_prices.price',
            'catalog_product_prices.final_price',
        ];

    }


    public static function catalogProductColums(): array
    {

        return [
            'catalog_product.product_id',
            'catalog_product.attribute_set_id',
            'catalog_product.brand_id',
            'catalog_product.status_id',
            'catalog_product.product_type',
            'catalog_product.parent_id',
            'catalog_product.sku',
            'catalog_product.name',
            'catalog_product.video_url',
            'catalog_product.description',
            'catalog_product.short_description',
            'catalog_product.slug_key',
            'catalog_product.ean',
            'catalog_product.qty',
            'catalog_product.weight',
            'catalog_product.volume_weight',
            'catalog_product.height',
            'catalog_product.width',
            'catalog_product.length',
            'catalog_product.image',
            'catalog_product.thumbnail',
            'catalog_product.manufacturing_time',
            'catalog_product.is_excluded',
            'catalog_product.updated_at',
            'eav_attributes_set.attribute_set_key',
            'eav_attributes_set.attribute_set_name',
            'catalog_product_category.category_name',
            'catalog_product_category.slug_key AS category_slug_key',
            'catalog_product_brands.brand_name',
            'catalog_product_brands.brand_key',
            'catalog_product_prices.price_id',
            'catalog_product_prices.price',
            'catalog_product_prices.final_price',
            'catalog_product_status.status',
            'catalog_product_status.status_key',
        ];

    }

}
