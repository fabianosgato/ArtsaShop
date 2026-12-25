<?php

namespace Tests\Feature\Eav;

use Idea\Framework\Repository\Eav\EavEntityAttributeRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Modules\Eav\Enums\FrontendInputType;
use Modules\Eav\Services\EavAttributeService;
use Tests\TestCase;

class EavAttributeConfigurableTest extends TestCase
{

    use DatabaseTransactions;

    private function makeSet(string $key = 'set-configurable'): int
    {
        return DB::table('eav_attributes_set')->insertGetId([
            'attribute_set_key' => $key,
            'attribute_set_name' => 'Set Configurável',
            'status' => true,
        ]);
    }

    public function test_select_attribute_can_be_configurable(): void
    {
        $setId = $this->makeSet();
        $attribute = EavAttributeService::saveOrUpdateAttributes([
            'attribute_code' => 'tamanho-config',
            'attribute_label' => 'Tamanho Config',
            'note' => '',
            'is_system' => false,
            'is_global' => false,
            'is_filterable' => true,
            'attribute_set_id' => $setId,
            'frontend_input' => FrontendInputType::SELECT->value,
            'sort_order' => 0,
            'is_visible' => true,
            'is_searchable' => true,
            'is_required' => false,
            'is_configurable' => true,
        ]);

        $this->assertDatabaseHas('eav_entity_attribute', [
            'attribute_set_id' => $setId,
            'attribute_id' => $attribute->attribute_id,
            'frontend_input' => FrontendInputType::SELECT->value,
            'is_configurable' => 1,
        ]);
    }

    public function test_non_select_attribute_forces_is_configurable_to_zero(): void
    {
        $setId = $this->makeSet();
        $attribute = EavAttributeService::saveOrUpdateAttributes([
            'attribute_code' => 'voltagem-nao-config',
            'attribute_label' => 'Voltagem Não Config',
            'note' => '',
            'is_system' => false,
            'is_global' => false,
            'is_filterable' => true,
            'attribute_set_id' => $setId,
            'frontend_input' => FrontendInputType::TEXT->value,
            'sort_order' => 0,
            'is_visible' => true,
            'is_searchable' => true,
            'is_required' => false,
            'is_configurable' => true, // deve ser ignorado/forçado a 0 pois não é select
        ]);

        $this->assertDatabaseHas('eav_entity_attribute', [
            'attribute_set_id' => $setId,
            'attribute_id' => $attribute->attribute_id,
            'frontend_input' => FrontendInputType::TEXT->value,
            'is_configurable' => 0,
        ]);
    }

    public function test_is_configurable_defaults_to_zero(): void
    {
        $setId = $this->makeSet();
        $attribute = EavAttributeService::saveOrUpdateAttributes([
            'attribute_code' => 'cor-padrao',
            'attribute_label' => 'Cor Padrão',
            'note' => '',
            'is_system' => false,
            'is_global' => false,
            'is_filterable' => true,
            'attribute_set_id' => $setId,
            'frontend_input' => FrontendInputType::SELECT->value,
            'sort_order' => 0,
            'is_visible' => true,
            'is_searchable' => true,
            'is_required' => false,
            // is_configurable não informado -> default 0
        ]);

        $this->assertDatabaseHas('eav_entity_attribute', [
            'attribute_set_id' => $setId,
            'attribute_id' => $attribute->attribute_id,
            'is_configurable' => 0,
        ]);
    }

    public function test_repository_returns_is_configurable_field(): void
    {
        $setId = $this->makeSet();
        $attribute = EavAttributeService::saveOrUpdateAttributes([
            'attribute_code' => 'material-config',
            'attribute_label' => 'Material Config',
            'note' => '',
            'is_system' => false,
            'is_global' => false,
            'is_filterable' => true,
            'attribute_set_id' => $setId,
            'frontend_input' => FrontendInputType::SELECT->value,
            'sort_order' => 0,
            'is_visible' => true,
            'is_searchable' => true,
            'is_required' => false,
            'is_configurable' => true,
        ]);

        $entityAttribute = EavEntityAttributeRepository::getData()
            ->where('attribute_id', $attribute->attribute_id)
            ->first();

        $this->assertNotNull($entityAttribute);
        $this->assertSame(1, (int) $entityAttribute->is_configurable);
    }

}
