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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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

    public function save(Request $request)
    {

        // Retorna os dados do POST
        $postData = $request->post();

        unset($postData['_token']);

        // Senha vazia não é alterada
        if (empty($postData['password'])) {
            unset($postData['password']);
        } else {
            $postData['password'] = Hash::make($postData['password']);
        }

        if (!empty($postData['user_id'])) {

            // Atualiza os dados do usuario
            SysUserRepository::update((int) $postData['user_id'], $postData);

            Session::flash('success', 'Usuário atualizado com sucesso!');

        } else {

            SysUserRepository::getData()->create($postData);

            Session::flash('success', 'Usuário criado com sucesso!');
        }

        // Redireciona para o grid de usuários
        return redirect()->route('wsdadm.sysusers');

    }

}
