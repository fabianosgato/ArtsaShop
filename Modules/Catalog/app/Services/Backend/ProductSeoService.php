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

use App\Models\CatalogProduct;
use Idea\Framework\Repository\Seo\SeoPageRepository;

class ProductSeoService
{

    /**
     * Metodo responsavel por salvar as informações de SEO do produto
     * @param \App\Models\CatalogProduct $catalogProduct
     * @param $payload
     * @return void
     */
    public function saveSeo(CatalogProduct $catalogProduct, $payload): void
    {

        // Salva as informações do SEO do produto
        $seoPage = SeoPageRepository::saveOrUpdateByObject(
            object: 'product',
            objectId: $catalogProduct->product_id,
            seoPageData: [
                'object' => 'product',
                'object_id' => $catalogProduct->product_id,
                'path' => trim("$catalogProduct->slug_key-$catalogProduct->product_id"),
                'title' => $payload['seo']['title'] ?? $catalogProduct->name,
                'title_source' => $payload['seo']['titleSource'] ?? 'manual',
                'description' => $payload['seo']['description'] ?? '',
                'description_source' => $payload['seo']['descriptionSource'] ?? 'manual',
                'change_frequency' => $payload['seo']['changeFrequency'] ?? 'weekly',
                'priority' => $payload['seo']['priority'] ?? 0.5,
                'schema' => $payload['seo']['schema'] ?? '',
                'focus_keyword' => $payload['seo']['focusKeyword'] ?? '',
                'tags' => $payload['seo']['tags'] ?? '',
                'robot_index' => $payload['seo']['robotIndex'] ?? 'index',
                'robot_follow' => $payload['seo']['robotFollow'] ?? 'follow',
                'canonical_url' => url(trim($catalogProduct->slug_key)),
            ]
        );

        if ($seoPage) {

            // Imagem do Produto
            $payload['seo']['metaTags'][] = [
                'name' => 'og:image',
                'value' => $catalogProduct['image']
            ];

            foreach ($payload['seo']['metaTags'] as $idx => $metaTag) {
                if ($metaTag['name'] == 'og:image:alt') {
                    $payload['seo']['metaTags'][$idx]['value'] = $catalogProduct['name'];
                }

                if ($metaTag['name'] == 'og:image:width') {
                    $payload['seo']['metaTags'][$idx]['value'] = 300;
                }

                if ($metaTag['name'] == 'og:image:height') {
                    $payload['seo']['metaTags'][$idx]['value'] = 300;
                }

                if (($metaTag['name'] == 'og:video') && (!empty($catalogProduct->video_url))) {
                    $payload['seo']['metaTags'][$idx]['value'] = $catalogProduct->video_url;
                }

            }

            // Insere/Atualiza as informações das MetaTags
            app(SeoPageRepository::class)
                ->syncMetaTagsByProperty($seoPage->seo_page_id, $payload['seo']['metaTags']);

        }

    }


}
