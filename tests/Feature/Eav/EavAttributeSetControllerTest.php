<?php

namespace Tests\Feature\Eav;

use App\Models\SysStore;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EavAttributeSetControllerTest extends TestCase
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
    }

    public function test_save_updates_the_attribute_set(): void
    {
        $setId = DB::table('eav_attributes_set')->insertGetId([
            'attribute_set_key' => 'set-save',
            'attribute_set_name' => 'Set Save',
        ]);

        $this->actingAs(User::factory()->make())
            ->post('/wsdadm/eav/attributeset/save', [
                'attribute_set_id' => $setId,
                'attribute_set_key' => 'set-save-editado',
                'attribute_set_name' => 'Set Save Editado',
            ])
            ->assertRedirect(route('wsdadm.eav.attributeset'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('eav_attributes_set', [
            'attribute_set_id' => $setId,
            'attribute_set_key' => 'set-save-editado',
            'attribute_set_name' => 'Set Save Editado',
        ]);
    }

    public function test_save_without_id_redirects_with_error(): void
    {
        $this->actingAs(User::factory()->make())
            ->post('/wsdadm/eav/attributeset/save', [])
            ->assertRedirect(route('wsdadm.eav.attributeset'))
            ->assertSessionHas('error');
    }

    public function test_attributes_redirects_to_attribute_list(): void
    {
        $this->actingAs(User::factory()->make())
            ->get('/wsdadm/eav/attributeset/attributes/1')
            ->assertRedirect(route('wsdadm.eav.attribute', ['attributeSetId' => 1]));
    }

}
