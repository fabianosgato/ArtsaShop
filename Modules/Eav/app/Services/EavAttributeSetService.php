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
namespace Modules\Eav\Services;

use App\Models\EavAttributesSet;
use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Idea\Framework\Repository\Catalog\Category\CatalogCategoryRepository;
use Idea\Framework\Repository\Eav\EavAttributesCategoryRepository;
use Idea\Framework\Repository\Eav\EavAttributeSetRepository;
use Idea\Framework\Repository\Seo\SeoPageRepository;
use Idea\Framework\Repository\System\SysUrlRewriteRepository;
use Idea\Framework\Services\SeoPageService;
use Idea\Framework\Services\ServiceCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EavAttributeSetService
{

    /**
     * Retorna os dados de Categoria pelo Grupo de Atributos
     * @param int $attributeSetId
     * @return array
     */
    public static function getData(int $attributeSetId): array
    {

        // Retorna o Grupo de Atributos pelo ID (o repositório já retorna o Model)
        $attributeSet = EavAttributeSetRepository::getAttributeSetById($attributeSetId);

        if (!$attributeSet) {
            return [];
        }

        return [
            'categoryId' => $attributeSet->eav_category_products_id,
            'attributeSetId' => $attributeSet->attribute_set_id,
            'attributeSetName' => $attributeSet->attribute_set_name,
            'attributeSetKey' => $attributeSet->attribute_set_key,
        ];

    }

    /**
     * Retorna a árvore de Categorias de um Grupo de Atributos do sistema
     * @param string $path
     * @param int $level
     * @param string|null $parentSlug
     * @param array $result
     * @return array
     */
    public static function getCategoryTree(string $path, int $level = 0, ?string $parentSlug = null, array &$result = []): array
    {

        $parts = explode('>', $path, 2);
        $category = trim($parts[0]);
        $isLast = count($parts) === 1;

        // Slug atual da categoria
        $currentSlug = Str::slug($category);

        // Slug completo (hierárquico)
        $slugKey = $parentSlug
            ? $parentSlug . '/' . $currentSlug
            : $currentSlug;

        $result[] = [
            'name' => $category,
            'url' => url($slugKey),
            'last' => $isLast,
        ];

        if (!$isLast) {
            self::getCategoryTree(
                path:$parts[1],
                level: $level + 1,
                parentSlug: $slugKey,
                result: $result
            );
        }

        return $result;

    }

    /**
     * Metodo responsavel por Criar a árvore de Categorias do sistema com base no Grupo de Atributos
     * @param int $eavAttributeSetId
     * @param string $path
     * @param int $level
     * @param int $parentId
     * @param array $result
     * @param string|null $parentSlug
     * @return void
     */
    public static function buildCategoryTree(int $eavAttributeSetId, string $path, int $level = 0, int $parentId = 0, array &$result = [], ?string $parentSlug = null): void
    {

        $parts = explode('>', $path, 2);

        $category = trim($parts[0]);
        $isLast = count($parts) === 1;

        // Slug atual da categoria
        $currentSlug = Str::slug($category);

        // Slug completo (hierárquico)
        $slugKey = $parentSlug
            ? $parentSlug . '/' . $currentSlug
            : $currentSlug;

        // Salva a categoria do sistema
        $saveCategory = CatalogCategoryRepository::saveCategoryTree([
            'parent_id' => $parentId,
            'category' => $category,
            'category_path' => $slugKey,
            'slug_key' => $slugKey,
            'level' => $level,
        ]);

        // Sem a categoria pai não é possível criar os filhos
        if (!$saveCategory) {
            return;
        }

        // Salva os dados do SEO da Categoria
        SeoPageService::saveSeoData(
            objectId: (int) $saveCategory->entity_id,
            object: 'category',
            seoPageData: [
                'object' => 'category',
                'object_id' => $saveCategory->entity_id,
                'path' => $saveCategory->slug_key,
                'title' => $saveCategory->category,
                'title_source' => 'manual',
                'description' => '',
                'description_source' => 'manual',
                'change_frequency' => 'weekly',
                'priority' => 0.5,
                'schema' => '',
                'focus_keyword' => '',
                'tags' => '',
                'robot_index' => 'index',
                'robot_follow' => 'follow',
                'canonical_url' => url(trim($slugKey)),
            ]
        );

        // Salva os dados na SysUrlRewrite
        SysUrlRewriteRepository::saveUrlRewrite([
            'request_path' => $saveCategory->slug_key,
            'target_path' => 'category/' . $saveCategory->entity_id,
            'target_type' => 'category',
            'is_system' => 1,
        ]);

        if (!$isLast) {
            self::buildCategoryTree(
                eavAttributeSetId: $eavAttributeSetId,
                path: $parts[1],
                level: $level + 1,
                parentId: (int) $saveCategory->entity_id,
                parentSlug: $slugKey
            );

        } else {
            EavAttributesCategoryRepository::saveRelationCategory(
                eavAttributeSetId: $eavAttributeSetId,
                eavCategoryProductId: (int) $saveCategory->entity_id
            );

        }

    }

    /**
     * Salva as informações do Grupo de Atributos
     * @param array $eavAttributeSetData
     * @return EavAttributesSet|false
     */
    public static function saveAttributeSet(array $eavAttributeSetData): ?EavAttributesSet
    {

        return DB::transaction(function () use ($eavAttributeSetData) {

            // Retorna o Grupo de Atributos pelo 'attributeSetKey'
            $eavAttributeSet = EavAttributeSetRepository::getAttributeSetByMlCategoryId(
                $eavAttributeSetData['attributeSetKey']
            );

            // Valida se existe na base
            if (!$eavAttributeSet) {
                // Cria o grupo de atributos
                $eavAttributeSet = EavAttributeSetRepository::firstOrCreate(
                    attributes: [
                        'attribute_set_key' => $eavAttributeSetData['attributeSetKey'],
                    ],
                    values: [
                        'attribute_set_name' => $eavAttributeSetData['attributeSetName'],
                        'stemming_words' => '',
                        'is_category' => 0,
                        'status' => true,
                    ]
                );

            } else {
                // Atualiza o grupo de atributos
                EavAttributeSetRepository::updateAttributeSet(
                    id: $eavAttributeSet->attribute_set_id,
                    attributes: [
                        'attribute_set_key' => $eavAttributeSetData['attributeSetKey'],
                        'attribute_set_name' => $eavAttributeSetData['attributeSetName']
                    ]
                );
            }

            if ($eavAttributeSet->is_category) {
                // Cria a arvore de categorias
                self::buildCategoryTree(
                    eavAttributeSetId: $eavAttributeSet->attribute_set_id,
                    path: $eavAttributeSet->attribute_set_name
                );
            }

            return $eavAttributeSet;

        });

    }

    /**
     * Exclui um Grupo de Atributos e tudo que depende dele:
     * produtos, categoria vinculada, SEO e UrlRewrite.
     * @param int $attributeSetId
     * @return void
     * @throws \Throwable
     */
    public static function deleteAttributeSet(int $attributeSetId): void
    {

        DB::transaction(function () use ($attributeSetId) {

            // find() sem joins: o grupo pode não ter categoria vinculada
            $eavAttributeSet = EavAttributeSetRepository::find($attributeSetId);

            if (!$eavAttributeSet) {
                throw new \RuntimeException("Grupo de Atributos inexistente com o ID {$attributeSetId}!");
            }

            // Categoria vinculada ao grupo
            $category = EavAttributesCategoryRepository::getCategoryByAttributeSet($attributeSetId);

            if ($category) {

                // UrlRewrite da categoria
                SysUrlRewriteRepository::deleteByTarget(
                    targetType: 'category',
                    targetPath: 'category/' . $category->entity_id
                );

                // SEO da categoria
                SeoPageRepository::deleteByObject(
                    object: 'category',
                    objectId: (string) $category->entity_id
                );
            }

            // Remove a categoria vinculada
            EavAttributesCategoryRepository::deleteCategoryByAttributeSet($attributeSetId);

            // Remove os produtos do grupo (sem grupo de atributos o produto não existe)
            CatalogProductsRepository::deleteByAttributeSet($attributeSetId);

            // Remove o grupo de atributos
            EavAttributeSetRepository::delete($attributeSetId);

            // Limpa os caches do catálogo
            app(ServiceCache::class)->forgetByTags([
                'catalog_category',
                'catalog_products',
            ]);

        });

    }

}
