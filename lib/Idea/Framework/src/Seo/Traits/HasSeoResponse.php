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
namespace Idea\Framework\Seo\Traits;

use Idea\Framework\Contracts\Seo\SeoAware;
use Idea\Framework\Seo\SeoResponse;
use Idea\Framework\Services\ServiceCache;
use Illuminate\Support\Facades\View;

trait HasSeoResponse
{

    protected array $seoContext = [];

    public function setSeoContext(array $context): self
    {
        $this->seoContext = $context;
        return $this;
    }

    /**
     * Retorna as metatags SEO de um produto
     * @param \Idea\Framework\Contracts\Seo\SeoAware|null $entity
     * @return void
     */
    public function getSeoMetaTags(?SeoAware $entity = null): void
    {

        $routeName = request()->route()?->getName() ?? 'unknown';
        $url = request()->fullUrl();

        $entityKey = $entity
            ? get_class($entity) . ':' . $entity->getSeoObject() . ':' . $entity->getSeoObjectId()
            : 'no-entity';

        $seoData = app(ServiceCache::class)->remember(
            cacheKey: 'seo_meta:' . md5($routeName . '|' . $url . '|' . $entityKey),
            tags:['seo-meta'],
            closure: function () use ($entity) {
                return app(SeoResponse::class)->seoData($entity);
            }
        );

        View::share('seoData', $seoData);

    }

}
