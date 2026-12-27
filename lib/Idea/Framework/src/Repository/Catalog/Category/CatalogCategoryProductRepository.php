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
namespace Idea\Framework\Repository\Catalog\Category;

use App\Models\CatalogCategoryProduct;
use Idea\Framework\IdeaDebug;
use Idea\Framework\Repository\AbstractRepository;

class CatalogCategoryProductRepository extends AbstractRepository
{
    protected static $model = CatalogCategoryProduct::class;

    public function saveCategoryProduct(int $categoryId, int $productId, int $position): void
    {

        $exists = self::getData()->where(
            column: 'category_id',
            operator: '=',
            value: $categoryId
        )->where(
            column: 'product_id',
            operator: '=',
            value: $productId
        )->exists();

        if (!$exists) {
            self::getData()->insert([
                'category_id' => $categoryId,
                'product_id' => $productId,
                'position' => $position
            ]);

            IdeaDebug::dump([
                'category_id' => $categoryId,
                'product_id' => $productId,
                'position' => $position
            ]);

        }

    }

    /**
     * Retorna os IDs de categorias (indexados por category_id) que possuem produtos.
     * @param array $categoryIds
     * @return array
     */
    public static function getCategoryIdsWithProducts(array $categoryIds): array
    {
        if (empty($categoryIds)) {
            return [];
        }

        return self::getData()
            ->whereIn('category_id', $categoryIds)
            ->pluck('category_id')
            ->flip()
            ->all();
    }

    /**
     * Exclui as relações categoria-produto de uma categoria.
     * @param int $categoryId
     * @return void
     */
    public static function deleteByCategoryId(int $categoryId): void
    {
        self::getData()
            ->where('category_id', '=', $categoryId)
            ->delete();
    }

    /**
     * Exclui as relações categoria-produto de um produto.
     * @param int $productId
     * @return void
     */
    public static function deleteByProductId(int $productId): void
    {
        self::getData()
            ->where('product_id', '=', $productId)
            ->delete();
    }
}
