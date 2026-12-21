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

namespace Modules\Carriers\Http\Controllers\Wsdadm;

use Idea\Framework\Admin\AdminController;
use Idea\Framework\Repository\System\SysCarrierRepository;
use Illuminate\Support\Facades\Session;

class CarriersController extends AdminController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('wsdadm.partials.grids', [
            'componentName' => 'carriers::grids.carrier-grid'
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {

        $sysCarrier = SysCarrierRepository::find($id);

        if ($sysCarrier) {
            // Retorna a View
            return view('wsdadm.partials.forms', [
                'componentName' => 'carriers::form.carrier-form',
                'data' => $sysCarrier->toArray()
            ]);
        }

        Session::flash('error', 'Transportadora não definida ou não existe mais');

        return redirect()->route('wsdadm.carriers');

    }

    public function insert()
    {
        return view('wsdadm.partials.forms', [
            'componentName' => 'carriers::form.carrier-form',
            'data' => []
        ]);
    }
}
