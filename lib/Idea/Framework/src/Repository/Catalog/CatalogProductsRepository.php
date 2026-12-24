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

namespace Idea\Framework\Repository\Catalog;

use App\Models\CatalogProduct;
use Idea\Framework\Concerns\SearchScoring;
use Idea\Framework\Repository\AbstractRepository;
use Idea\Framework\Repository\Catalog\Brand\CatalogProductBrandRepository;
use Idea\Framework\Repository\Catalog\Concerns\CatalogProductTrait;
use Idea\Framework\Repository\Catalog\Media\CatalogProductMediaRepository;
use Idea\Framework\Repository\Catalog\Product\CatalogProductReadRepository;
use Idea\Framework\Repository\Catalog\Product\CatalogProductsWriteRepository;
use Idea\Framework\Repository\Catalog\Tags\CatalogProductTagRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class CatalogProductsRepository extends AbstractRepository
{

    use SearchScoring, CatalogProductTrait;

    protected static $model = CatalogProduct::class;

    /**
     * Retorna a lista de produtos
     * @return Builder
     */
    public static function getData(): Builder
    {
        return app(CatalogProductReadRepository::class)->getData();
    }

    /**
     * Metodo principal de retorno dos produtos
     * @param array $columns
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public static function getProducts(array $columns = []): Builder
    {
        return app(CatalogProductReadRepository::class)->getProducts($columns);
    }

    /**
     * Retorna as informações do produto
     * @param $productSku
     * @return \App\Models\CatalogProduct|null
     */
    public static function getBaseProduct($productSku): ?CatalogProduct
    {
        return app(CatalogProductReadRepository::class)->getBaseProduct($productSku);
    }

    /**
     * Metodo usado para alterar o grupo de atributos de um produto
     * @param int $productId
     * @param int $attributeSetId
     * @return void
     */
    public static function updateAttributeSetProduct(int $productId, int $attributeSetId): void
    {
        app(CatalogProductsWriteRepository::class)->updateAttributeSetProduct(
            productId: $productId,
            attributeSetId: $attributeSetId
        );
    }

    /**
     * Atualiza um produto na base de dados
     * @param int $id
     * @param array $attributes
     * @return CatalogProduct|null
     * @throws \Exception
     */
    public static function updateProduct(int $id, array $attributes = []): ?CatalogProduct
    {
        return app(CatalogProductsWriteRepository::class)->updateProduct(
            id: $id,
            attributes: $attributes
        );
    }

    /**
     * Sincroniza as tags do produto
     * @param $productId
     * @param $tagName
     * @return void
     */
    public static function syncTags($productId, $tagName): void
    {
        app(CatalogProductTagRepository::class)->syncTags($productId, $tagName);
    }

    /**
     * Sincroniza as tags do produto: insere as informadas e remove as que saíram.
     * @param int $productId
     * @param array $tagIds
     * @return void
     */
    public static function syncProductTags(int $productId, array $tagIds): void
    {
        // Sem o global scope de loja: a sincronização vale para o produto, não para a loja atual
        $product = self::loadModel()::withoutGlobalScope('store')
            ->find($productId);

        $product?->tags()->sync(
            array_unique(array_map('intval', $tagIds))
        );
    }

    /**
     * Retorna todos os produtos paginados. Usado no retorno da API
     * @param $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public static function getProductsPagination($perPage): LengthAwarePaginator
    {
        return app(CatalogProductReadRepository::class)->getProductsPagination($perPage);
    }

    /**
     * Retorna os produtos paginados filtrando por uma categoria específica
     * @param int $categoryId
     * @param int $perPage
     * @param array|null $priceRange
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public static function getProductsByCategoryPagination(int $categoryId, int $perPage=32, ?array $priceRange=null): LengthAwarePaginator
    {
        return app(CatalogProductReadRepository::class)->getProductsByCategoryPagination($categoryId, $perPage, $priceRange);
    }

    /**
     * Aplica o filtro de preços
     * @param Builder $query
     * @param mixed $priceRange
     * @return void
     */
    public static function applyPriceFilter(Builder $query, mixed $priceRange): void
    {
        app(CatalogProductReadRepository::class)->applyPriceFilter($query, $priceRange);
    }

    /**
     * Retorna os produtos paginados filtrando por uma marca específica
     * @param $brandId
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public static function getProductsByBrandsPagination($brandId, int $perPage=32): LengthAwarePaginator
    {
        return app(CatalogProductReadRepository::class)->getProductsByBrandsPagination($brandId, $perPage);
    }

    /**
     * Retorna os produtos paginados filtrando pela busca (sugestões)
     * @param string $word
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public static function searchProductsSuggestion(string $word, int $perPage = 5): LengthAwarePaginator
    {
        return app(CatalogProductReadRepository::class)->searchProductsSuggestion($word, $perPage);
    }

    /**
     * Realiza a busca de produtos no site
     * @param string $word
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public static function searchProductsPagination(
        string $word,
        int $perPage = 32
    ): LengthAwarePaginator
    {
        return app(CatalogProductReadRepository::class)->searchProductsPagination($word, $perPage);
    }

    /**
     * Retorna todos os produtos do sistema
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public static function allProductsPagination(int $perPage=32): LengthAwarePaginator
    {
        return app(CatalogProductReadRepository::class)->allProductsPagination($perPage);
    }

    /**
     * Retorna uma lista de produtos para blocos do site
     * @param int $limit
     * @param int $eavAttributeId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getProductsBlock(int $limit, int $eavAttributeId = 0): \Illuminate\Database\Eloquent\Collection
    {
        return app(CatalogProductReadRepository::class)->getProductsBlock($limit, $eavAttributeId);
    }

    /**
     * Retorna uma lista de produtos para blocos do site
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getNewProducts(int $limit): \Illuminate\Database\Eloquent\Collection
    {
        return app(CatalogProductReadRepository::class)->getNewProducts($limit);
    }

    /**
     * Busca um Produto do catálogo pelo Slug
     * @param string $slugKey
     * @return \App\Models\CatalogProduct|null
     */
    public static function getProductBySlug(string $slugKey): ?CatalogProduct
    {
        return app(CatalogProductReadRepository::class)->getProductBySlug($slugKey);
    }

    /**
     * Retorna os dados do produto pelo ID
     * @param $productId
     * @return \App\Models\CatalogProduct|null
     */
    public static function getProductById($productId): ?CatalogProduct
    {
        return app(CatalogProductReadRepository::class)->getProductById($productId);
    }

    /**
     * Retorna os dados do produto pelo SKU
     * @param $productSku
     * @return ?CatalogProduct
     */
    public static function getProductBySku($productSku): ?CatalogProduct
    {
        return app(CatalogProductReadRepository::class)->getProductBySku($productSku);
    }

    /**
     * Retorna os produtos pelo Grupo de Atributos
     * @param int $attributeSetId
     * @param int $limit
     * @return Builder
     */
    public static function getByAttributeSet(int $attributeSetId, int $limit = 10): Builder
    {
        return app(CatalogProductReadRepository::class)->getByAttributeSet($attributeSetId, $limit);
    }

    /**
     * Metodo responsavel por alterar o grupo de atributos de um produto
     * @param int $productId
     * @param int $attributeSetId
     * @return void
     */
    public static function updateAttributeSet(int $productId, int $attributeSetId): void
    {
        app(CatalogProductsWriteRepository::class)->updateAttributeSet($productId, $attributeSetId);
    }

    /**
     * Metodo utilizado para atualizar as imagens de um produto
     * @param $productId
     * @param $images
     * @return void
     */
    public static function updateImageProduct($productId, $images): void
    {
        app(CatalogProductMediaRepository::class)->updateImageProduct($productId, $images);
    }

    /**
     * Metodo responsavel por alterar a Marca de um produto
     * @param int $productId
     * @param int $brandId
     * @return void
     */
    public static function updateProductBrand(int $productId, int $brandId): void
    {
        app(CatalogProductBrandRepository::class)->updateProductBrand($productId, $brandId);
    }

    /**
     * Metodo responsavel por Excluir o Produto do Sistema.
     * @param int $productId
     * @return void
     * @throws \Throwable
     */
    public static function deleteProduct(int $productId): void
    {
        app(CatalogProductsWriteRepository::class)->deleteProduct($productId);
    }

    /**
     * @throws \Throwable
     */
    public static function deleteByAttributeSet(int $eavAttributeSetId): void
    {
        app(CatalogProductsWriteRepository::class)->deleteByAttributeSet($eavAttributeSetId);
    }

}
