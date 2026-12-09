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
 ******************************************************
 *
 * @copyright    Copyright (c) Fabiano Gato
 * @author       Fabiano Gato <fabianogattoti@gmail.com>
 *
 */
namespace Modules\Catalog\DTO;

use Idea\Framework\Seo\SeoManager;

final readonly class ProductDetailResponse
{
    public function __construct(
        public ProductDetailDto $product,
        public SeoManager $seoManager,
        public ?\App\Models\CatalogProduct $eloquentModel = null, // Para SEO legacy se necessário
    ) {}

    /**
     * Retorna HTML das meta tags SEO prontas para a view
     */
    public function getSeoHtml(): string
    {
        return $this->seoManager->render();
    }

    /**
     * Retorna o DTO SeoPageData para uso avançado
     */
    public function getSeoData(): ?\Idea\Framework\Seo\Data\SeoPageData
    {
        return $this->seoManager->data();
    }

    /**
     * Compartilha SEO data na view (compatibilidade com HasSeoResponse)
     */
    public function shareSeoToView(): void
    {
        \Illuminate\Support\Facades\View::share('seoData', $this->seoManager->data());
    }
}
