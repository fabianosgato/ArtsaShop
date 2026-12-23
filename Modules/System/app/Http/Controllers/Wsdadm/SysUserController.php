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
namespace Modules\System\Http\Controllers\Wsdadm;

use Idea\Framework\Admin\AdminController;
use Idea\Framework\Repository\System\SysUserRepository;
use Illuminate\Support\Facades\Session;

class SysUserController extends AdminController
{

    public function index()
    {
        return view('wsdadm.partials.grids', [
            'componentName' => 'system::grids.sys-user-grid'
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        // Retorna o usuário do sistema
        $sysUser = SysUserRepository::find((int) $id);

        if (!$sysUser) {
            Session::flash('error', "Usuário inexistente com o ID $id!");
            return redirect()->route('wsdadm.sysusers');
        }

        // Retorna a View
        return view('wsdadm.partials.forms', [
            'componentName' => 'system::form.sys-user-form',
            'data' => $sysUser->toArray()
        ]);
    }

    public function insert()
    {
        return view('wsdadm.partials.forms', [
            'componentName' => 'system::form.sys-user-form',
            'data' => []
        ]);
    }

}
