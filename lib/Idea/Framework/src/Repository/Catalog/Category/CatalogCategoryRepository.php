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

namespace Idea\Framework\Repository\Catalog\Category;

use App\Models\CatalogCategoryEntity;
use Idea\Framework\Repository\AbstractRepository;
use Idea\Framework\Repository\Eav\EavAttributesCategoryRepository;
use Idea\Framework\Repository\Seo\SeoPageRepository;
use Idea\Framework\Repository\System\SysUrlRewriteRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CatalogCategoryRepository extends AbstractRepository
{

    protected static $model = CatalogCategoryEntity::class;

    /**
     * Retorna todas as categorias do sistema
     * @return array
     */
    protected static function getAllCategories(): array
    {
        return self::loadModel()::query()
            ->select([
                'entity_id',
                'parent_id',
                'category'
            ])
            ->orderBy('category')
            ->get()
            ->toArray();
    }

    /**
     * Retorna as Categorias do Menu do siet
     * @param int $level
     * @param int $parentId
     * @return array
     */
    public static function getMenuCategories(int $level = 0, int $parentId = 0): array
    {

        $tree = [];

        // Busca categorias do nível atual
        $categories = self::getCategoriesTree(
            level: $level,
            parentId: $parentId
        );

        // Categorias que possuem produtos vinculados (1 query por nível)
        $withProducts = app(CatalogCategoryProductRepository::class)
            ->getCategoryIdsWithProducts(
                array_column($categories, 'entity_id')
            );

        foreach ($categories as $category) {

            if ($level < 2) {

                // Busca filhos primeiro
                $children = self::getMenuCategories(
                    $level + 1,
                    $category['entity_id']
                );

                // Monta o nó
                $tree[] = [
                    'entityId' => $category['entity_id'],
                    'parentId' => $category['parent_id'],
                    'category' => $category['category'],
                    'slugKey' => $category['slug_key'],
                    'level' => $level,
                    'categoryPath' => $category['category_path'],
                    'isOpen' => false,
                    'hasProducts' => isset($withProducts[$category['entity_id']]),
                    'hasChildren' => !empty($children),
                    'children' => $children,
                ];
            }
        }

        return $tree;
    }

    /**
     * Cria a slugKey a Categoria
     * @param \App\Models\CatalogCategoryEntity $category
     * @return string
     */
    public static function generateFullSlug(CatalogCategoryEntity $category): string
    {
        $segments = [];

        $current = $category;

        while ($current) {
            array_unshift($segments, Str::slug($current->category));
            $current = $current->parent;
        }

        return implode('/', $segments);

    }

    /**
     * Atualiza recursivamente o slug/caminho dos filhos
     */
    protected static function updateDescendantsSlug(int $parentId, int $level = 0): void
    {
        $children = self::loadModel()::query()
            ->where('parent_id', '=', $parentId)
            ->get();

        foreach ($children as $child) {

            // Recalcula slug baseado na nova estrutura
            $newSlug = self::generateFullSlug($child);

            $child->update([
                'slug_key' => $newSlug,
                'category_path' => $newSlug,
                'level' => $level,
            ]);

            // Insere/Atualiza o UrlReWrite
            SysUrlRewriteRepository::saveUrlRewrite([
                'request_path' => $newSlug,
                'target_path' => 'category/' . $child->entity_id,
                'target_type' => 'category',
                'is_system' => 1,
            ]);

            // Recursão para níveis abaixo
            self::updateDescendantsSlug($child->entity_id, $level + 1);

        }

    }

    /**
     * Insere/Atualiza uma categoria do sistema
     * @param $categoryData
     * @return \App\Models\CatalogCategoryEntity|null
     */
    public static function saveOrUpdate($categoryData): ?CatalogCategoryEntity
    {

        $updateCategory = null;

        if (!empty($categoryData['entity_id'])) {

            // Atualiza o Nome da Categoria
            $updateCategory = self::getData()->updateOrCreate(
                attributes: [
                    'entity_id' => $categoryData['entity_id']
                ],
                values: [
                    'category' => $categoryData['category']
                ]
            );

            if ($updateCategory instanceof CatalogCategoryEntity) {

                // Atualiza slug da própria categoria
                $newSlug = self::generateFullSlug($updateCategory);

                $updateCategory->update([
                    'slug_key' => $newSlug,
                    'category_path' => $newSlug,
                ]);

                // Insere/Atualiza o UrlReWrite
                SysUrlRewriteRepository::saveUrlRewrite([
                    'request_path' => $newSlug,
                    'target_path' => 'category/' . $updateCategory->entity_id,
                    'target_type' => 'category',
                    'is_system' => 1,
                ]);

                // 🔥 Atualiza todos os filhos
                self::updateDescendantsSlug(
                    parentId: $updateCategory->entity_id,
                    level: (int) $updateCategory->level + 1
                );

            }

        } else {

            // Valida se o parentId veio na categoria
            if ($categoryData['parent_id']) {
                $updateCategory = self::getData()->firstOrCreate($categoryData);

            }

        }

        return $updateCategory instanceof CatalogCategoryEntity ? $updateCategory : null;

    }

    /**
     * Insere uma Categproa da árvore de Categorias
     * @param array $categoryData
     * @return \App\Models\CatalogCategoryEntity|null
     */
    public static function saveCategoryTree(array $categoryData): ?CatalogCategoryEntity
    {

        // Identifica o nó pelo pai + nome (estável mesmo quando o caminho muda)
        $catalogCategory = self::loadModel()::query()
            ->where('parent_id', '=', $categoryData['parent_id'] ?? 0)
            ->where('category', '=', $categoryData['category'])
            ->first();

        if (!$catalogCategory) {
            // Insere os dados da Categoria
            return self::loadModel()::query()->create($categoryData);
        }

        // Atualiza caminho/slug/nível quando o nome do grupo mudou
        $catalogCategory->update([
            'category_path' => $categoryData['category_path'],
            'slug_key' => $categoryData['slug_key'],
            'level' => $categoryData['level'],
        ]);

        // Retorna as informações da Categoria do sistema
        return $catalogCategory->refresh();

    }

    /**
     * Valida se a categoria possui filhos
     * @param int $parentId
     * @return bool
     */
    public static function hasChildren(int $parentId): bool
    {
        return self::loadModel()::query()
            ->where('parent_id', '=', $parentId)
            ->exists();
    }

    /**
     * Retorna a árvore de Categorias do sistema
     * @param int $level
     * @param int $parentId
     * @return array
     */
    public static function getCategoriesTree(int $level = 0, int $parentId = 0): array
    {

        // Inicializa a Query
        $query = self::loadModel()::query()
            ->select([
                'entity_id',
                'parent_id',
                'level',
                'slug_key',
                'category_path',
                'category'
            ])
            ->where(
                column: 'level',
                operator: '=',
                value: $level
            )
            ->where(
                column: 'parent_id',
                operator: '=',
                value: $parentId
            )
            ->orderBy('category');

        if ($query->exists()) {
            return $query->get()->toArray();
        }

        return [];

    }

    /**
     * Retorna a árvore de Categorias do sistema
     * @param int $level
     * @param int $parentId
     * @return array
     */
    public static function getCategoriesSearch(int $level = 0, int $parentId = 0): array
    {

        // Inicializa a Query
        $query = self::loadModel()::query();

        $query->select([
            'entity_id',
            'parent_id',
            'level',
            'slug_key',
            'category_path',
            'category'
        ]);

        $query->where(
            column: 'parent_id',
            operator: '=',
            value: $parentId
        );

        $query->orderBy('category');

        if ($query->get()) {
            return $query->get()->toArray();
        }

        return [];

    }

    /**
     * Cria a árvore de categorias sem a necessidade de repetidas queries
     * @param array $items
     * @param int $parentId
     * @return array
     */
    protected static function buildTree(array $items, int $parentId = 0): array
    {
        $branch = [];

        foreach ($items as $item) {
            if ((int)$item['parent_id'] === $parentId) {

                $children = self::buildTree($items, (int)$item['entity_id']);

                $branch[] = [
                    'id' => (int)$item['entity_id'],
                    'name' => $item['category'],
                    'children' => $children,
                ];
            }
        }

        return $branch;
    }

    /**
     * Retorna a árvore de Categorias
     * @return array
     */
    public static function getTree(): array
    {
        $categories = self::getAllCategories();

        return self::buildTree($categories);
    }

    /**
     * Retorna a categoria pelo Slug
     * @param $slugKey
     * @return \App\Models\CatalogCategoryEntity|null
     */
    public static function getCategoryBySlug($slugKey): ?CatalogCategoryEntity
    {

        $catalogCategory = self::loadModel()::query()
            ->where(
                column: 'slug_key',
                operator: '=',
                value: $slugKey
            );

        if ($catalogCategory->exists())
            return $catalogCategory->first();

        return null;

    }

    /**
     * Retorna a categoria pelo Nome
     * @param $categoryName
     * @return \App\Models\CatalogCategoryEntity|null
     */
    public static function getCategoryByName($categoryName): ?CatalogCategoryEntity
    {

        $catalogCategory = self::loadModel()::query()
            ->where(
                column: 'category',
                operator: '=',
                value: $categoryName
            );

        if ($catalogCategory->exists())
            return $catalogCategory->first();

        return null;

    }

    /**
     * Retorna as categorias do sistema
     */
    public static function getCategoryByPath($categoryPath): ?CatalogCategoryEntity
    {

        // Busca a categoria
        $catalogCategory = self::loadModel()::query()
            ->where(
                column: 'category_path',
                operator: '=',
                value: $categoryPath
            );

        if ($catalogCategory->exists()) {
            return $catalogCategory->first();

        } else {
            $catalogCategory = self::loadModel()::query()
                ->where(
                    column: 'slug_key',
                    operator: '=',
                    value: $categoryPath
                );

            if ($catalogCategory->exists())
                return $catalogCategory->first();

        }

        return null;

    }

    /**
     * Retorna os IDs das categorias informadas e de todas as suas descendentes.
     * @param array $categoryIds
     * @return array
     */
    public static function getCategoryIdsIncludingChildren(array $categoryIds): array
    {
        if (empty($categoryIds)) {
            return [];
        }

        // Busca os paths das categorias selecionadas
        $paths = self::loadModel()::query()
            ->whereIn('entity_id', $categoryIds)
            ->pluck('category_path');

        // Monta a lista final de IDs (categoria e descendentes)
        return self::loadModel()::query()
            ->where(function ($query) use ($paths, $categoryIds) {

                // Inclui as categorias selecionadas
                $query->whereIn('entity_id', $categoryIds);

                // Inclui todas as categorias filhas
                foreach ($paths as $path) {
                    $query->orWhere(
                        'category_path',
                        'LIKE',
                        $path . '/%'
                    );
                }

            })
            ->pluck('entity_id')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Retorna os dados da categoria pelo ID
     * @param int $categoryId
     * @return CatalogCategoryEntity|null
     */
    public static function getCategoryById(int $categoryId): ?CatalogCategoryEntity
    {

        $query = self::loadModel()::query()
            ->where(
                column: 'entity_id',
                operator: '=',
                value: $categoryId
            );

        if ($query->exists())
            return $query->first();

        return null;

    }

    /**
     * Retorna a categoria pelo ID.
     * Nome legado: o filtro é por entity_id (a coluna parent_id não é usada aqui).
     * @param $parentId
     * @return \App\Models\CatalogCategoryEntity|null
     * @deprecated Use getCategoryById()
     */
    public static function getCategoryByParentId($parentId): ?CatalogCategoryEntity
    {

        return self::loadModel()::query()
            ->where(
                column: 'entity_id',
                operator: '=',
                value: $parentId
            )
            ->first();

    }

    /**
     * Retorna as categorias do sistema
     */
    public static function getCategoriesByParentId($parentId): Collection
    {

        $query = self::loadModel()::query()
            ->where(
                column: 'parent_id',
                operator: '=',
                value: $parentId
            );

        return $query->get();

    }

    /**
     * Retorna as informacoes do grupo de atributo relacionado a categoria
     * @param $categoryId
     * @return \App\Models\CatalogCategoryEntity|null
     */
    public static function getCategoryAttributeSet($categoryId): ?CatalogCategoryEntity
    {

        // Inicializa a query
        $query = self::loadModel()::query();

        // Adiciona os campos
        $query->addSelect([
            'catalog_category_entity.category',
            'eav_attributes_set.attribute_set_key',
            'eav_attributes_set.product_qty'
        ]);

        # Join no Model EavAttributesCategory
        $query->join(
            table: 'eav_attributes_category',
            first: 'eav_attributes_category.eav_category_products_id',
            operator: '=',
            second: 'catalog_category_entity.entity_id'
        );

        # Join no Model EavAttributesCategory
        $query->join(
            table: 'eav_attributes_set',
            first: 'eav_attributes_set.attribute_set_id',
            operator: '=',
            second: 'eav_attributes_category.eav_attribute_set_id'
        );

        $query->where(
            column: 'catalog_category_entity.entity_id',
            operator: '=',
            value: $categoryId
        );

        if ($query->exists())
            return $query->first();

        return null;

    }

    /**
     * Exclui definitivamente uma categoria e suas relações.
     * @param int $categoryId
     * @return void
     * @throws \Throwable
     */
    public static function deleteCategory(int $categoryId): void
    {
        DB::beginTransaction();

        try {
            // 1. URL Rewrites (target_type=category, target_path=category/{id})
            app(SysUrlRewriteRepository::class)->deleteByTarget(
                targetType: 'category',
                targetPath: 'category/' . $categoryId
            );

            // 2. Atributos EAV da categoria
            app(EavAttributesCategoryRepository::class)->deleteByCategoryId($categoryId);

            // 3. Relacao N:M Categoria <-> Produto
            app(CatalogCategoryProductRepository::class)->deleteByCategoryId($categoryId);

            // 4. SEO Pages (object=category, object_id=categoryId)
            // As tabelas filhas (meta_tags, images, link_tags) sao limpas via FK CASCADE
            app(SeoPageRepository::class)->deleteByObject(
                object: 'category',
                objectId: (string) $categoryId
            );

            // 5. Por fim, exclui a categoria
            self::getData()
                ->where('entity_id', '=', $categoryId)
                ->delete();

            DB::commit();

        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

}
