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

use App\Models\CatalogProductCategory;
use Idea\Framework\Repository\AbstractRepository;

class CatalogProductCategoryRepository extends AbstractRepository
{

    protected static $model = CatalogProductCategory::class;

    /**
     * Salva ou atualiza a relação produto-categoria.
     * Aceita o ID do produto ou um objeto de produto (compatibilidade).
     * @param int|object $catalogProduct
     * @param array $attributes
     * @return CatalogProductCategory|null
     */
    public static function saveOrUpdate(int|object $catalogProduct, $attributes): ?CatalogProductCategory
    {
        $productId = is_object($catalogProduct)
            ? (int) ($catalogProduct->product_id ?? 0)
            : $catalogProduct;

        $result = self::getData()
            ->updateOrCreate(
                attributes: [
                    'product_id' => $productId
                ],
                values: $attributes
            );

        return $result instanceof CatalogProductCategory ? $result : null;

    }

    /**
     * Exclui as relações produto-categoria de um produto.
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
