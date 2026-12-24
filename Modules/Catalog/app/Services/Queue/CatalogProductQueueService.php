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
namespace Modules\Catalog\Services\Queue;

use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Idea\Framework\Repository\Catalog\Category\CatalogProductCategoryRepository;
use Idea\Framework\Repository\Catalog\Queue\CatalogProductQueueRepository;
use Modules\Catalog\Services\CatalogCategoryProductService;

class CatalogProductQueueService
{

    /**
     * Adiciona o produto a queue
     *  php artisan module:make-job ProcessCatalogProductQueue Catalog
     *
     * @param int $productId
     * @param string $productSku
     * @param string $productJson
     * @return void
     */
    public function addToQueue(int $productId, string $productSku, string $productJson): void
    {
        // Adiciona o produto a fila de edição
        CatalogProductQueueRepository::saveOrUpdate(
            productId: $productId,
            productSku: $productSku,
            productJson: $productJson,
        );
    }

    /**
     * Realiza o processamento de queues
     * @return void
     * @throws \Exception
     */
    public function processQueue(): void
    {

        // Retorna os produtos na Queue
        $productQueues = CatalogProductQueueRepository::getCatalogQueue();

        // Lista os produtos da Queue
        foreach ($productQueues as $productQueue) {

            // Retorna as informações do produto
            $catalogProduct = CatalogProductsRepository::getProductById(
                productId: $productQueue['product_id']
            );

            // Produto removido/inconsistente: limpa a fila e segue para o próximo
            if (!$catalogProduct) {
                CatalogProductQueueRepository::deleteQueue($productQueue['product_id']);
                continue;
            }

            // Retorna a ultima categoria do produto
            $eavAttributesCategory = CatalogCategoryProductService::getCategoryByAttributeSetId(
                attributeSetId: $catalogProduct->attribute_set_id
            );

            // Tags apenas deste produto
            $tags = [];

            // Valida se o produto possui
            if ($eavAttributesCategory) {

                // Salva a ultima categoria do produto
                $catalogProductCategory = CatalogProductCategoryRepository::saveOrUpdate(
                    catalogProduct: $catalogProduct,
                    attributes: [
                        'category_name' => $eavAttributesCategory->category,
                        'slug_key' => $eavAttributesCategory->slug_key
                    ]
                );

                // Cria uma Tag para o produto baseado na última categoria
                $tags[] = $catalogProductCategory->category_name;

            }

            // Vincula as Tags do produto atual
            foreach ($tags as $tag) {
                CatalogProductsRepository::syncTags($catalogProduct->product_id, $tag);
            }

            // Cria as categorias de produtos
            CatalogCategoryProductService::saveProductCategories(
                productId: $productQueue['product_id'],
                path: $productQueue['attribute_set_name'],
                productSlug: $productQueue['slug_key']
            );

            // Deleta o produto da Queue
            CatalogProductQueueRepository::deleteQueue($productQueue['product_id']);

        }

    }

}
