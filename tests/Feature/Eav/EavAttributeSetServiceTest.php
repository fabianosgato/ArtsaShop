<?php

namespace Tests\Feature\Eav;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Modules\Eav\Services\EavAttributeSetService;
use Tests\TestCase;

class EavAttributeSetServiceTest extends TestCase
{

    use DatabaseTransactions;

    private function makeAttributeSet(string $key, string $name = 'Set'): int
    {
        return DB::table('eav_attributes_set')->insertGetId([
            'attribute_set_key' => $key,
            'attribute_set_name' => $name,
            'status' => true,
        ]);
    }

    private function makeCategory(string $slug): int
    {
        return DB::table('catalog_category_entity')->insertGetId([
            'parent_id' => 0,
            'category' => 'Categoria ' . $slug,
            'slug_key' => $slug,
            'category_path' => $slug,
            'level' => 0,
        ]);
    }

    private function linkCategory(int $setId, int $categoryId): void
    {
        DB::table('eav_attributes_category')->insert([
            'eav_attribute_set_id' => $setId,
            'eav_category_products_id' => $categoryId,
        ]);
    }

    public function test_get_data_returns_the_requested_set(): void
    {
        $categoryA = $this->makeCategory('cat-a');
        $setA = $this->makeAttributeSet('set-a', 'Set A');
        $this->linkCategory($setA, $categoryA);

        $categoryB = $this->makeCategory('cat-b');
        $setB = $this->makeAttributeSet('set-b', 'Set B');
        $this->linkCategory($setB, $categoryB);

        // Deve retornar o grupo B (antes retornava sempre o primeiro do sistema)
        $data = EavAttributeSetService::getData($setB);

        $this->assertSame($setB, $data['attributeSetId']);
        $this->assertSame('set-b', $data['attributeSetKey']);
        $this->assertSame('Set B', $data['attributeSetName']);
        $this->assertSame($categoryB, $data['categoryId']);
    }

    public function test_get_data_returns_empty_when_set_does_not_exist(): void
    {
        $this->assertSame([], EavAttributeSetService::getData(999999));
    }

    public function test_save_attribute_set_creates_and_updates(): void
    {
        $set = EavAttributeSetService::saveAttributeSet([
            'attributeSetKey' => 'novo-set',
            'attributeSetName' => 'Novo Set',
        ]);

        $this->assertDatabaseHas('eav_attributes_set', [
            'attribute_set_id' => $set->attribute_set_id,
            'attribute_set_name' => 'Novo Set',
        ]);

        // Mesma key: atualiza o registro existente
        EavAttributeSetService::saveAttributeSet([
            'attributeSetKey' => 'novo-set',
            'attributeSetName' => 'Novo Set Editado',
        ]);

        $this->assertDatabaseHas('eav_attributes_set', [
            'attribute_set_key' => 'novo-set',
            'attribute_set_name' => 'Novo Set Editado',
        ]);
    }

}
