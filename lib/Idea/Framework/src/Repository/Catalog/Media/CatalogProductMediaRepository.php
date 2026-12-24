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

namespace Idea\Framework\Repository\Catalog\Media;

use App\Models\CatalogProductMedia;
use Idea\Framework\Repository\AbstractRepository;
use Idea\Framework\Repository\Catalog\Product\CatalogProductsWriteRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class CatalogProductMediaRepository extends AbstractRepository
{

    // Inicializa a Classe
    protected static $model = CatalogProductMedia::class;

    /**
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public static function getData(): Builder
    {
        return self::loadModel()::query();
    }

    /**
     * Exclui as imagens do produto
     * @param int $productId
     * @return void
     */
    public static function deleteImagesProduct(int $productId): void
    {

        // Deleta as imagens do produto
        self::getData()->where(
            column: 'product_id',
            operator: '=',
            value: $productId
        )->delete();

    }

    /**
     * Retorna as imagens do produto
     * @param $productId
     * @return \Illuminate\Database\Eloquent\Collection|null
     */
    public static function getProductImages($productId)
    {

        // Inicializa a query
        $query = self::getData();

        // Filtra pelo Produto
        $query->where(
            column: 'product_id',
            operator: '=',
            value: $productId
        );

        if ($query->exists())
            return $query
                ->orderBy('sort_order')
                ->get();

        return null;

    }

    /**
     * Atualiza a imagem de um produto
     * @param $mediaData
     * @return \App\Models\CatalogProductMedia|null
     */
    public static function updateProductMedia($mediaData): ?CatalogProductMedia
    {
        $catalogProductMedia = self::getData()->updateOrCreate(
            attributes: [
                'media_id' => $mediaData['media_id'] ?? null
            ],
            values: $mediaData
        );

        return $catalogProductMedia instanceof CatalogProductMedia ? $catalogProductMedia : null;

    }

    /**
     * Retorna as imagens do produto
     *      product_main: Imagem padrão do produto
     *      product_page: Imagem na página do produto
     *      product_sharing: Imagem de compartilhamento (WhatsApp)
     *      product_listing: Listagem do produto
     *      product_thumbnail: Thumbnail do produto
     *
     * @param object $product
     * @return array
     */
    public static function getProductImagesData(object $product) : array
    {

        $contexts = [
            0 => "",
            1 => " — Detalhe da Marca $product->brand_name",
            2 => " — Categoria $product->attribute_set_name",
            3 => " — Especificações Técnicas e Modelo $product->sku",
            4 => " — Vista Lateral e Acabamento",
            5 => " — Aplicação e uso"
        ];

        $images = [];
        $productImages = CatalogProductMediaRepository::getProductImagesArray($product->product_id);

        foreach ($productImages as $index => $productImage) {

            $suffix = $contexts[$index] ?? " - Foto $index $product->brand_name";
            $shortName = Str::words($product->name, 5, '');
            $altText = "$shortName$suffix";

            // Extrai URL base removendo sufixo de tamanho (_product_main.webp, etc.)
            $baseUrl = preg_replace('/_product_(main|page|sharing|listing|thumbnail)\.webp$/', '', $productImage['media_url']);

            // Gera URLs para cada tamanho usando as chaves do config
            $imageData = [
                'product_main' => $baseUrl,
                'product_page' => $baseUrl,
                'product_sharing' => $baseUrl,
                'product_listing' => $baseUrl,
                'product_thumbnail' => $baseUrl,
                'alt' => Str::limit($altText, 125)
            ];

            if ($index === 0) {
                $images['default'] = $imageData;
            } else {
                $images["image_$index"] = $imageData;
            }

        }

        return $images;

    }

    /**
     * Retorna as imagens do produto no formato de array
     * @param $productId
     * @return array
     */
    public static function getProductImagesArray($productId): array
    {

        $query = self::getProductImages($productId);

        if ($query) {
            return $query->toArray();

        }

        return [];

    }

    /**
     * Atualiza a ordenação das imagens/media do produto
     * @param int $mediaId
     * @param int $sortOrder
     * @return void
     */
    public static function saveSortOrderImage(int $mediaId, int $sortOrder): void
    {
        // Atualiza a ordenação das imagens do produto
        self::getData()->updateOrCreate(
            attributes: [
                'media_id' => $mediaId
            ],
            values: [
                'sort_order' => $sortOrder
            ]
        );

    }


    public static function updateImageProduct($productId, $images): void
    {
        app(CatalogProductsWriteRepository::class)->updateProductImage(
            productId: (int) $productId,
            image: $images['image'] ?? null,
            thumbnail: $images['thumbnail'] ?? null
        );
    }

}

