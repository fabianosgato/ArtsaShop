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
namespace Idea\Framework\Repository\Catalog\Product;

use App\Models\CatalogProduct;
use Idea\Framework\Concerns\SearchScoring;
use Idea\Framework\Repository\AbstractRepository;
use Idea\Framework\Repository\Catalog\Concerns\CatalogProductTrait;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CatalogProductReadRepository extends AbstractRepository
{

    use SearchScoring, CatalogProductTrait;

    protected static $model = CatalogProduct::class;

    /**
     * Retorna o produto base
     * @param $productSku
     * @return \App\Models\CatalogProduct|null
     */
    public static function getBaseProduct($productSku): ?CatalogProduct
    {

        $catalogProduct = self::loadModel()::query()
            ->withoutGlobalScope('store')
            ->where(
                column: 'sku',
                operator: '=',
                value: $productSku
            );

        if ($catalogProduct->exists())
            return $catalogProduct->first();

        return null;

    }

    /**
     * Conta os produtos de uma marca em todas as lojas.
     * @param int $brandId
     * @return int
     */
    public static function countByBrandId(int $brandId): int
    {
        return self::loadModel()::query()
            ->withoutGlobalScope('store')
            ->where('brand_id', '=', $brandId)
            ->count();
    }

    /**
     * Conta os produtos de um status em todas as lojas.
     * @param int $statusId
     * @return int
     */
    public static function countByStatusId(int $statusId): int
    {
        return self::loadModel()::query()
            ->withoutGlobalScope('store')
            ->where('status_id', '=', $statusId)
            ->count();
    }

    /**
     * Retorna todos os produtos de um grupo de atributos (array).
     * @param int $attributeSetId
     * @return array
     */
    public static function getProductsByAttributeSetId(int $attributeSetId): array
    {
        // Sem o global scope de loja: o grupo de atributos pode conter produtos
        // de qualquer loja e a exclusão/listagem não deve ser limitada pela loja atual.
        return self::loadModel()::query()
            ->withoutGlobalScope('store')
            ->where('attribute_set_id', '=', $attributeSetId)
            ->get()
            ->toArray();
    }

    /**
     * Retorna a query completa de produtos usada pela busca do site.
     * @return Builder
     */
    public static function getSearchProductsQuery(): Builder
    {
        // Inicializa a query do produto
        $query = self::loadModel()::query();

        // Adiciona os campos ao select
        $query->addSelect([
            'catalog_product.product_id',
            'catalog_product.attribute_set_id',
            'catalog_product.brand_id',
            'catalog_product.status_id',
            'catalog_product.product_type',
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
            'catalog_product.is_excluded',
            'catalog_product.updated_at',
            'catalog_product.parent_id',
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
        ]);

        $query->join(
            table: 'eav_attributes_set',
            first: 'eav_attributes_set.attribute_set_id',
            operator: '=',
            second: 'catalog_product.attribute_set_id'
        );

        // Join na tabela de Marcas
        $query->join(
            table: 'catalog_product_brands',
            first: 'catalog_product_brands.brand_id',
            operator: '=',
            second: 'catalog_product.brand_id'
        );

        // Join na tabela de preços
        $query->join(
            table: 'catalog_product_prices',
            first: 'catalog_product_prices.product_id',
            operator: '=',
            second: 'catalog_product.product_id'
        );

        // Join na tabela de Categoria Final do produto
        $query->join(
            table: 'catalog_product_category',
            first: 'catalog_product_category.product_id',
            operator: '=',
            second: 'catalog_product.product_id'
        );

        // Status
        $query->join(
            table: 'catalog_product_status',
            first: 'catalog_product_status.status_id',
            operator: '=',
            second: 'catalog_product.status_id'
        );

        // Join nas tabelas de Categorias
        $query->join(
            table: 'eav_attributes_category',
            first: 'eav_attributes_category.eav_attribute_set_id',
            operator: '=',
            second: 'catalog_product.attribute_set_id'
        )->join(
            table: 'catalog_category_entity',
            first: 'catalog_category_entity.entity_id',
            operator: '=',
            second: 'eav_attributes_category.eav_category_products_id'
        );

        // Agrupa por produto
        $query->groupBy([
            'catalog_product.product_id',
            'catalog_product.name',
            'catalog_product.slug_key',
        ]);

        // Produtos filhos (variações) não aparecem em buscas públicas
        $query->whereNull('catalog_product.parent_id');

        // Ordenação
        $query->orderByDesc('catalog_product.name');

        return $query;
    }

    /**
     * Retorna a query de produtos usada pela busca do site.
     * @return Builder
     */
    public static function getSearchProducts(): Builder
    {
        return self::getSearchProductsQuery();
    }

    /**
     * Retorna uma lista de produtos
     * @param array $columns
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public static function getProducts(array $columns = []): Builder
    {

        // Inicializa a query do produto
        $query = self::loadModel()::query();
        $arrayColumns = count($columns) == 0 ? self::catalogProductColums() : $columns;

        $query->addSelect(
            $arrayColumns
        );

        $query->join(
            table: 'eav_attributes_set',
            first: 'eav_attributes_set.attribute_set_id',
            operator: '=',
            second: 'catalog_product.attribute_set_id'
        );

        // Join na tabela de Marcas
        $query->join(
            table: 'catalog_product_brands',
            first: 'catalog_product_brands.brand_id',
            operator: '=',
            second: 'catalog_product.brand_id'
        );

        // Join na tabela de preços
        $query->join(
            table: 'catalog_product_prices',
            first: 'catalog_product_prices.product_id',
            operator: '=',
            second: 'catalog_product.product_id'
        );

        // Join na tabela de Status de Produto
        $query->join(
            table: 'catalog_product_status',
            first: 'catalog_product_status.status_id',
            operator: '=',
            second: 'catalog_product.status_id'
        );

        // Join na tabela de Categoria Final do produto
        $query->join(
            table: 'catalog_product_category',
            first: 'catalog_product_category.product_id',
            operator: '=',
            second: 'catalog_product.product_id'
        );

        // Produtos filhos (variações) não aparecem em listagens públicas
        $query->whereNull('catalog_product.parent_id');

        return $query;

    }

    /**
     * Retorna os produtos paginados
     * @param $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public static function getProductsPagination($perPage): LengthAwarePaginator
    {

        // Inicializa a query
        $query = self::getProducts()
            ->orderBy(
                column: 'catalog_product.product_id',
                direction: 'desc'
            );

        // Mostra os produtos sem estoque por último nas listagens
        $query->orderByRaw(
            'CASE WHEN catalog_product.qty > 0 THEN 0 ELSE 1 END'
        );

        return $query->paginate($perPage);

    }

    public static function getProductsByCategoryPagination(
        int $categoryId,
        int $perPage = 32,
        ?array $priceRange = null
    ): LengthAwarePaginator
    {

        // Inicializa a query
        $query = self::getProducts();

        // Join na tabela de catalog_category_product
        $query->join(
            table: 'catalog_category_product',
            first: 'catalog_category_product.product_id',
            operator: '=',
            second: 'catalog_product.product_id'
        );

        // Filtra pelo ID da Categoria
        $query->where(
            column: 'catalog_category_product.category_id',
            operator: '=',
            value: $categoryId
        );

        if (!empty($priceRange)) {
            // Aplica o filtro de preço
            self::applyPriceFilter(
                $query,
                $priceRange
            );
        }

        // Mostra os produtos sem estoque por último nas listagens
        $query->orderByRaw(
            'CASE WHEN catalog_product.qty > 0 THEN 0 ELSE 1 END'
        );

        return $query->orderBy(
            column: 'catalog_product.product_id',
            direction: 'desc'
        )
        ->paginate($perPage);

    }

    public static function applyPriceFilter(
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

                if ($to !== null) {
                    $query->orHavingRaw(
                        "catalog_product_prices.final_price BETWEEN ? AND ?",
                        [$from, $to]
                    );

                } else {

                    $query->orHavingRaw(
                        "catalog_product_prices.final_price >= ?",
                        [$from]
                    );

                }

            }

        });

    }

    public static function getProductsByBrandsPagination($brandId, int $perPage=32): LengthAwarePaginator
    {

        // Inicializa a query do produto
        $query = self::getProducts();

        // Seleciona o produto pelo ID
        $query->where(
            column: 'catalog_product.brand_id',
            operator: '=',
            value: $brandId
        );

        // Mostra os produtos sem estoque por último nas listagens
        $query->orderByRaw(
            'CASE WHEN catalog_product.qty > 0 THEN 0 ELSE 1 END'
        );

        $query->groupBy([
            'catalog_product.name',
            'catalog_product.slug_key',
        ]);

        return $query->orderBy(
            column: 'catalog_product.product_id',
            direction: 'desc'
        )->paginate($perPage);

    }

    public static function searchProductsSuggestion(string $word, int $perPage = 5): LengthAwarePaginator
    {
        // Processa termos de busca COM prefixSearch=true para autocomplete
        $processed = self::processSearchTerms($word, true);  // <-- ADICIONAR true

        $terms = $processed['terms'];
        $search = $processed['search'];

        if (empty($search)) {
            return self::getProducts(
                columns: self::catalogSimpleColumns()
            )
                ->where('catalog_product.status_id', '=', 1)
                ->orderByDesc('catalog_product.product_id')
                ->paginate($perPage);
        }

        // Query base
        $query = self::getProducts(
            columns: self::catalogSimpleColumns()
        );

        // Apenas produtos ativos
        $query->where(
            column: 'catalog_product.status_id',
            operator: '=',
            value: 1
        );

        // FULLTEXT SEARCH com * para prefixo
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

        // Produtos com estoque primeiro
        $query->orderByRaw(
            'CASE WHEN catalog_product.qty > 0 THEN 0 ELSE 1 END'
        );

        // Ordenação final
        $query->orderByDesc('relevance_score');
        $query->orderByDesc('fulltext_score');
        $query->orderByDesc('catalog_product.product_id');

        return $query
            ->paginate($perPage)
            ->withQueryString();
    }

    public static function searchProductsPagination(
        string $word,
        int $perPage = 32
    ): LengthAwarePaginator
    {
        // Processa termos de busca (usa metodo do trait)
        $processed = self::processSearchTerms($word);
        $terms = $processed['terms'];
        $search = $processed['search'];

        if (empty($search)) {
            return self::getProducts()
                ->where('catalog_product.status_id', '=', 1)
                ->orderByDesc('catalog_product.product_id')
                ->paginate($perPage);
        }

        // Query base
        $query = self::getProducts();

        // Apenas produtos ativos
        $query->where(
            column: 'catalog_product.status_id',
            operator: '=',
            value: 1
        );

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

        // Produtos com estoque primeiro
        $query->orderByRaw(
            'CASE WHEN catalog_product.qty > 0 THEN 0 ELSE 1 END'
        );

        // Ordenação final
        $query->orderByDesc('relevance_score');
        $query->orderByDesc('fulltext_score');
        $query->orderByDesc('catalog_product.product_id');

        return $query
            ->paginate($perPage)
            ->withQueryString();
    }

    public static function allProductsPagination(int $perPage=32): LengthAwarePaginator
    {

        // Inicializa a query do produto
        $query = self::getProducts();

        // Retorna apenas os produtos com estoque
        $query->where(
            column: 'catalog_product.status_id',
            operator: '=',
            value:1
        )->where(
            column: 'catalog_product.qty',
            operator: '>',
            value:0
        );

        // Mostra os produtos sem estoque por último nas listagens
        $query->orderByRaw(
            'CASE WHEN catalog_product.qty > 0 THEN 0 ELSE 1 END'
        );

        return $query->orderBy(
            column: 'catalog_product.product_id',
            direction:  'desc'
        )->paginate($perPage);

    }

    public static function getProductsBlock(int $limit, int $eavAttributeId = 0): \Illuminate\Database\Eloquent\Collection
    {

        // Inicializa a query
        $query = self::getProducts();

        if ($eavAttributeId != 0) {
            $query->where(
                column: 'catalog_product.attribute_set_id',
                operator: '=',
                value: $eavAttributeId
            );
        }

        // Retorna apenas os produtos com estoque
        $query->where(
            column: 'catalog_product.status_id',
            operator: '=',
            value:1
        )->where(
            column: 'catalog_product.qty',
            operator: '>',
            value:0
        );

        // Ordenação por data de cadastro decrescente
        $query->orderBy(
            column: 'catalog_product.created_at',
            direction: 'DESC'
        );

        // Retorna os produtos
        return $query->limit($limit)->get();

    }

    public static function getNewProducts(int $limit)
    {

        // QUERY BASE SIMPLES (SEM getProducts)
        $baseQuery = DB::table('catalog_product')
            ->select([
                'catalog_product.product_id',
                'catalog_product.attribute_set_id',
                'catalog_product.created_at'
            ])
            ->where('catalog_product.status_id', '=', 1)
            ->where('catalog_product.qty', '>', 0);

        // ROW_NUMBER sem poluir select
        $sub = $baseQuery->selectRaw('
            ROW_NUMBER() OVER (
                PARTITION BY catalog_product.attribute_set_id
                ORDER BY catalog_product.created_at DESC
            ) as rn'
        );

        //
        $query = self::getProducts()
            ->joinSub($sub, 'filtered', function ($join) {
                $join->on('catalog_product.product_id', '=', 'filtered.product_id');
            })
            ->where('filtered.rn', '=', 1)
            ->limit($limit);

        return $query->get();

    }

    public static function getProductBySlug(string $slugKey): ?CatalogProduct
    {

        // Inicializa a query do produto
        $query = self::loadModel()::query();

        // Filtra pelo ID da AmazonProducts
        $query->where(
            column: 'slug_key',
            operator: '=',
            value: $slugKey
        );

        // Retorna o primeiro registro encontrado
        return $query->first();

    }

    public static function getProductById($productId): ?CatalogProduct
    {

        // Inicializa a query do produto
        $query = self::getProducts()->withoutGlobalScope('store');

        // Adiciona o nome da Categoria ao select
        $query->addSelect(
            'catalog_category_entity.category'
        );

        // Seleciona o produto pelo ID
        $query->where(
            column: 'catalog_product.product_id',
            operator: '=',
            value: $productId
        );

        // Realiza o join nas tabelas de Categorias
        $query->join(
                table:'catalog_category_product',
                first: 'catalog_category_product.product_id',
                operator: '=',
                second: 'catalog_product.product_id'
            )
            ->join(
                table:'catalog_category_entity',
                first: 'catalog_category_entity.entity_id',
                operator: '=',
                second: 'catalog_category_product.category_id'
            );

        if ($query->exists())
            return $query->first();

        return null;

    }

    public static function getProductBySku($productSku): ?CatalogProduct
    {

        // Query completa do produto (joins de marca, preço, status, categoria...)
        return self::getProducts()
            ->withoutGlobalScope('store')
            ->where(
                column: 'catalog_product.sku',
                operator: '=',
                value: $productSku
            )
            ->first();

    }

    public static function getData(): Builder
    {

        // Inicializa a query do produto
        return self::getProducts();

    }

    public static function getByAttributeSet(int $attributeSetId, int $limit = 10): Builder
    {
        // Retorna os produtos
        $query = self::getProducts();

        // Filtra pelo grupo de atributos
        $query->where(
            column: 'catalog_product.attribute_set_id',
            operator: '=',
            value: $attributeSetId
        );

        // Produtos com estoque primeiro
        $query->orderByRaw(
            'CASE WHEN catalog_product.qty > 0 THEN 0 ELSE 1 END'
        );

        // Mais recentes primeiro (product_id DESC = ordem de cadastro decrescente)
        $query->orderBy('catalog_product.product_id', 'DESC');

        if ($limit) {
            $query->limit($limit);
        }

        return $query;

    }

    /**
     * Retorna os produtos filhos (variações) do produto configurável.
     * @param int $parentId
     * @return array
     */
    public static function getChildren(int $parentId): array
    {

        // Inicializa a query do produto (sem global scope de loja para garantir
        // que todas as variações sejam retornadas independentemente da loja atual)
        $query = self::loadModel()::query()->withoutGlobalScope('store');

        $query->addSelect(
            'catalog_product.product_id',
            'catalog_product.sku',
            'catalog_product.name',
            'catalog_product.qty',
            'catalog_product.weight',
            'catalog_product.ean',
            'catalog_product_prices.price',
        );

        $query->join(
            table: 'eav_attributes_set',
            first: 'eav_attributes_set.attribute_set_id',
            operator: '=',
            second: 'catalog_product.attribute_set_id'
        );

        // Join na tabela de Marcas
        $query->join(
            table: 'catalog_product_brands',
            first: 'catalog_product_brands.brand_id',
            operator: '=',
            second: 'catalog_product.brand_id'
        );

        // Join na tabela de preços
        $query->join(
            table: 'catalog_product_prices',
            first: 'catalog_product_prices.product_id',
            operator: '=',
            second: 'catalog_product.product_id'
        );

        // Join na tabela de Status de Produto
        $query->join(
            table: 'catalog_product_status',
            first: 'catalog_product_status.status_id',
            operator: '=',
            second: 'catalog_product.status_id'
        );

        // Join na tabela de Categoria Final do produto
        $query->join(
            table: 'catalog_product_category',
            first: 'catalog_product_category.product_id',
            operator: '=',
            second: 'catalog_product.product_id'
        );

        // Produtos filhos (variações)
        return $query->whereNotNull('catalog_product.parent_id')
            ->where(
                column: 'catalog_product.parent_id',
                operator: '=',
                value: $parentId
            )
            ->orderBy('catalog_product.product_id', 'asc')
            ->get()
            ->toArray();

    }

    /**
     * Conta os produtos filhos (variações) de um produto configurável.
     * @param int $parentId
     * @return int
     */
    public static function countChildren(int $parentId): int
    {
        return (int) self::loadModel()::query()
            ->withoutGlobalScope('store')
            ->where(
                column: 'catalog_product.parent_id',
                operator: '=',
                value: $parentId
            )
            ->count();
    }

}
