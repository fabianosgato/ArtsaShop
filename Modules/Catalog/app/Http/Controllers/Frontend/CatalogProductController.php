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
namespace Modules\Catalog\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Modules\Catalog\Services\Frontend\ProductDetailFacade;

class CatalogProductController extends Controller
{

    public function __construct(
        protected ProductDetailFacade $productDetailFacade
    )
    {
    }

    public function index(int $productId)
    {

        // Obtém resposta completa: Produto (DTO) + SEO (SeoManager) - tudo cacheado
        $response = $this->productDetailFacade->getProductDetail($productId);

        if (!$response) {
            abort(404);
        }

        // Compartilha SEO data na view (para blade/layout se necessário)
        $response->shareSeoToView();

        // Retorna via Inertia (Vue) - passa o DTO tipado com imagens
        return Inertia::render('Catalog::ProductPage', [
            'title' => $response->product->getName(),  // Adiciona title para o layout
            'product' => $response->product,
            'seoHtml' => $response->getSeoHtml(),
        ]);
    }

}
