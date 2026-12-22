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
use Idea\Framework\Repository\System\SysModuleRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class SysModulesController extends AdminController
{

    public function index()
    {
        return view('wsdadm.partials.grids', ['componentName' => 'system::grids.sys-module-grid']);
    }

    public function insert()
    {
        // Retorna a View
        return view('wsdadm.partials.forms', [
            'componentName' => 'system::form.sys-module-form',
            'data' => []
        ]);

    }

    public function edit($id)
    {

        $sysModule = SysModuleRepository::find((int) $id);

        if (!$sysModule) {
            Session::flash('error', "Módulo inexistente com o ID {$id}!");
            return redirect()->route('wsdadm.sysmodules');
        }

        // Retorna a View
        return view('wsdadm.partials.forms', [
            'componentName' => 'system::form.sys-module-form',
            'data' => $sysModule->toArray()
        ]);

    }

    public function save(Request $request): RedirectResponse
    {
        // Retorna os dados do POST
        $postData = $request->post();

        unset($postData['_token']);

        // Insere/Atualiza o Módulo
        $sysModule = SysModuleRepository::updateOrCreate(
            id: !empty($postData['module_id']) ? (int) $postData['module_id'] : null,
            values: $postData
        );

        if ($sysModule) {
            Session::flash('success', !empty($postData['module_id'])
                ? 'Módulo atualizado com sucesso!'
                : 'Módulo criado com sucesso!');
        } else {
            Session::flash('error', 'Erro ao salvar o Módulo');
        }

        // Redireciona para a listagem padrão
        return redirect()->route('wsdadm.sysmodules');
    }

}
