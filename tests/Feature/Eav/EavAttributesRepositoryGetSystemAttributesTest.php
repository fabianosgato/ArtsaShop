<?php

namespace Tests\Feature\Eav;

use Idea\Framework\Repository\Eav\EavAttributesRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EavAttributesRepositoryGetSystemAttributesTest extends TestCase
{

    use DatabaseTransactions;

    private function makeSystemAttribute(array $overrides = []): int
    {
        return DB::table('eav_attributes')->insertGetId(array_merge([
            'attribute_code' => 'sys_attr_' . uniqid(),
            'attribute_label' => 'Atributo Sistema',
            'note' => '',
            'is_system' => true,
            'is_global' => true,
            'is_filterable' => true,
        ], $overrides));
    }

    private function makeAttributeSet(string $key): int
    {
        return DB::table('eav_attributes_set')->insertGetId([
            'attribute_set_key' => $key,
            'attribute_set_name' => 'Set ' . $key,
            'status' => true,
        ]);
    }

    private function makeEntityAttribute(int $attributeId, int $attributeSetId, array $overrides = []): int
    {
        return DB::table('eav_entity_attribute')->insertGetId(array_merge([
            'attribute_set_id' => $attributeSetId,
            'attribute_id' => $attributeId,
            'frontend_input' => 'text',
            'sort_order' => 0,
            'is_visible' => true,
            'is_searchable' => true,
            'is_required' => false,
            'default_value' => null,
            'values' => null,
        ], $overrides));
    }

    public function test_get_system_attributes_returns_only_system_attributes(): void
    {
        $sysId = $this->makeSystemAttribute(['attribute_code' => 'sys-01']);
        $this->makeSystemAttribute([
            'attribute_code' => 'non-sys-01',
            'is_system' => false,
        ]);

        $setId = $this->makeAttributeSet('set-a');

        $this->makeEntityAttribute($sysId, $setId);
        $this->makeEntityAttribute(
            DB::table('eav_attributes')->where('attribute_code', 'non-sys-01')->value('attribute_id'),
            $setId
        );

        $result = EavAttributesRepository::getSystemAttributes();

        $codes = $result->pluck('attribute_code')->all();
        $this->assertContains('sys-01', $codes);
        $this->assertNotContains('non-sys-01', $codes);
    }

    public function test_get_system_attributes_deduplicates_by_attribute_id(): void
    {
        $sysId = $this->makeSystemAttribute(['attribute_code' => 'sys-dup']);

        $setId = $this->makeAttributeSet('set-b');

        // Mesmo atributo de sistema vinculado a dois grupos diferentes
        $setB = $this->makeAttributeSet('set-c');
        $this->makeEntityAttribute($sysId, $setId);
        $this->makeEntityAttribute($sysId, $setB);

        $result = EavAttributesRepository::getSystemAttributes();

        $this->assertCount(1, $result);
        $this->assertSame($sysId, $result->first()->attribute_id);
    }

    public function test_get_system_attributes_returns_empty_when_none(): void
    {
        $this->makeSystemAttribute(['is_system' => false]);

        $result = EavAttributesRepository::getSystemAttributes();

        $this->assertCount(0, $result);
    }

}
