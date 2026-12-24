<?php

namespace Tests\Feature\Eav;

use App\Models\SysStore;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Eav\Livewire\Form\EavAttributeSetForm;
use Tests\TestCase;

class EavAttributeSetFormLivewireTest extends TestCase
{

    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $store = SysStore::query()->firstOrCreate(
            ['code' => 'default'],
            [
                'code_order' => 'D',
                'host' => 'localhost',
                'store_name' => 'Loja Teste',
                'layout' => '1column',
                'is_default' => true,
            ]
        );

        // currentStore é necessário por updateAttributeSet() ao criar um novo grupo
        $this->app->instance('currentStore', $store);
    }

    public function test_creates_attribute_set_from_form_and_inherits_system_attributes(): void
    {
        // Cadastra um atributo de sistema
        $attributeId = DB::table('eav_attributes')->insertGetId([
            'attribute_code' => 'sistema-cor',
            'attribute_label' => 'Cor do Sistema',
            'note' => '',
            'is_system' => true,
            'is_global' => true,
            'is_filterable' => true,
        ]);

        // Cria um grupo de atributos existente (ID 1) para vincular o atributo
        $defaultSetId = DB::table('eav_attributes_set')->insertGetId([
            'attribute_set_key' => 'set-default',
            'attribute_set_name' => 'Set Default',
            'status' => true,
        ]);

        // Vincula o atributo de sistema ao grupo padrão (para gerar a linha em eav_entity_attribute)
        DB::table('eav_entity_attribute')->insert([
            'attribute_set_id' => $defaultSetId,
            'attribute_id' => $attributeId,
            'frontend_input' => 'text',
            'sort_order' => 0,
            'is_visible' => true,
            'is_searchable' => true,
            'is_required' => false,
            'default_value' => null,
            'values' => null,
        ]);

        $this->actingAs(User::factory()->make())
            ->from(route('wsdadm.eav.attributeset'));

        Livewire::test(EavAttributeSetForm::class, ['data' => [], 'params' => []])
            ->fillForm([
                'attribute_set_name' => 'Novo Grupo Teste',
            ])
            ->call('save')
            ->assertRedirect(route('wsdadm.eav.attributeset'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('eav_attributes_set', [
            'attribute_set_name' => 'Novo Grupo Teste',
        ]);

        $newSet = DB::table('eav_attributes_set')->where('attribute_set_name', 'Novo Grupo Teste')->first();
        $this->assertNotNull($newSet);

        // O novo grupo deve ter herdado o atributo de sistema
        $this->assertDatabaseHas('eav_entity_attribute', [
            'attribute_set_id' => $newSet->attribute_set_id,
            'attribute_id' => $attributeId,
        ]);
    }

    public function test_updates_existing_attribute_set_from_form(): void
    {
        $setId = DB::table('eav_attributes_set')->insertGetId([
            'attribute_set_key' => 'set-update',
            'attribute_set_name' => 'Grupo Antigo',
            'status' => true,
        ]);

        $this->actingAs(User::factory()->make())
            ->from(route('wsdadm.eav.attributeset'));

        Livewire::test(EavAttributeSetForm::class, [
            'data' => ['attribute_set_id' => $setId],
            'params' => [],
        ])
            ->fillForm([
                'attribute_set_name' => 'Grupo Atualizado',
            ])
            ->call('save')
            ->assertRedirect(route('wsdadm.eav.attributeset'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('eav_attributes_set', [
            'attribute_set_id' => $setId,
            'attribute_set_name' => 'Grupo Atualizado',
        ]);
    }

}
