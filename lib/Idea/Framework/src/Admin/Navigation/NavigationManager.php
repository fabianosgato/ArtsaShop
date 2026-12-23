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
namespace Idea\Framework\Admin\Navigation;

use App\Models\SysModulesMenu;
use Idea\Framework\Admin\Permissions;
use Idea\Framework\Repository\System\SysModuleRepository;
use Illuminate\Support\Facades\Route;

class NavigationManager
{

    /**
     * Este método retorna itens de menu dependendo se o usuario está conectado ou não.
     */
    public static function getMenuItems(): array
    {

        $menuData = [];

        // Rota atual (null fora do contexto web)
        $currentRouteName = request()->route()?->getName();

        // Seleciona todos os modulos do sistema que estao ativos
        $modules = SysModuleRepository::getModules() ?? collect();

        foreach ($modules as $module) {

            // Submenus permitidos do módulo
            $submenu = [];
            $moduleOpen = false;

            // Query que retorna todos os Submenus de cada Modulo
            $menus = SysModulesMenu::all()
                ->where('module_id', $module['module_id'])
                ->where('status', true)
                ->where('is_visible', true)
                ->sortBy('menu_order');

            foreach ($menus as $menu) {

                // Valida a permissão do usuário
                $permission = app(Permissions::class)->checkPermissions(
                    moduleMenuId: $menu['module_menu_id'],
                    action: 'view'
                );

                if (!$permission) {
                    continue;
                }

                // Ignora menus com rota inexistente
                if (!Route::has($menu['menu_link'])) {
                    continue;
                }

                $isActive = $menu['menu_link'] === $currentRouteName;

                if ($isActive) {
                    $moduleOpen = true;
                }

                // Submenus dos Módulos
                $submenu["submenu_{$menu['module_menu_id']}"] = [
                    'key' => $menu['menu_link'],
                    'text' => $menu['menu_name'],
                    'url' => route($menu['menu_link']),
                    'class' => $isActive ? 'dy-active' : '',
                ];

            }

            // Só exibe o módulo quando há algum submenu permitido
            if (empty($submenu)) {
                continue;
            }

            $menuData['menu_' . $module['module_id']] = [
                'key' => 'menu_' . $module['module_id'],
                'text' => $module['module_name'],
                'url' => strtolower($module['module_name']),
                'status' => $moduleOpen ? 'open' : 'close',
                'icon' => $module['icon'] == '' ? 'fa fa-table' : $module['icon'],
                'submenu' => $submenu,
            ];

        }

        return $menuData;

    }

}
