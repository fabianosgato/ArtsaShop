<?php

namespace Tests\Feature\System;

use App\Models\SysGroup;
use App\Models\SysModule;
use App\Models\User;
use Idea\Framework\Admin\Components\MenuBuilderComponent;
use Idea\Framework\Admin\Navigation\NavigationManager;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class MenuBuilderTest extends TestCase
{

    use DatabaseTransactions;

    public function test_menu_builder_renders_without_modules(): void
    {
        // Antes: foreach(null) quebrava o admin
        Livewire::test(MenuBuilderComponent::class)->assertOk();
    }

    public function test_menu_includes_module_with_permitted_menu(): void
    {
        [$module, $menuId] = $this->makeModuleWithMenu('reports.index');

        $items = NavigationManager::getMenuItems();

        $this->assertArrayHasKey('menu_' . $module->module_id, $items);
        $this->assertArrayHasKey('submenu_' . $menuId, $items['menu_' . $module->module_id]['submenu']);
    }

    public function test_menu_skips_menu_with_missing_route(): void
    {
        [$module] = $this->makeModuleWithMenu('rota.inexistente');

        $items = NavigationManager::getMenuItems();

        $this->assertArrayNotHasKey('menu_' . $module->module_id, $items);
    }

    /**
     * Cria grupo + usuário logado + módulo + menu permitido
     * @return array{SysModule,int}
     */
    private function makeModuleWithMenu(string $menuLink): array
    {
        $group = SysGroup::query()->create([
            'group_name' => 'Administradores',
            'status' => 1,
        ]);

        $user = User::query()->create([
            'name' => 'Admin',
            'email' => 'admin-' . uniqid() . '@exemplo.com',
            'password' => Hash::make('senha'),
            'group_id' => $group->group_id,
            'status' => true,
        ]);

        $this->actingAs($user);

        $module = SysModule::query()->create([
            'module_name' => 'Módulo Teste ' . uniqid(),
            'icon' => '',
            'route_prefix' => 'reports.index',
            'status' => 1,
        ]);

        $menuId = DB::table('sys_modules_menus')->insertGetId([
            'module_id' => $module->module_id,
            'menu_name' => 'Relatórios',
            'access_type' => 'wsdadm/reports',
            'menu_link' => $menuLink,
            'menu_order' => 1,
            'is_visible' => 1,
            'status' => 1,
        ]);

        DB::table('sys_group_profile')->insert([
            'group_id' => $group->group_id,
            'module_menu_id' => $menuId,
            'view' => 1,
        ]);

        return [$module, $menuId];
    }

}
