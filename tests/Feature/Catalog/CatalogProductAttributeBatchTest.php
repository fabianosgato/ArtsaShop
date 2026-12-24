<?php

namespace Tests\Feature\Catalog;

use Idea\Framework\Repository\Catalog\Attribute\CatalogProductAttributeRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CatalogProductAttributeBatchTest extends TestCase
{

    use DatabaseTransactions;

    private function makeProduct(int $attributeSetId, string $sku = 'SKU-BATCH'): int
    {
        // Garante dados relacionados que getProductById precisa (JOINs internos)
        DB::table('catalog_product_brands')->insertOrIgnore([
            'brand_id' => 1,
            'brand_name' => 'Marca Teste',
            'brand_key' => 'marca-teste',
        ]);

        DB::table('catalog_product_status')->insertOrIgnore([
            'status_id' => 1,
            'status' => 'active',
            'status_key' => 'active',
        ]);

        DB::table('catalog_category_entity')->insertOrIgnore([
            'entity_id' => 1,
            'parent_id' => 0,
            'category' => 'Categoria Teste',
            'slug_key' => 'categoria-teste',
            'category_path' => 'categoria-teste',
            'level' => 0,
        ]);

        Schema::disableForeignKeyConstraints();

        try {
            $productId = DB::table('catalog_product')->insertGetId([
                'attribute_set_id' => $attributeSetId,
                'brand_id' => 1,
                'status_id' => 1,
                'sku' => $sku,
                'name' => 'Produto Batch',
                'description' => '',
                'short_description' => '',
                'slug_key' => strtolower($sku),
                'qty' => 1,
                'weight' => 0,
                'volume_weight' => 0,
                'height' => 0,
                'width' => 0,
                'length' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('catalog_product_prices')->insertOrIgnore([
                'product_id' => $productId,
                'price' => 10.0,
                'final_price' => 10.0,
            ]);

            DB::table('catalog_product_category')->insertOrIgnore([
                'product_id' => $productId,
                'category_name' => 'Categoria Teste',
                'slug_key' => 'categoria-teste',
            ]);

            DB::table('catalog_category_product')->insertOrIgnore([
                'category_id' => 1,
                'product_id' => $productId,
                'position' => 0,
            ]);

            DB::table('eav_attributes_category')->insertOrIgnore([
                'eav_attribute_set_id' => $attributeSetId,
                'eav_category_products_id' => 1,
            ]);

            return $productId;
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    private function makeAttributeSet(string $key): int
    {
        return DB::table('eav_attributes_set')->insertGetId([
            'attribute_set_key' => $key,
            'attribute_set_name' => 'Set ' . $key,
            'status' => true,
        ]);
    }

    private function makeSystemAttribute(string $code, string $label): int
    {
        return DB::table('eav_attributes')->insertGetId([
            'attribute_code' => $code,
            'attribute_label' => $label,
            'note' => '',
            'is_system' => true,
            'is_global' => true,
            'is_filterable' => true,
        ]);
    }

    private function linkAttributeToSet(int $attributeSetId, int $attributeId, string $input = 'text'): int
    {
        return DB::table('eav_entity_attribute')->insertGetId([
            'attribute_set_id' => $attributeSetId,
            'attribute_id' => $attributeId,
            'frontend_input' => $input,
            'sort_order' => 0,
            'is_visible' => true,
            'is_searchable' => true,
            'is_required' => false,
            'default_value' => null,
            'values' => null,
        ]);
    }

    public function test_update_attributes_batch_creates_and_updates_values(): void
    {
        $setId = $this->makeAttributeSet('set-batch');
        $productId = $this->makeProduct($setId, 'SKU-BATCH-1');

        $colorId = $this->makeSystemAttribute('cor', 'Cor');
        $sizeId = $this->makeSystemAttribute('tamanho', 'Tamanho');

        $this->linkAttributeToSet($setId, $colorId, 'select');
        $this->linkAttributeToSet($setId, $sizeId, 'text');

        CatalogProductAttributeRepository::updateAttributesBatch(
            productId: $productId,
            attributeSetId: $setId,
            attributes: [
                ['code' => 'cor', 'value' => 'Azul'],
                ['code' => 'tamanho', 'value' => 'M'],
            ]
        );

        $this->assertDatabaseHas('catalog_product_attributes', [
            'product_id' => $productId,
            'attribute_code' => 'cor',
            'value' => 'Azul',
        ]);
        $this->assertDatabaseHas('catalog_product_attributes', [
            'product_id' => $productId,
            'attribute_code' => 'tamanho',
            'value' => 'M',
        ]);
    }

    public function test_update_attributes_batch_updates_existing_values(): void
    {
        $setId = $this->makeAttributeSet('set-batch-2');
        $productId = $this->makeProduct($setId, 'SKU-BATCH-2');

        $colorId = $this->makeSystemAttribute('cor2', 'Cor 2');
        $this->linkAttributeToSet($setId, $colorId, 'text');

        CatalogProductAttributeRepository::updateAttributesBatch(
            productId: $productId,
            attributeSetId: $setId,
            attributes: [
                ['code' => 'cor2', 'value' => 'Vermelho'],
            ]
        );

        $this->assertDatabaseHas('catalog_product_attributes', [
            'product_id' => $productId,
            'attribute_code' => 'cor2',
            'value' => 'Vermelho',
        ]);

        // Atualiza o mesmo atributo
        CatalogProductAttributeRepository::updateAttributesBatch(
            productId: $productId,
            attributeSetId: $setId,
            attributes: [
                ['code' => 'cor2', 'value' => 'Verde'],
            ]
        );

        $this->assertDatabaseMissing('catalog_product_attributes', [
            'product_id' => $productId,
            'attribute_code' => 'cor2',
            'value' => 'Vermelho',
        ]);
        $this->assertDatabaseHas('catalog_product_attributes', [
            'product_id' => $productId,
            'attribute_code' => 'cor2',
            'value' => 'Verde',
        ]);
    }

    public function test_update_attributes_batch_ignores_unknown_product(): void
    {
        $setId = $this->makeAttributeSet('set-batch-3');

        // Não deve lançar exceção para produto inexistente
        CatalogProductAttributeRepository::updateAttributesBatch(
            productId: 999999,
            attributeSetId: $setId,
            attributes: [
                ['code' => 'qualquer', 'value' => 'x'],
            ]
        );

        $this->assertTrue(true);
    }

    public function test_update_attributes_batch_ignores_unknown_attribute_set(): void
    {
        $setId = $this->makeAttributeSet('set-batch-4');
        $productId = $this->makeProduct($setId, 'SKU-BATCH-4');

        // Não deve lançar exceção para attribute set inexistente
        CatalogProductAttributeRepository::updateAttributesBatch(
            productId: $productId,
            attributeSetId: 999999,
            attributes: [
                ['code' => 'qualquer', 'value' => 'x'],
            ]
        );

        $this->assertTrue(true);
    }

    public function test_update_attributes_batch_empty_attributes_does_nothing(): void
    {
        $setId = $this->makeAttributeSet('set-batch-5');
        $productId = $this->makeProduct($setId, 'SKU-BATCH-5');

        CatalogProductAttributeRepository::updateAttributesBatch(
            productId: $productId,
            attributeSetId: $setId,
            attributes: []
        );

        $this->assertDatabaseCount('catalog_product_attributes', 0);
    }

}
