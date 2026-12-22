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

use App\Models\CatalogCategoryProduct;
use App\Models\CatalogProduct;
use App\Models\CatalogProductAttribute;
use App\Models\CatalogProductCategory;
use App\Models\CatalogProductMedia;
use App\Models\CatalogProductPrice;
use App\Models\CatalogProductQueue;
use App\Models\CatalogProductStore;
use App\Models\CatalogProductTagsEntity;
use App\Models\SeoPage;
use App\Models\SysUrlRewrite;
use Exception;
use Idea\Framework\Concerns\SearchScoring;
use Idea\Framework\Repository\AbstractRepository;
use Idea\Framework\Repository\Catalog\Concerns\CatalogProductTrait;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CatalogProductsRepository extends AbstractRepository
{
    use SearchScoring, CatalogProductTrait;

    protected static $model = CatalogProduct::class;

    /**
     * Valida se o produto existe na base
     * @param $productSku
     * @return bool
     */
    public static function isExist($productSku): bool
    {

        return self::loadModel()::query()
            ->where(
                column: 'sku',
                operator: '=',
                value: $productSku
            )->exists();

    }

    /**
     * Retorna as informações do produto
     * @param $productSku
     * @return \App\Models\CatalogProduct|null
     */
    public static function getBaseProduct($productSku): ?CatalogProduct
    {

        $catalogProduct = self::loadModel()::query()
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
     * Método usado para alterar o grupo de atributos de um produto
     * @param int $productId
     * @param int $attributeSetId
     * @return void
     */
    public static function updateAttributeSetProduct(int $productId, int $attributeSetId): void
    {
        // Altera o Grupo de atributos do produto
        self::loadModel()::query()->find($productId)
            ->update([
                'attribute_set_id' => $attributeSetId
            ]);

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
        // Validação: SKU obrigatório para updateOrCreate
        if (empty($attributes['sku'])) {
            throw new \InvalidArgumentException('SKU é obrigatório para atualizar o produto');
        }

        try {
            /** @var Model $model */
            $model = self::loadModel()::query()->updateOrCreate(
                attributes: ['product_id' => $id],
                values: $attributes
            );

            // Garante que o retorno seja do tipo CatalogProduct
            return $model instanceof CatalogProduct ? $model : null;

        } catch (Exception $e) {
            // Log do erro para debugging
            Log::error('Erro ao atualizar produto', [
                'product_id' => $id,
                'sku' => $attributes['sku'],
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Lança a exceção para o handler global do Laravel
            throw $e;
        }
    }

    /**
     * Sincroniza as tags do produto
     * @param $productId
     * @param $tagName
     * @return void
     */
    public static function syncTags($productId, $tagName): void
    {

        // Salva a Tag para o produto
        CatalogProductTagRepository::saveTagToProduct(
            productId:$productId,
            tagName: $tagName
        );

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
     * Metodo principal de retorno dos produtos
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

        return $query;

    }

    /**
     * Retorna todos os produtos paginados. Usado no retorno da API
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

    /**
     * Retorna os produtos paginados filtrando por uma categoria específica
     * @param int $categoryId
     * @param int $perPage
     * @param array|null $priceRange
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public static function getProductsByCategoryPagination(int $categoryId, int $perPage=32, ?array $priceRange): LengthAwarePaginator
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

        if (count($priceRange) > 0) {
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

    /**
     * Aplica o filtro de preços
     * @param Builder $query
     * @param mixed $priceRange
     * @return void
     */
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

    /**
     * Retorna os produtos paginados filtrando por uma marca específica
     * @param $brandId
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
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

    /**
     * Retorna os produtos paginados filtrando pela busca (sugestões)
     * @param string $word
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public static function searchProductsSuggestion(string $word, int $perPage = 5): LengthAwarePaginator
    {
        // Processa termos de busca COM prefixSearch=true para autocomplete
        $processed = self::processSearchTerms($word, true);  // <-- ADICIONAR true

        $terms = $processed['terms'];
        $search = $processed['search'];

        if (empty($search)) {
            return self::getProducts(
                columns: self::catalogSimpleColums()
            )
                ->where('catalog_product.status_id', '=', 1)
                ->orderByDesc('catalog_product.product_id')
                ->paginate($perPage);
        }

        // Query base
        $query = self::getProducts(
            columns: self::catalogSimpleColums()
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
        // Processa termos de busca (usa método do trait)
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

    /**
     * Retorna todos os produtos do sistema
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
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

    /**
     * Retorna uma lista de produtos para blocos do site
     * @param int $limit
     * @param int $eavAttributeId
     * @return \Illuminate\Database\Eloquent\Collection
     */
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

    /**
     * Retorna uma lista de produtos para blocos do site
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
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

    /**
     * Busca um Produto do catálogo pelo Slug
     * @param string $slugKey
     * @return \App\Models\CatalogProduct|null
     */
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

    /**
     * Retorna os dados do produto pelo ID
     * @param $productId
     * @return \App\Models\CatalogProduct|null
     */
    public static function getProductById($productId): ?CatalogProduct
    {

        // Inicializa a query do produto
        $query = self::getProducts();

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

    /**
     * Retorna os dados do produto pelo SKU
     * @param $productSku
     * @return ?CatalogProduct
     */
    public static function getProductBySku($productSku): ?CatalogProduct
    {

        // Query completa do produto (joins de marca, preço, status, categoria...)
        return self::getProducts()
            ->where(
                column: 'catalog_product.sku',
                operator: '=',
                value: $productSku
            )
            ->first();

    }

    /**
     * Retorna a lista de produtos para o WsdAdm
     * @return Builder
     */
    public static function getData(): Builder
    {

        // Inicializa a query do produto
        return self::getProducts();

    }

    /**
     * Retorna os produtos pelo Grupo de Atributos
     * @param int $attributeSetId
     * @param int $limit
     * @return Builder
     */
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
     * Metodo responsavel por alterar o grupo de attributos de um produto
     * @param int $productId
     * @param int $attributeSetId
     * @return void
     */
    public static function updateAttributeSet(int $productId, int $attributeSetId): void
    {

        // Retorna os dados do produto
        $catalogProduct = CatalogProduct::query()
            ->where(
                column: 'product_id',
                operator: '=',
                value: $productId
            );

        // Atualiza o grupo de atributos do produto
        $catalogProduct->update([
            'attribute_set_id' => $attributeSetId
        ]);

    }

    /**
     * Metodo utilizado para atualizar as imagens de um produto
     * @param $productId
     * @param $images
     * @return void
     */
    public static function updateImageProduct($productId, $images): void
    {

        // Inicializa a query do produto
        CatalogProduct::query()
            ->where('product_id', '=', $productId)
            ->update([
                'image' => $images['image'],
                'thumbnail' => $images['thumbnail'],
            ]);

    }

    /**
     * Metodo responsavel por alterar a Marca de um produto
     * @param int $productId
     * @param int $brandId
     * @return void
     */
    public static function updateProductBrand(int $productId, int $brandId): void
    {
        CatalogProduct::query()
            ->where('product_id', '=', $productId)
            ->update(['brand_id' => $brandId]);
    }

    /**
     * Metodo responsavel por Excluir o Produto do Sistema.
     * @param int $productId
     * @return void
     * @throws \Throwable
     */
    public static function deleteProduct(int $productId): void
    {

        DB::beginTransaction();

        try {

            // 1. URL Rewrites (target_type=product, target_path=product/{id})
            SysUrlRewrite::query()
                ->where('target_type', '=', 'product')
                ->where('target_path', '=', 'product/' . $productId)
                ->delete();

            // 2. Media/Imagens do produto
            CatalogProductMedia::query()->where('product_id', '=', $productId)->delete();

            // 3. Relacao Produto <-> Loja (multi-store)
            CatalogProductStore::query()->where('product_id', '=', $productId)->delete();

            // 4. Tags do produto
            CatalogProductTagsEntity::query()->where('product_id', '=', $productId)->delete();

            // 5. Queue de processamento
            CatalogProductQueue::query()->where('product_id', '=', $productId)->delete();

            // 6. Relacao Categoria <-> Produto (N:M)
            CatalogCategoryProduct::query()->where('product_id', '=', $productId)->delete();

            // 7. Produto-Categoria principal (se existir tabela separada)
            CatalogProductCategory::query()->where('product_id', '=', $productId)->delete();

            // 8. Preços do produto
            CatalogProductPrice::query()->where('product_id', '=', $productId)->delete();

            // 9. Atributos EAV do produto
            CatalogProductAttribute::query()->where('product_id', '=', $productId)->delete();

            // 10. SEO Pages (object=product, object_id=productId)
            // As tabelas filhas (meta_tags, images, link_tags) sao limpas via FK CASCADE
            SeoPage::query()
                ->where('object', '=', 'product')
                ->where('object_id', '=', (string) $productId)
                ->delete();

            // 11. Por fim, exclui o produto.
            // Sem o global scope de loja: os dados relacionados já foram removidos
            // e o produto não pode ficar órfão quando o admin está em outra loja.
            CatalogProduct::withoutGlobalScope('store')
                ->where('product_id', '=', $productId)
                ->delete();

            DB::commit();

        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

    }

    public static function deleteByAttributeSet(int $eavAttributeSetId): void
    {

        // Exclui os produtos pelo ID do grupo de atributo
        $catalogProducts = CatalogProduct::query()->where(
            column: 'attribute_set_id',
            operator: '=',
            value:$eavAttributeSetId
        )->get();

        foreach ($catalogProducts as $catalogProduct) {
            self::deleteProduct(
                productId: $catalogProduct->product_id
            );
        }

    }

}
