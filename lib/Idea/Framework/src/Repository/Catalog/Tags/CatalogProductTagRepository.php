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

namespace Idea\Framework\Repository\Catalog\Tags;

use App\Models\CatalogProductTag;
use App\Models\CatalogProductTagsEntity;
use Idea\Framework\Repository\AbstractRepository;
use Illuminate\Support\Str;

class CatalogProductTagRepository extends AbstractRepository
{

    protected static $model = CatalogProductTag::class;

    /**
     * Sincroniza as tags do produto
     * @param $productId
     * @param $tagName
     * @return void
     */
    public static function syncTags($productId, $tagName): void
    {
        // Salva a Tag para o produto
        self::saveTagToProduct(
            productId:$productId,
            tagName: $tagName
        );
    }

    public static function getOptions(): array
    {
        return self::loadModel()::query()
            ->orderBy('tag_name')
            ->pluck('tag_name', 'tag_id')
            ->toArray();
    }

    public static function getTagsByProductId(int $productId)
    {

        $tags = self::loadModel()::query()
            ->select(['tag_name', 'slug_key'])
            ->join(
                table: 'catalog_product_tags_entity',
                first: 'catalog_product_tags_entity.tag_id',
                operator: '=',
                second: 'catalog_product_tags.tag_id'
            )
            ->where(
                column: 'catalog_product_tags_entity.product_id',
                operator: '=',
                value: $productId
            );

        if ($tags->exists())
            return $tags->get();

        return null;

    }

    /**
     * Cria a tag de produtos
     * @param string $name
     * @return \App\Models\CatalogProductTag|null
     */
    public static function firstOrCreateByName(string $name): ?CatalogProductTag
    {

        // Verifica se a tag exsite
        $catalogProductTag = self::getData()->where(
            column: 'slug_key',
            operator: '=',
            value: Str::slug($name)
        );

        // Se nao existir, cria a tag
        if (!$catalogProductTag->exists()) {
            $catalogProductTag = self::loadModel()::query()->firstOrCreate([
                'slug_key' => Str::slug($name),
            ], [
                'slug_key' => Str::slug($name),
                'tag_name' => $name,
            ]);

            return $catalogProductTag instanceof CatalogProductTag ? $catalogProductTag : null;

        }

        return $catalogProductTag->first();

    }

    public static function saveTagToProduct($productId, $tagName): void
    {

        // Cria e Retorna as informações da Tag
        $catalogProductTag = self::firstOrCreateByName($tagName);

        // Interrompe quando a Tag não pôde ser criada/encontrada
        if (!$catalogProductTag) {
            return;
        }

        // Cria a relacao do produto com a tag
        CatalogProductTagsEntity::query()->firstOrCreate([
            'product_id' => $productId,
            'tag_id' => $catalogProductTag->tag_id
        ]);

    }

    /**
     * Exclui as relações do produto com tags.
     * @param int $productId
     * @return void
     */
    public static function deleteProductTags(int $productId): void
    {
        CatalogProductTagsEntity::query()
            ->where('product_id', '=', $productId)
            ->delete();
    }


}
