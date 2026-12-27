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
 */

namespace Modules\Catalog\Services;

use Idea\Framework\Repository\Catalog\Category\CatalogCategoryProductRepository;
use Idea\Framework\Repository\Catalog\Category\CatalogCategoryRepository;
use Idea\Framework\Repository\Eav\EavAttributesCategoryRepository;
use Idea\Framework\Services\ServiceCache;
use Illuminate\Support\Str;
use Modules\Catalog\DTO\CategoryDto;

class CatalogCategoryProductService
{

    /**
     * Retorna a árvore de Categorias para o menu como DTOs tipados.
     *
     * @return CategoryDto[]
     */
    public function getMenuCategories(): array
    {
        return app(ServiceCache::class)->remember(
            cacheKey: 'catalog:categories:departments',
            tags: ['catalog_category'],
            closure: fn () => array_map(
                CategoryDto::fromArray(...),
                CatalogCategoryRepository::getMenuCategories()
            )
        );
    }

    /**
     * Busca caminho completo pelo slug (SEM DB).
     *
     * @param  CategoryDto[]  $categories
     * @return int[]
     */
    public function buildActivePathIdsFromTree(array $categories, string $slug, array $path = []): array
    {
        foreach ($categories as $category) {

            $newPath = [...$path, $category->entityId];

            if ($category->slugKey === $slug) {
                return $newPath;
            }

            // Recursão independente da categoria ter produtos próprios
            if ($category->hasChildren || !empty($category->children)) {

                $found = $this->buildActivePathIdsFromTree(
                    $category->children,
                    $slug,
                    $newPath
                );

                if ($found) {
                    return $found;
                }
            }
        }

        return [];
    }

    /**
     * Aplica estado ativo (retorna nova árvore com DTOs atualizados — imutável).
     *
     * @param  CategoryDto[]  $categories
     * @return CategoryDto[]
     */
    public function applyActiveState(array $categories, int $activeCategoryId, array $activePathIds): array
    {
        $result = [];

        foreach ($categories as $category) {
            $isActive = $category->entityId === $activeCategoryId;
            $isOpen = in_array($category->entityId, $activePathIds);

            $updatedChildren = $category->hasChildren
                ? $this->applyActiveState($category->children, $activeCategoryId, $activePathIds)
                : $category->children;

            $result[] = $category->withChildren($updatedChildren)
                ->withActiveState($isActive, $isOpen);
        }

        return $result;
    }

    public static function getCategoryByAttributeSetId($attributeSetId)
    {
        return app(ServiceCache::class)->remember(
            cacheKey: "catalog-category:category-by-attributeset:attributeSetId:$attributeSetId",
            tags: ['catalog_category'],
            closure: function () use ($attributeSetId) {
                return EavAttributesCategoryRepository::getCategoryByAttributeSet(
                    $attributeSetId
                );
            }
        );
    }

    /**
     * @param int $productId
     * @param string $path
     * @param string $productSlug
     * @param string|null $parentSlug
     * @return void
     */
    public static function saveProductCategories(int $productId, string $path, string $productSlug, ?string $parentSlug = null): void
    {

        $parts = explode('>', $path, 2);
        $category = trim($parts[0]);
        $isLast = count($parts) === 1;

        // Slug atual da categoria
        $currentSlug = Str::slug($category);

        // Slug completo (hierárquico)
        $slugKey = $parentSlug
            ? $parentSlug.'/'.$currentSlug
            : $currentSlug;

        // Retorna os dados da Categoria pelo slug
        $catalogCategory = CatalogCategoryRepository::getCategoryByPath(
            categoryPath: $slugKey
        );

        if ($catalogCategory) {

            // Cria a relação do produto com a Categoria
            app(CatalogCategoryProductRepository::class)->saveCategoryProduct(
                categoryId:  $catalogCategory->entity_id,
                productId: $productId,
                position: 0
            );

            if (! $isLast) {
                // Metodo recursivo para cadastrar todas as categorias
                self::saveProductCategories(
                    productId: $productId,
                    path: $parts[1],
                    productSlug: $productSlug,
                    parentSlug: $slugKey
                );

            }

        }

    }
}
