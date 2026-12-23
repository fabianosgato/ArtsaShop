<?php

namespace Tests\Feature\System;

use App\Models\SysStore;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SystemAdminControllersTest extends TestCase
{

    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Loja necessária para o middleware IdentifyStoreByHost
        SysStore::query()->create([
            'code' => 'default',
            'code_order' => 'D',
            'host' => 'localhost',
            'store_name' => 'Loja Teste',
            'layout' => '1column',
            'is_default' => true,
        ]);

        $this->actingAs(User::factory()->make());
    }

    public function test_edit_redirects_when_record_does_not_exist(): void
    {
        $this->get('/wsdadm/sysstore/edit/999999')
            ->assertRedirect(route('wsdadm.sysstore'));

        $this->get('/wsdadm/sysgroups/edit/999999')
            ->assertRedirect(route('wsdadm.sysgroups'));

        $this->get('/wsdadm/sysusers/edit/999999')
            ->assertRedirect(route('wsdadm.sysusers'));

        $this->get('/wsdadm/sysmodules/edit/999999')
            ->assertRedirect(route('wsdadm.sysmodules'));

        $this->get('/wsdadm/sysmenus/edit/1/999999')
            ->assertRedirect(route('wsdadm.sysmenu', ['moduleId' => 1]));

        $this->get('/wsdadm/product-status/edit/999999')
            ->assertRedirect(route('wsdadm.product-status'));
    }


    public function test_users_save_route_was_removed(): void
    {
        $this->assertFalse(Route::has('wsdadm.sysusers.save'));

        // A URL não chega mais ao controller (405 = método não permitido)
        $this->post('/wsdadm/sysusers/save')->assertStatus(405);
    }

}
