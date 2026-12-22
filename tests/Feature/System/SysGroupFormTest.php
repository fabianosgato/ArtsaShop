<?php

namespace Tests\Feature\System;

use App\Models\SysGroup;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\System\Livewire\Form\SysGroupForm;
use ReflectionMethod;
use Tests\TestCase;

class SysGroupFormTest extends TestCase
{

    use DatabaseTransactions;

    public function test_unchecked_permissions_are_removed(): void
    {
        $group = SysGroup::query()->create([
            'group_name' => 'Grupo Teste',
            'status' => 1,
        ]);

        // Menu real (FK de sys_group_profile.module_menu_id)
        $module = \App\Models\SysModule::query()->create([
            'module_name' => 'Módulo Teste',
            'icon' => 'x',
            'route_prefix' => 'teste',
            'status' => 1,
        ]);

        $menuId = DB::table('sys_modules_menus')->insertGetId([
            'module_id' => $module->module_id,
            'menu_name' => 'Menu Teste',
            'access_type' => 'admin',
            'is_visible' => 1,
            'status' => 1,
        ]);

        // Permissão existente que não está mais no form
        DB::table('sys_group_profile')->insert([
            'group_id' => $group->group_id,
            'module_menu_id' => $menuId,
            'view' => 1,
        ]);

        $component = Livewire::test(SysGroupForm::class, [
            'data' => $group->toArray(),
            'params' => [],
        ]);

        (new ReflectionMethod($component->instance(), 'saveData'))
            ->invoke($component->instance(), [
                'group_id' => $group->group_id,
                'group_name' => 'Grupo Teste',
                'status' => 1,
                'sys_group_permissions' => [],
            ]);

        $this->assertDatabaseMissing('sys_group_profile', [
            'group_id' => $group->group_id,
        ]);
    }

}
