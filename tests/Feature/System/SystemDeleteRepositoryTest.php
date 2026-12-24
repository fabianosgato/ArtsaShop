<?php

namespace Tests\Feature\System;

use App\Models\CatalogProductStatus;
use App\Models\SysGroup;
use App\Models\SysModule;
use App\Models\User;
use Idea\Framework\Repository\Catalog\Status\CatalogProductStatusRepository;
use Idea\Framework\Repository\System\SysGroupRepository;
use Idea\Framework\Repository\System\SysModuleRepository;
use Idea\Framework\Repository\System\SysUserRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SystemDeleteRepositoryTest extends TestCase
{

    use DatabaseTransactions;

    private function makeGroup(string $name = 'Grupo'): SysGroup
    {
        return SysGroup::query()->create(['group_name' => $name, 'status' => 1]);
    }

    private function makeUser(SysGroup $group, string $email = 'u@exemplo.com'): User
    {
        return User::query()->create([
            'name' => 'Usuário',
            'email' => $email,
            'password' => Hash::make('senha'),
            'group_id' => $group->group_id,
            'status' => true,
        ]);
    }

    /**
     * Cria um módulo com um menu (FK de sys_group_profile)
     */
    private function makeMenu(): int
    {
        $module = SysModule::query()->create([
            'module_name' => 'Módulo ' . uniqid(),
            'icon' => 'x',
            'route_prefix' => 'teste',
            'status' => 1,
        ]);

        return DB::table('sys_modules_menus')->insertGetId([
            'module_id' => $module->module_id,
            'menu_name' => 'Menu Teste',
            'access_type' => 'admin',
            'is_visible' => 1,
            'status' => 1,
        ]);
    }

    public function test_delete_group_blocks_when_users_exist(): void
    {
        $group = $this->makeGroup();
        $this->makeUser($group);

        $this->expectException(\RuntimeException::class);

        SysGroupRepository::deleteGroup($group->group_id);
    }

    public function test_delete_group_removes_profiles(): void
    {
        $group = $this->makeGroup('Grupo Sem Usuários');
        $menuId = $this->makeMenu();

        DB::table('sys_group_profile')->insert([
            'group_id' => $group->group_id,
            'module_menu_id' => $menuId,
        ]);

        $this->assertTrue(SysGroupRepository::deleteGroup($group->group_id));

        $this->assertDatabaseMissing('sys_group', ['group_id' => $group->group_id]);
        $this->assertDatabaseMissing('sys_group_profile', ['group_id' => $group->group_id]);
    }

    public function test_delete_user_removes_tokens(): void
    {
        $group = $this->makeGroup();
        $user = $this->makeUser($group);

        $user->tokens()->create([
            'name' => 'token',
            'token' => hash('sha256', 'abc'),
            'abilities' => ['*'],
        ]);

        $this->assertTrue(SysUserRepository::deleteUser($user->user_id));

        $this->assertDatabaseMissing('sys_users', ['user_id' => $user->user_id]);
        $this->assertDatabaseMissing('sys_personal_access_tokens', ['tokenable_id' => $user->user_id]);
    }

    public function test_delete_status_blocks_when_products_exist(): void
    {
        $status = CatalogProductStatus::query()->create([
            'status' => 'Status Teste',
            'status_key' => 'status-teste',
        ]);

        Schema::disableForeignKeyConstraints();

        try {
            DB::table('catalog_product')->insert([
                'status_id' => $status->status_id,
                'sku' => 'SKU-STATUS',
                'name' => 'Produto',
                'description' => '',
                'short_description' => '',
                'slug_key' => 'produto-status',
                'qty' => 0,
                'weight' => 0,
                'volume_weight' => 0,
                'height' => 0,
                'width' => 0,
                'length' => 0,
            ]);
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->expectException(\RuntimeException::class);

        CatalogProductStatusRepository::deleteStatus($status->status_id);
    }

    public function test_delete_module_removes_menus_and_permissions(): void
    {
        $module = SysModule::query()->create([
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

        DB::table('sys_group_profile')->insert([
            'group_id' => $this->makeGroup('Grupo Permissões')->group_id,
            'module_menu_id' => $menuId,
        ]);

        $this->assertTrue(SysModuleRepository::deleteModule($module->module_id));

        $this->assertDatabaseMissing('sys_modules', ['module_id' => $module->module_id]);
        $this->assertDatabaseMissing('sys_modules_menus', ['module_menu_id' => $menuId]);
        $this->assertDatabaseMissing('sys_group_profile', ['module_menu_id' => $menuId]);
    }

}
