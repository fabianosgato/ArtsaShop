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
use Idea\Framework\Repository\System\SysModuleMenuRepository;
use Idea\Framework\Repository\System\SysModuleRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class SysModuleMenusController extends AdminController
{

    /**
     * Display a listing of the resource.
     */
    public function index($moduleId)
    {

        // Retorna o Modulo do Menu de Acesso
        $module = SysModuleRepository::find((int) $moduleId);

        if (!$module) {
            Session::flash('error', 'Módulo não foi definido!');
            return redirect()->route('wsdadm.sysmodules');
        }

        View::share('actionInsert', route(
            name:'wsdadm.sysmenu.insert',
            parameters:[
                'moduleId' => $module->module_id
            ]
        ));

        return view('system::sysmodulemenus.grid', [
            'moduleId' => $module->module_id,
            'moduleName' => $module->module_name,
        ]);

    }

    /**
     * Show the form for creating a new resource.
     */
    public function insert($moduleId)
    {
        return view('wsdadm.partials.forms', [
            'componentName' => 'system::form.sys-module-menu-form',
            'data' => [
                'module_id' => $moduleId
            ],
            'params' => [
                'moduleId' => $moduleId,
            ],
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($moduleId, $id)
    {

        // Busca pelo registro
        $sysModuleMenu = SysModuleMenuRepository::find((int) $id);

        if (!$sysModuleMenu) {
            Session::flash('error', "Menu inexistente com o ID {$id}!");
            return redirect()->route('wsdadm.sysmenu', ['moduleId' => $moduleId]);
        }

        View::share('moduleId', $moduleId);

        return view('wsdadm.partials.forms', [
            'componentName' => 'system::form.sys-module-menu-form',
            'data' => $sysModuleMenu->toArray(),
            'params' => [
                'moduleId' => $moduleId,
            ],
        ]);

    }

    /**
     * Store a newly created resource in storage.
     */
    public function save(Request $request): RedirectResponse
    {

        // Retorna os dados do POST
        $postData = $request->post();

        unset($postData['_token']);

        $moduleId = $postData['module_id'] ?? null;

        if (!$moduleId) {
            Session::flash('error', 'Módulo não informado!');
            return redirect()->route('wsdadm.sysmodules');
        }

        // Insere/Atualiza o Menu
        $sysModuleMenu = SysModuleMenuRepository::updateOrCreate(
            id: !empty($postData['module_menu_id']) ? (int) $postData['module_menu_id'] : null,
            values: $postData
        );

        if ($sysModuleMenu) {
            Session::flash('success', !empty($postData['module_menu_id'])
                ? 'Menu atualizado com sucesso!'
                : 'Menu criado com sucesso!');
        } else {
            Session::flash('error', 'Erro ao salvar o Menu');
        }

        // Redireciona para o grid de menus
        return redirect()->route('wsdadm.sysmenu', ['moduleId' => $moduleId]);

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        //
    }
}
