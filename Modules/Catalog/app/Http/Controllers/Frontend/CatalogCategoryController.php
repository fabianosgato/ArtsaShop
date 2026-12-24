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
use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Idea\Framework\Repository\Catalog\Category\CatalogCategoryRepository;
use Idea\Framework\Seo\Traits\HasSeoResponse;

class CatalogCategoryController extends Controller
{

    use HasSeoResponse;

    public function __construct(
        protected CatalogCategoryRepository $catalogCategoryRepository,
        protected CatalogProductsRepository $catalogProductsRepository,
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(int $categoryId)
    {

        // Retorna a Categoria do sistema
        $catalogCategory = $this->catalogCategoryRepository->getCategoryById($categoryId);

        if ($catalogCategory) {

            // Valida se há preços no request
            $prices = request()->input('prices', []);

            // Retorna os produtos da Categoria
            $products = $this->catalogProductsRepository->getProductsByCategoryPagination(
                categoryId: $catalogCategory->entity_id,
                perPage: 44,
                priceRange:$prices
            );

            $productsSchema = array_map(
                fn ($product) => [
                    'url' => url($product->slug_key),
                    'name' => $product->name ?? null,
                    'image' => $product->image ?? null,
                ],
                array_slice($products->items(), 0, 15)
            );

            // MetaTags da página
            $this->setSeoContext([
                'category_products' => $productsSchema
            ])->getSeoMetaTags($catalogCategory);

            // Compartilha os dados da Categoria
            view()->share('category', $catalogCategory);

            // Retorna as informações para a View
            return view('catalog::frontend.category-products', [
                'category' => $catalogCategory,
                'products' => $products,
            ]);

        }

        // Categoria inexistente
        abort(404);

    }

}
