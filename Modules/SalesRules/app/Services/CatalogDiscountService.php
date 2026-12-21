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
namespace Modules\SalesRules\Services;

use App\Models\CatalogProduct;
use App\Models\SalesDiscountRule;
use Idea\Framework\Repository\Sales\SalesDiscountRuleRepository;
use Idea\Framework\Services\ServiceCache;
use Illuminate\Database\Eloquent\Collection;

class CatalogDiscountService
{

    /**
     * Cache de categorias do produto na requisição
     * @var array<int, array<int, int>>
     */
    private array $productCategoryCache = [];

    public function __construct(
        protected ServiceCache $serviceCache,
        protected DiscountCalculatorService $discountCalculatorService
    )
    {
    }

    /**
     * Retorna as regras de catálogo ativas (com alvos), cacheadas
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getActiveRules(): Collection
    {
        return $this->serviceCache->remember(
            cacheKey: 'salesrules:catalog:active-rules',
            tags: ['sales_rules'],
            closure: fn() => SalesDiscountRuleRepository::getCatalogRules()
        );
    }

    /**
     * Resolve a melhor regra de catálogo para o produto e aplica no preço.
     * Regra: maior desconto; empate decide a maior prioridade.
     * @param \App\Models\CatalogProduct $product
     * @param float|null $price Preço base (default: final_price ?? price do produto)
     * @return array{rule_id:int,label:string,discount_type:string,discount_value:float,discount_amount:float,final_price:float}|null
     */
    public function resolveForProduct(CatalogProduct $product, ?float $price = null): ?array
    {

        // Atalho: sem regras de catálogo, não faz nenhuma consulta extra
        $rules = $this->getActiveRules();

        if ($rules->isEmpty()) {
            return null;
        }

        $price = $price ?? (float) ($product->final_price ?? $product->price);

        if ($price <= 0) {
            return null;
        }

        $categoryIds = $this->getProductCategoryIds($product);
        $attributeSetId = (int) $product->attribute_set_id;

        $best = null;

        foreach ($rules as $rule) {

            if (!$this->ruleMatches($rule, $attributeSetId, $categoryIds)) {
                continue;
            }

            $discountAmount = $this->discountCalculatorService->calculate($price, $rule);

            if ($discountAmount <= 0) {
                continue;
            }

            // Mantém o maior desconto; em empate, a maior prioridade
            if (
                $best === null
                || $discountAmount > $best['discount_amount']
                || ($discountAmount === $best['discount_amount'] && (int) $rule->priority > $best['priority'])
            ) {
                $best = [
                    'rule_id' => (int) $rule->rule_id,
                    'label' => $rule->label,
                    'discount_type' => $rule->discount_type,
                    'discount_value' => (float) $rule->discount_value,
                    'discount_amount' => round($discountAmount, 2),
                    'final_price' => round($price - $discountAmount, 2),
                    'priority' => (int) $rule->priority,
                ];
            }

        }

        if ($best === null) {
            return null;
        }

        unset($best['priority']);

        return $best;

    }

    /**
     * Valida se a regra atinge o produto pelos seus alvos
     * @param \App\Models\SalesDiscountRule $rule
     * @param int $attributeSetId
     * @param array $categoryIds
     * @return bool
     */
    private function ruleMatches(SalesDiscountRule $rule, int $attributeSetId, array $categoryIds): bool
    {

        $ancestorMap = null;

        foreach ($rule->targets as $target) {

            // Grupo de atributos
            if ($target->target_type === 'attribute_set') {
                if ((int) $target->entity_id === $attributeSetId) {
                    return true;
                }
                continue;
            }

            // Categoria
            if ($target->target_type !== 'category') {
                continue;
            }

            $targetCategoryId = (int) $target->entity_id;

            if (!$target->include_children) {
                if (in_array($targetCategoryId, $categoryIds, true)) {
                    return true;
                }
                continue;
            }

            // Inclui subcategorias: valida a categoria na árvore de cada categoria do produto
            $ancestorMap ??= $this->getCategoryAncestors();

            foreach ($categoryIds as $categoryId) {
                if (in_array($targetCategoryId, $ancestorMap[$categoryId] ?? [$categoryId], true)) {
                    return true;
                }
            }

        }

        return false;

    }

    /**
     * Retorna as categorias vinculadas ao produto
     * @param \App\Models\CatalogProduct $product
     * @return array
     */
    private function getProductCategoryIds(CatalogProduct $product): array
    {

        $productId = (int) $product->product_id;

        if (!array_key_exists($productId, $this->productCategoryCache)) {
            $this->productCategoryCache[$productId] = $product->catalog_category_products()
                ->pluck('category_id')
                ->map(fn($id) => (int) $id)
                ->all();
        }

        return $this->productCategoryCache[$productId];

    }

    /**
     * Mapa de ancestrais por categoria: entity_id => [entity_id, pai, avô, ...]
     * Cacheado, invalidado junto com o cache de categorias do catálogo
     * @return array<int, array<int, int>>
     */
    private function getCategoryAncestors(): array
    {
        return $this->serviceCache->remember(
            cacheKey: 'salesrules:category-ancestors',
            tags: ['catalog_category'],
            closure: function () {

                $categories = \App\Models\CatalogCategoryEntity::query()
                    ->get(['entity_id', 'parent_id'])
                    ->keyBy('entity_id');

                $map = [];

                foreach ($categories as $categoryId => $category) {

                    $ancestors = [(int) $categoryId];
                    $parentId = (int) $category->parent_id;
                    $guard = 0;

                    while ($parentId > 0 && isset($categories[$parentId]) && $guard < 50) {
                        $ancestors[] = $parentId;
                        $parentId = (int) $categories[$parentId]->parent_id;
                        $guard++;
                    }

                    $map[(int) $categoryId] = $ancestors;

                }

                return $map;

            }
        );
    }

}
