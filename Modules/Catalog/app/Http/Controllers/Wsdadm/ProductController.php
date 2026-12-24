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
namespace Modules\Catalog\Http\Controllers\Wsdadm;

use Idea\Framework\Admin\AdminController;
use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Idea\Framework\Repository\Catalog\Media\CatalogProductMediaRepository;
use Idea\Framework\Repository\Eav\EavAttributeSetRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class ProductController extends AdminController
{

    public function __construct(
        protected CatalogProductsRepository $catalogProductsRepository,
    )
    {
        parent::__construct();
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('wsdadm.partials.grids', [
            'componentName' => 'catalog::products.grids.catalog-product-grid'
        ]);
    }

    /**
     * Action que mostra as informações do produto
     * @param $id
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
     */
    public function show($id)
    {

        // Retorna as informações do produto
        $catalogProduct = $this->catalogProductsRepository->getProductById($id);

        if (!$catalogProduct) {

            Session::flash('error', "Produto inexistente com o ID $id!");

            return redirect()->route('wsdadm.catalog.products');

        }

        return view('catalog::wsdadm.products.show', [
            'catalogProduct' => $catalogProduct,
        ]);

    }

    /**
     * Metodo Action usado para edicao do produto
     */
    public function edit($id)
    {

        // Retorna as informações do produto
        $catalogProduct = $this->catalogProductsRepository->getProductById($id);

        if (!$catalogProduct) {

            // Cria a mensagem
            Session::flash('error', "Produto inexistente com o ID $id!");

            // Redireciona para listagem de produtos
            return redirect()->route('wsdadm.catalog.products');

        }

        // Retorna a View
        return view('wsdadm.partials.forms', [
            'componentName' => 'catalog::products.form.catalog-product-form',
            'data' => $catalogProduct->toArray()
        ]);

    }

    /**
     * Metodo usado para edicao do produto
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function insert()
    {
        // Retorna a View
        return view('wsdadm.partials.forms', [
            'componentName' => 'catalog::products.form.catalog-product-form',
            'data' => [
                'attribute_set_id' => EavAttributeSetRepository::getDefaultAttributeId()
            ]
        ]);

    }

    /**
     * Metodo responsavel por atualizar a ordenação das imagens de um produto
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function reorderImages(Request $request)
    {

        // Retorna a lista de imagens (array)
        $images = (array) $request->input('ordered_ids', []);

        if (count($images) > 0) {

            foreach ($images as $order => $mediaId) {

                CatalogProductMediaRepository::saveSortOrderImage(
                    mediaId: intval($mediaId),
                    sortOrder:$order
                );

            }

        }

        return response()->json([
            'success' => true,
            'media' => $images
        ]);

    }

}
