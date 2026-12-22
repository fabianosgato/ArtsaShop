<?php

namespace Tests\Feature\Eav;

use Idea\Framework\Repository\Eav\EavAttributesRepository;
use Idea\Framework\Repository\Eav\EavEntityAttributeOptionRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Modules\Eav\Services\EavAttributeService;
use Tests\TestCase;

class EavAttributePersistenceTest extends TestCase
{

    use DatabaseTransactions;

    private function makeSet(string $key = 'set-teste'): int
    {
        return DB::table('eav_attributes_set')->insertGetId([
            'attribute_set_key' => $key,
            'attribute_set_name' => 'Set Teste',
            'status' => true,
        ]);
    }

    public function test_save_or_update_respects_fields_on_create_and_update(): void
    {
        $created = EavAttributesRepository::saveOrUpdate([
            'attribute_code' => 'teste-persist',
            'attribute_label' => 'Teste Persist',
            'note' => 'Observação livre',
            'is_system' => true,
            'is_global' => true,
            'is_filterable' => false,
        ]);

        $this->assertDatabaseHas('eav_attributes', [
            'attribute_id' => $created->attribute_id,
            'note' => 'Observação livre',
            'is_system' => true,
            'is_global' => true,
            'is_filterable' => false,
        ]);

        // Atualiza os mesmos campos
        EavAttributesRepository::saveOrUpdate([
            'attribute_code' => 'teste-persist',
            'attribute_label' => 'Teste Persist Editado',
            'note' => 'Nova observação',
            'is_system' => false,
            'is_global' => false,
            'is_filterable' => true,
        ]);

        $this->assertDatabaseHas('eav_attributes', [
            'attribute_id' => $created->attribute_id,
            'attribute_label' => 'Teste Persist Editado',
            'note' => 'Nova observação',
            'is_filterable' => true,
        ]);
    }

    public function test_service_keeps_note_text_and_handles_select_without_options(): void
    {
        $setId = $this->makeSet();

        // select sem a chave 'options' (item 11)
        $attribute = EavAttributeService::saveOrUpdateAttributes([
            'attribute_code' => 'cor-servico',
            'attribute_label' => 'Cor Serviço',
            'note' => 'Minha observação',
            'is_system' => false,
            'is_global' => false,
            'is_filterable' => true,
            'attribute_set_id' => $setId,
            'frontend_input' => 'select',
            'sort_order' => 0,
            'is_visible' => true,
            'is_searchable' => true,
            'is_required' => false,
        ]);

        // note não é mais convertido em slug (item 9)
        $this->assertDatabaseHas('eav_attributes', [
            'attribute_id' => $attribute->attribute_id,
            'note' => 'Minha observação',
        ]);

        $this->assertDatabaseHas('eav_entity_attribute', [
            'attribute_set_id' => $setId,
            'attribute_id' => $attribute->attribute_id,
        ]);
    }

    public function test_api_path_syncs_options_including_removal(): void
    {
        $setId = $this->makeSet('set-api');
        $attribute = EavAttributesRepository::saveOrUpdate([
            'attribute_code' => 'main_color',
            'attribute_label' => 'Cor Principal',
            'note' => '',
            'is_system' => false,
            'is_global' => false,
            'is_filterable' => true,
        ]);

        // Insere 2 opções (uma sem 'id' para validar a guarda do item 12)
        EavAttributesRepository::saveEavEntityAttribute([
            'attributeSetId' => $setId,
            'attributeId' => $attribute->attribute_id,
            'frontendInput' => 'select',
            'sortOrder' => 0,
            'isVisible' => true,
            'isSearchable' => true,
            'isRequired' => false,
            'defaultValue' => json_encode(['name' => 'Azul']),
            'values' => [
                ['id' => 'azul', 'name' => 'Azul'],
                ['name' => 'Sem Id'],
            ],
        ]);

        $this->assertSame(2, EavEntityAttributeOptionRepository::getData()->count());
        $this->assertDatabaseHas('eav_entity_attribute_options', ['option_name' => 'Azul', 'is_default' => true]);

        // Remove "Sem Id" (o sync agora exclui as ausentes)
        EavAttributesRepository::saveEavEntityAttribute([
            'attributeSetId' => $setId,
            'attributeId' => $attribute->attribute_id,
            'frontendInput' => 'select',
            'sortOrder' => 0,
            'isVisible' => true,
            'isSearchable' => true,
            'isRequired' => false,
            'defaultValue' => null,
            'values' => [
                ['id' => 'azul', 'name' => 'Azul'],
            ],
        ]);

        $this->assertSame(1, EavEntityAttributeOptionRepository::getData()->count());
        $this->assertDatabaseMissing('eav_entity_attribute_options', ['option_name' => 'Sem Id']);
    }

}
