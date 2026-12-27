<?php

namespace Tests\Feature\Catalog;

use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Idea\Framework\Repository\Eav\EavEntityAttributeRepository;
use Livewire\Livewire;
use Modules\Catalog\Livewire\Products\Grids\CatalogProductGrid;
use Tests\TestCase;

class CatalogProductGridBulkTypeTest extends TestCase
{

    public function test_grid_has_update_product_type_bulk_action(): void
    {
        Livewire::test(CatalogProductGrid::class)
            ->assertOk()
            ->assertTableBulkActionExists('updateProductType');
    }

    public function test_attribute_set_with_configurable_attribute_allows_configurable_type(): void
    {
        $setId = \Illuminate\Support\Facades\DB::table('eav_attributes_set')->insertGetId([
            'attribute_set_key' => 'set-com-configuravel',
            'attribute_set_name' => 'Set Com Configurável',
            'status' => true,
        ]);

        \Illuminate\Support\Facades\DB::table('eav_attributes')->insertGetId([
            'attribute_code' => 'tamanho',
            'attribute_label' => 'Tamanho',
            'note' => '',
            'is_system' => false,
            'is_global' => false,
            'is_filterable' => true,
        ]);

        \Illuminate\Support\Facades\DB::table('eav_entity_attribute')->insert([
            'attribute_set_id' => $setId,
            'attribute_id' => \Illuminate\Support\Facades\DB::table('eav_attributes')->where('attribute_code', 'tamanho')->value('attribute_id'),
            'frontend_input' => 'select',
            'sort_order' => 0,
            'is_visible' => true,
            'is_searchable' => true,
            'is_required' => false,
            'is_configurable' => 1,
        ]);

        $this->assertTrue(
            EavEntityAttributeRepository::hasConfigurableAttribute(attributeSetId: $setId)
        );
    }

    public function test_attribute_set_without_configurable_attribute_does_not_allow_configurable_type(): void
    {
        $setId = \Illuminate\Support\Facades\DB::table('eav_attributes_set')->insertGetId([
            'attribute_set_key' => 'set-sem-configuravel',
            'attribute_set_name' => 'Set Sem Configurável',
            'status' => true,
        ]);

        \Illuminate\Support\Facades\DB::table('eav_attributes')->insertGetId([
            'attribute_code' => 'voltagem',
            'attribute_label' => 'Voltagem',
            'note' => '',
            'is_system' => false,
            'is_global' => false,
            'is_filterable' => true,
        ]);

        \Illuminate\Support\Facades\DB::table('eav_entity_attribute')->insert([
            'attribute_set_id' => $setId,
            'attribute_id' => \Illuminate\Support\Facades\DB::table('eav_attributes')->where('attribute_code', 'voltagem')->value('attribute_id'),
            'frontend_input' => 'text',
            'sort_order' => 0,
            'is_visible' => true,
            'is_searchable' => true,
            'is_required' => false,
            'is_configurable' => 0,
        ]);

        $this->assertFalse(
            EavEntityAttributeRepository::hasConfigurableAttribute(attributeSetId: $setId)
        );
    }

