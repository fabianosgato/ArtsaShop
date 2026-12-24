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

namespace Idea\Framework\Repository;

use Idea\Framework\Concerns\SearchScoring;
use Idea\Framework\Repository\Catalog\Category\CatalogCategoryRepository;
use Idea\Framework\Repository\Catalog\Product\CatalogProductReadRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;


class SearchRepository
{
    use SearchScoring;

    /**
     * Método usado para retornar os exames agrupados na busca
     * @return Builder
     */
    public static function getProducts(): Builder
    {
        return app(CatalogProductReadRepository::class)->getSearchProducts();
    }

    /**
     * Filtro de Categorias
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param mixed $category
     * @return void
     */
    private static function applyCategoryFilter(
        Builder $query,
        mixed   $category
    ): void
    {

        if (blank($category)) {
            return;
        }

        // Aceita um único valor ou um array
        if (!is_array($category)) {
            $category = [$category];
        }

        // Remove valores vazios
        $category = array_filter($category);

        if (empty($category)) {
            return;
        }

        // IDs das categorias selecionadas e de todas as categorias filhas
        $categoryIds = app(CatalogCategoryRepository::class)
            ->getCategoryIdsIncludingChildren($category);

        $query->whereIn(
            'catalog_category_entity.entity_id',
            $categoryIds
        );

    }

    /**
     * Aplica o filtro de preços
     * @param Builder $query
     * @param mixed $priceRange
     * @return void
     */
    private static function applyPriceFilter(
        Builder $query,
        mixed   $priceRange
    ): void
    {
        if (blank($priceRange)) {
            return;
        }

        // Aceita um único valor ou um array
        if (!is_array($priceRange)) {
            $priceRange = [$priceRange];
        }

        // Remove valores vazios
        $priceRange = array_filter($priceRange);

        if (empty($priceRange)) {
            return;
        }

        $query->having(function ($query) use ($priceRange) {

            foreach ($priceRange as $range) {

                [$from, $to] = array_pad(
                    explode('-', $range),
                    2,
                    null
                );

                $from = is_numeric($from) ? (float)$from : 0;
                $to = is_numeric($to) ? (float)$to : null;

                $priceExpression = "
                LEAST(
                    MIN(
                        CASE
                            WHEN catalog_product_prices.final_price > 0
                            THEN catalog_product_prices.final_price
                            ELSE catalog_product_prices.price
                        END
                    ),
                    MIN(catalog_product_prices.price)
                )
            ";

                if ($to !== null) {

                    $query->orHavingRaw(
                        "{$priceExpression} BETWEEN ? AND ?",
                        [$from, $to]
                    );

                } else {

                    $query->orHavingRaw(
                        "{$priceExpression} >= ?",
                        [$from]
                    );

                }

            }

        });

    }

    /**
     * Aplica o filtro pelos atributos selecionados.
     *
     * Cada atributo recebido possui o formato:
     *
     * categoryId:attributeId
     *
     * Exemplo:
     * 26:8
     * 26:13
     *
     * @param Builder $query
     * @param mixed $selectedAttributes
     * @return void
     */
    private static function applyAttributeFilter(
        Builder $query,
        mixed   $selectedAttributes
    ): void
    {

        if (blank($selectedAttributes)) {
            return;
        }

        if (!is_array($selectedAttributes)) {
            $selectedAttributes = [$selectedAttributes];
        }

        $selectedAttributes = collect($selectedAttributes)
            ->map(function ($item) {

                $parts = explode(':', $item, 2);

                if (count($parts) !== 2) {
                    return null;
                }

                [$categoryId, $attributeId] = $parts;

                if (
                    !is_numeric($categoryId) ||
                    !is_numeric($attributeId)
                ) {
                    return null;
                }

                return [
                    'category_id' => (int)$categoryId,
                    'attribute_id' => (int)$attributeId,
                ];

            })
            ->filter()
            ->values();

        if ($selectedAttributes->isEmpty()) {
            return;
        }

        /*
         * Cada atributo selecionado precisa existir
         * no produto e estar habilitado.
         */
        foreach ($selectedAttributes as $attribute) {

            $query->whereExists(function ($subQuery) use ($attribute) {

                $subQuery
                    ->selectRaw('1')
                    ->from('catalog_product_attributes')
                    ->whereColumn(
                        'catalog_product_attributes.product_id',
                        'catalog_product.product_id'
                    )
                    ->where(
                        'catalog_product_attributes.attribute_id',
                        $attribute['attribute_id']
                    )
                    ->where(
                        'catalog_product_attributes.value',
                        '1'
                    );

            });

        }

    }

    /**
     * Realiza a busca de produtos no site
     * @param array $requestData
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public static function searchProductsPagination(
        array $requestData,
        int   $perPage = 32
    ): LengthAwarePaginator
    {

        // Remove espaços extras
        $word = trim($requestData['word']);

        // Processa termos de busca (usa método do trait)
        $processed = self::processSearchTerms($word);
        $terms = $processed['terms'];
        $search = $processed['search'];

        // Query base da busca geral de produtos
        $query = self::getProducts();

        if ($search) {

            // FULLTEXT SEARCH
            $query->whereRaw(
                "MATCH(
            catalog_product.name,
            catalog_product.description,
            catalog_product.sku
            ) AGAINST(? IN BOOLEAN MODE)",
                [$search]
            );

            // Score de relevância customizado (usa trait - bindings seguros)
            self::applyRelevanceScoring($query, $terms, $search);

        }

        self::applyPriceFilter(
            query: $query,
            priceRange: $requestData['prices'] ?? null
        );

        // Aplica o filtro de categoria
        self::applyCategoryFilter(
            query: $query,
            category: ($requestData['category']) ?? null
        );

        // Aplica o filtro pelos atributos selecionados
//        self::applyAttributeFilter(
//            query: $query,
//            selectedAttributes: $requestData['selected_attributes'] ?? null
//        );

        // Ordenação final
        if ($search) {
            $query->orderByDesc('relevance_score');
            $query->orderByDesc('fulltext_score');
        }

        $query->orderByDesc('catalog_product.product_id');

        return $query
            ->paginate($perPage)
            ->withQueryString();

    }

}
