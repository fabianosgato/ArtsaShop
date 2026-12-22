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
namespace Modules\Catalog\Services\Backend;

use App\Models\CatalogCategoryEntity;
use App\Models\CatalogCategoryProduct;
use App\Models\SeoPage;
use Idea\Framework\Repository\Catalog\CatalogCategoryRepository;
use Idea\Framework\Repository\System\SysUrlRewriteRepository;
use Idea\Framework\Services\SeoPageService;
use Idea\Framework\Services\ServiceCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class CatalogCategoryBackendService
{

    /**
     * Cria uma Categoria na árvore
     * @param array $data ['category' => string, 'parent_id' => int|null]
     * @return \App\Models\CatalogCategoryEntity
     * @throws \Throwable
     */
    public function create(array $data): CatalogCategoryEntity
    {

        return DB::transaction(function () use ($data) {

            $parent = $this->getParent((int) ($data['parent_id'] ?? 0));

            $name = $this->validateName($data['category'] ?? null);

            $path = $this->buildPath($parent, $name);

            // Cria a categoria
            $catalogCategory = CatalogCategoryEntity::query()->create([
                'parent_id' => $parent?->entity_id ?? 0,
                'category' => $name,
                'slug_key' => $path,
                'category_path' => $path,
                'level' => $parent ? ((int) $parent->level + 1) : 0,
                'has_products' => false,
            ]);

            $this->syncUrlRewrite($catalogCategory);
            $this->syncSeo($catalogCategory);
            $this->forgetCache();

            return $catalogCategory;

        });

    }

    /**
     * Atualiza uma Categoria e os dados de toda a subárvore
     * @param array $data ['entity_id' => int, 'category' => string]
     * @return \App\Models\CatalogCategoryEntity
     * @throws \Throwable
     */
    public function update(array $data): CatalogCategoryEntity
    {

        return DB::transaction(function () use ($data) {

            $catalogCategory = CatalogCategoryEntity::query()->find(
                $data['entity_id'] ?? null
            );

            if (!$catalogCategory) {
                throw new RuntimeException("Categoria inexistente com o ID " . ($data['entity_id'] ?? 'null') . '!');
            }

            $name = $this->validateName($data['category'] ?? null);

            $parent = $catalogCategory->parent_id > 0
                ? CatalogCategoryEntity::query()->find($catalogCategory->parent_id)
                : null;

            $path = $this->buildPath($parent, $name);

            // Atualiza a própria categoria
            $catalogCategory->update([
                'category' => $name,
                'slug_key' => $path,
                'category_path' => $path,
            ]);

            $this->syncUrlRewrite($catalogCategory);
            $this->syncSeo($catalogCategory);

            // Propaga caminho/slug/nível para os filhos
            $this->updateDescendants($catalogCategory);

            $this->forgetCache();

            return $catalogCategory->refresh();

        });

    }

    /**
     * Exclui uma categoria e toda a sua subárvore.
     * Os produtos NÃO são excluídos, apenas desvinculados.
     * @param int $categoryId
     * @return array{categories:int, products:int}
     * @throws \Throwable
     */
    public function delete(int $categoryId): array
    {

        return DB::transaction(function () use ($categoryId) {

            $catalogCategory = CatalogCategoryEntity::query()->find($categoryId);

            if (!$catalogCategory) {
                throw new RuntimeException("Categoria inexistente com o ID {$categoryId}!");
            }

            $totals = ['categories' => 1, 'products' => 0];

            // Exclui primeiro os filhos (recursivo)
            $children = CatalogCategoryEntity::query()
                ->where('parent_id', '=', $categoryId)
                ->get();

            foreach ($children as $child) {

                $childTotals = $this->delete($child->entity_id);

                $totals['categories'] += $childTotals['categories'];
                $totals['products'] += $childTotals['products'];

            }

            // Conta os produtos vinculados antes de remover os vínculos
            $totals['products'] += CatalogCategoryProduct::query()
                ->where('category_id', '=', $categoryId)
                ->count();

            // Exclui UrlRewrite, vínculos EAV/produto, SEO e a categoria
            CatalogCategoryRepository::deleteCategory($categoryId);

            $this->forgetCache();

            return $totals;

        });

    }

    /**
     * Valida e normaliza o nome da categoria
     * @param string|null $name
     * @return string
     */
    private function validateName(?string $name): string
    {

        $name = trim((string) $name);

        if ($name === '') {
            throw new InvalidArgumentException('O nome da categoria é obrigatório.');
        }

        return $name;

    }

    /**
     * Retorna a categoria pai
     * @param int $parentId
     * @return \App\Models\CatalogCategoryEntity|null
     */
    private function getParent(int $parentId): ?CatalogCategoryEntity
    {

        if ($parentId <= 0) {
            return null;
        }

        $parent = CatalogCategoryEntity::query()->find($parentId);

        if (!$parent) {
            throw new RuntimeException("Categoria pai inexistente com o ID {$parentId}!");
        }

        return $parent;

    }

    /**
     * Monta o caminho hierárquico (slug) da categoria
     * @param \App\Models\CatalogCategoryEntity|null $parent
     * @param string $name
     * @return string
     */
    private function buildPath(?CatalogCategoryEntity $parent, string $name): string
    {

        $slug = Str::slug($name);

        return $parent
            ? trim($parent->category_path, '/') . '/' . $slug
            : $slug;

    }

    /**
     * Atualiza a subárvore de categorias
     * @param \App\Models\CatalogCategoryEntity $parent
     * @return void
     */
    private function updateDescendants(CatalogCategoryEntity $parent): void
    {

        $children = CatalogCategoryEntity::query()
            ->where('parent_id', '=', $parent->entity_id)
            ->get();

        foreach ($children as $child) {

            $path = trim($parent->category_path, '/') . '/' . Str::slug($child->category);

            $child->update([
                'slug_key' => $path,
                'category_path' => $path,
                'level' => (int) $parent->level + 1,
            ]);

            $this->syncUrlRewrite($child);
            $this->syncSeo($child);

            // Recursão para níveis abaixo
            $this->updateDescendants($child);

        }

    }

    /**
     * Insere/Atualiza o UrlRewrite da categoria (o 301 do slug antigo é automático)
     * @param \App\Models\CatalogCategoryEntity $catalogCategory
     * @return void
     */
    private function syncUrlRewrite(CatalogCategoryEntity $catalogCategory): void
    {
        SysUrlRewriteRepository::saveUrlRewrite([
            'request_path' => $catalogCategory->slug_key,
            'target_path' => 'category/' . $catalogCategory->entity_id,
            'target_type' => 'category',
            'is_system' => 1,
        ]);
    }

    /**
     * Sincroniza o SEO da categoria.
     * Se já existir, atualiza apenas a URL (preserva title/description manuais).
     * @param \App\Models\CatalogCategoryEntity $catalogCategory
     * @return void
     */
    private function syncSeo(CatalogCategoryEntity $catalogCategory): void
    {

        $seoPage = SeoPage::query()
            ->where('object', '=', 'category')
            ->where('object_id', '=', (string) $catalogCategory->entity_id)
            ->first();

        if ($seoPage) {

            $seoPage->update([
                'path' => $catalogCategory->slug_key,
                'canonical_url' => url($catalogCategory->slug_key),
            ]);

            return;
        }

        // Cria o SEO padrão
        SeoPageService::saveSeoData(
            objectId: (int) $catalogCategory->entity_id,
            object: 'category',
            seoPageData: [
                'object' => 'category',
                'object_id' => $catalogCategory->entity_id,
                'path' => $catalogCategory->slug_key,
                'title' => $catalogCategory->category,
                'title_source' => 'manual',
                'description' => '',
                'description_source' => 'manual',
                'change_frequency' => 'weekly',
                'priority' => 0.5,
                'robot_index' => 'index',
                'robot_follow' => 'follow',
                'canonical_url' => url($catalogCategory->slug_key),
            ]
        );

    }

    /**
     * Limpa os caches de categorias
     * @return void
     */
    private function forgetCache(): void
    {
        app(ServiceCache::class)->forgetByTags(['catalog_category']);
    }

}