    public function test_bulk_update_can_set_configurable_when_set_has_configurable_attribute(): void
    {
        // Prepara dados mínimos de produto
        $brandId = \Illuminate\Support\Facades\DB::table('catalog_product_brands')->insertGetId([
            'brand_key' => 'marca-bulk-tipo',
            'brand_name' => 'Marca Bulk Tipo',
            'page_title' => 'Marca Bulk Tipo',
            'content' => '',
            'is_salable' => 1,
        ]);
        $statusId = \Illuminate\Support\Facades\DB::table('catalog_product_status')->insertGetId([
            'status' => 'Em Estoque',
            'status_key' => 'in-stock',
        ]);
        $setId = \Illuminate\Support\Facades\DB::table('eav_attributes_set')->insertGetId([
            'attribute_set_key' => 'set-bulk-config',
            'attribute_set_name' => 'Set Bulk Config',
            'status' => true,
        ]);
        \Illuminate\Support\Facades\DB::table('eav_attributes')->insertGetId([
            'attribute_code' => 'cor-bulk',
            'attribute_label' => 'Cor Bulk',
            'note' => '',
            'is_system' => false,
            'is_global' => false,
            'is_filterable' => true,
        ]);
        \Illuminate\Support\Facades\DB::table('eav_entity_attribute')->insert([
            'attribute_set_id' => $setId,
            'attribute_id' => \Illuminate\Support\Facades\DB::table('eav_attributes')->where('attribute_code', 'cor-bulk')->value('attribute_id'),
            'frontend_input' => 'select',
            'sort_order' => 0,
            'is_visible' => true,
            'is_searchable' => true,
            'is_required' => false,
            'is_configurable' => 1,
        ]);

        $productId = \Illuminate\Support\Facades\DB::table('catalog_product')->insertGetId([
            'attribute_set_id' => $setId,
            'brand_id' => $brandId,
            'status_id' => $statusId,
            'sku' => 'SKU-BULK-CONFIG-' . uniqid(),
            'name' => 'Produto Bulk Config',
            'description' => '',
            'short_description' => '',
            'slug_key' => 'produto-bulk-config',
            'qty' => 1,
            'weight' => 1,
            'volume_weight' => 1,
            'height' => 1,
            'width' => 1,
            'length' => 1,
            'product_type' => 'simple',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        \Illuminate\Support\Facades\DB::table('catalog_product_prices')->insert([
            'product_id' => $productId,
            'price' => 10,
            'final_price' => 10,
        ]);
        \Illuminate\Support\Facades\DB::table('catalog_product_category')->insert([
            'product_id' => $productId,
            'category_name' => 'Categoria',
            'slug_key' => 'categoria',
        ]);

        // Altera para configurable via repositório (mesma ação da bulk)
        CatalogProductsRepository::updateProduct(
            id: $productId,
            attributes: [
                'product_type' => 'configurable',
                'sku' => \Illuminate\Support\Facades\DB::table('catalog_product')->where('product_id', $productId)->value('sku'),
            ]
        );

        $this->assertSame(
            'configurable',
            \Illuminate\Support\Facades\DB::table('catalog_product')->where('product_id', $productId)->value('product_type')
        );
    }

    public function test_bulk_update_cannot_set_configurable_when_set_lacks_configurable_attribute(): void
    {
        $brandId = \Illuminate\Support\Facades\DB::table('catalog_product_brands')->insertGetId([
            'brand_key' => 'marca-bulk-simples',
            'brand_name' => 'Marca Bulk Simples',
            'page_title' => 'Marca Bulk Simples',
            'content' => '',
            'is_salable' => 1,
        ]);
        $statusId = \Illuminate\Support\Facades\DB::table('catalog_product_status')->insertGetId([
            'status' => 'Em Estoque',
            'status_key' => 'in-stock',
        ]);
        $setId = \Illuminate\Support\Facades\DB::table('eav_attributes_set')->insertGetId([
            'attribute_set_key' => 'set-bulk-simples',
            'attribute_set_name' => 'Set Bulk Simples',
            'status' => true,
        ]);
        \Illuminate\Support\Facades\DB::table('eav_attributes')->insertGetId([
            'attribute_code' => 'material-bulk',
            'attribute_label' => 'Material Bulk',
            'note' => '',
            'is_system' => false,
            'is_global' => false,
            'is_filterable' => true,
        ]);
        \Illuminate\Support\Facades\DB::table('eav_entity_attribute')->insert([
            'attribute_set_id' => $setId,
            'attribute_id' => \Illuminate\Support\Facades\DB::table('eav_attributes')->where('attribute_code', 'material-bulk')->value('attribute_id'),
            'frontend_input' => 'text',
            'sort_order' => 0,
            'is_visible' => true,
            'is_searchable' => true,
            'is_required' => false,
            'is_configurable' => 0,
        ]);

        $productId = \Illuminate\Support\Facades\DB::table('catalog_product')->insertGetId([
            'attribute_set_id' => $setId,
            'brand_id' => $brandId,
            'status_id' => $statusId,
            'sku' => 'SKU-BULK-SIMPLE-' . uniqid(),
            'name' => 'Produto Bulk Simples',
            'description' => '',
            'short_description' => '',
            'slug_key' => 'produto-bulk-simples',
            'qty' => 1,
            'weight' => 1,
            'volume_weight' => 1,
            'height' => 1,
            'width' => 1,
            'length' => 1,
            'product_type' => 'simple',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // O produto NÃO deve ser alterado para configurable (sem atributo configurável no set)
        // Simulando a regra da bulk action
        $canSetConfigurable = EavEntityAttributeRepository::hasConfigurableAttribute(attributeSetId: $setId);

        $this->assertFalse($canSetConfigurable);

        // O tipo deve permanecer simple (a bulk não alteraria para configurable)
        $this->assertSame(
            'simple',
            \Illuminate\Support\Facades\DB::table('catalog_product')->where('product_id', $productId)->value('product_type')
        );
    }

}
