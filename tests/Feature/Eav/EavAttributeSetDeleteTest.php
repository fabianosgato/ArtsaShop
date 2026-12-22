<?php

namespace Tests\Feature\Eav;

use App\Models\EavAttributesSet;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Modules\Eav\Livewire\Grids\EavAttributesSetGrid;
use Modules\Eav\Services\EavAttributeSetService;
use Tests\TestCase;

class EavAttributeSetDeleteTest extends TestCase
{

    use DatabaseTransactions;

    private function makeAttributeSet(string $key = 'set-teste'): int
    {
        return DB::table('eav_attributes_set')->insertGetId([
            'attribute_set_key' => $key,
            'attribute_set_name' => 'Set Teste',
            'status' => true,
        ]);
    }

    private function makeCategory(string $slug = 'set-teste'): int
    {
        return DB::table('catalog_category_entity')->insertGetId([
            'parent_id' => 0,
            'category' => 'Categoria Teste',
            'slug_key' => $slug,
            'category_path' => $slug,
            'level' => 0,
        ]);
    }

    private function makeProduct(int $attributeSetId, string $sku = 'SKU-SET'): int
    {
        Schema::disableForeignKeyConstraints();

        try {
            return DB::table('catalog_product')->insertGetId([
                'attribute_set_id' => $attributeSetId,
                'sku' => $sku,
                'name' => 'Produto ' . $sku,
                'description' => '',
                'short_description' => '',
                'slug_key' => strtolower($sku),
                'qty' => 0,
                'weight' => 0,
                'volume_weight' => 0,
                'height' => 0,
                'width' => 0,
                'length' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    public function test_deletes_set_category_seo_and_url_rewrite(): void
    {
        $setId = $this->makeAttributeSet();
        $categoryId = $this->makeCategory();

        DB::table('eav_attributes_category')->insert([
            'eav_attribute_set_id' => $setId,
            'eav_category_products_id' => $categoryId,
        ]);

        DB::table('sys_url_rewrite')->insert([
            'request_path' => 'set-teste',
            'target_path' => 'category/' . $categoryId,
            'target_type' => 'category',
        ]);

        DB::table('seo_pages')->insert([
            'path' => 'set-teste',
            'object' => 'category',
            'object_id' => (string) $categoryId,
        ]);

        EavAttributeSetService::deleteAttributeSet($setId);

        $this->assertDatabaseMissing('eav_attributes_set', ['attribute_set_id' => $setId]);
        $this->assertDatabaseMissing('catalog_category_entity', ['entity_id' => $categoryId]);
        $this->assertDatabaseMissing('sys_url_rewrite', ['target_path' => 'category/' . $categoryId]);
        $this->assertDatabaseMissing('seo_pages', ['object' => 'category', 'object_id' => (string) $categoryId]);
    }

    public function test_deletes_products_of_the_set(): void
    {
        $setId = $this->makeAttributeSet('set-com-produto');
        $productId = $this->makeProduct($setId);

        EavAttributeSetService::deleteAttributeSet($setId);

        $this->assertDatabaseMissing('eav_attributes_set', ['attribute_set_id' => $setId]);
        $this->assertDatabaseMissing('catalog_product', ['product_id' => $productId]);
    }

    public function test_throws_when_set_does_not_exist(): void
    {
        $this->expectException(\RuntimeException::class);

        EavAttributeSetService::deleteAttributeSet(999999);
    }

    public function test_grid_delete_action_removes_the_set(): void
    {
        $setId = $this->makeAttributeSet('set-grid');
        $record = EavAttributesSet::query()->find($setId);

        Livewire::test(EavAttributesSetGrid::class)
            ->callTableAction('deleteall', $record);

        $this->assertDatabaseMissing('eav_attributes_set', ['attribute_set_id' => $setId]);
    }

    public function test_grid_bulk_delete_removes_the_sets(): void
    {
        $setA = $this->makeAttributeSet('set-bulk-a');
        $setB = $this->makeAttributeSet('set-bulk-b');

        $records = EavAttributesSet::query()->whereIn('attribute_set_id', [$setA, $setB])->get();

        Livewire::test(EavAttributesSetGrid::class)
            ->callTableBulkAction('deleteAttributeSet', $records);

        $this->assertDatabaseMissing('eav_attributes_set', ['attribute_set_id' => $setA]);
        $this->assertDatabaseMissing('eav_attributes_set', ['attribute_set_id' => $setB]);
    }

}
