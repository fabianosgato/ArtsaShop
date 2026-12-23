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
namespace Idea\Framework\Seo;

use App\Models\CatalogProduct;
use Idea\Framework\Contracts\Seo\SeoAware;
use Idea\Framework\Repository\Seo\SeoPageImageRepository;
use Idea\Framework\Repository\Seo\SeoPageRepository;
use Idea\Framework\Seo\Data\SeoPageData;
use Idea\Framework\Seo\Factories\SeoPageDataFactory;

class SeoResponse
{

    public function seoData(?SeoAware $entity = null)
    {

        if ($entity) {
            $seo = SeoPageRepository::getSeoFor($entity);
        }

        if (!isset($seo) || !$seo) {
            return new SeoPageData(
                title: $entity?->getDefaultTitle() ?? config('app.name'),
                description: $entity?->getDefaultDescription() ?? '',
                canonicalUrl: url()->current(),
                noIndex: $entity?->getDefaultNoIndex() ?? false,
                noFollow: $entity?->getDefaultNoFollow() ?? false,
            );
        }

        $seoArray = [
            'meta_title' => $seo->title,
            'meta_description' => $seo->description,
            'canonical_url' => $seo->canonical_url,
            'no_index' => $seo->robot_index === 'noindex',
            'no_follow' => $seo->robot_follow === 'nofollow',
            'priority' => $seo->priority,
            'change_frequency' => $seo->change_frequency,
            'updated_at' => $seo->updated_at,
            'schema' => $seo->schema ?? null,
        ];

        foreach ($seo->metaTags()->get() as $tag) {

            $metaTagName = $tag->metaTagName()->first();

            if (!$metaTagName) {
                continue;
            }

            $seoArray[$metaTagName->property] = $tag->content;
        }

        $seoData = SeoPageDataFactory::fromArray($seoArray);

        if ($seo->object == 'product' && $entity instanceof CatalogProduct) {

            $seoData->productName = $entity->name;
            $seoData->productDescription = $entity->description;

            $seoData->productImage = $entity->image;
            $seoData->productSku = $entity->sku;
            $seoData->brand = $entity->brand_name;

            $seoData->image = $entity->image;
            $seoData->price = $entity->final_price;
            $seoData->currency = 'BRL';
            $seoData->inStock = $entity->qty > 0;

            // Valida se o produto possui video
            if (!empty($entity->video_url)) {
                $seoData->ogVideo = $entity->video_url;
            }

        } elseif ($seo->object == 'category' || $seo->object == 'brand') {

            if (!empty($this->seoContext['category_products'])) {
                $seoData->categoryProducts = $this->seoContext['category_products'];
            }

        }

        // Imagem OG cadastrada no admin (seo_page_images) tem prioridade
        $ogImage = SeoPageImageRepository::findByPage((int) $seo->seo_page_id, 'og');

        if ($ogImage && !empty($ogImage->src)) {
            $seoData->ogImages = [$ogImage->src];
            $seoData->image = $ogImage->src;
        }

        return $seoData;

    }

}
