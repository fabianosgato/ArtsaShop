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
namespace Modules\Review\Http\Controllers\Wsdadm;

use Idea\Framework\Admin\AdminController;
use Idea\Framework\Repository\Reviews\ReviewRepository;
use Illuminate\Support\Facades\Session;

class ReviewsController extends AdminController
{

    // A avaliação é criada pelo cliente no site
    public bool $buttonInsert = false;

    /**
     * Listagem/moderação das avaliações
     * @return \Illuminate\Contracts\View\View
     */
    public function index()
    {
        return view('wsdadm.partials.grids', [
            'componentName' => 'review::grids.review-grid'
        ]);
    }

    /**
     * Visualização da avaliação
     * @param $id
     * @return \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
     */
    public function view($id)
    {

        $review = ReviewRepository::find((int) $id);

        if (!$review) {
            Session::flash('error', "Avaliação inexistente com o ID {$id}!");
            return redirect()->route('wsdadm.reviews');
        }

        return view('wsdadm.partials.forms', [
            'componentName' => 'review::view.review-view',
            'data' => $review->toArray(),
        ]);

    }

}
