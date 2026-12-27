<?php

namespace Tests\Feature\Catalog;

use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Idea\Framework\Repository\Eav\EavEntityAttributeRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Services\Backend\ProductCrudService;
use Tests\TestCase;

class CatalogProductMatrixTest extends TestCase
{

    use DatabaseTransactions;

    private int $brandId;
    private int $statusId;
    private int $attributeSetId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->brandId = DB::table('catalog_product_brands')->insertGetId([
            'brand_key' => 'marca-matrix',
            'brand_name' => 'Marca Matrix',
            'page_title' => 'Marca Matrix',
            'content' => '',
            'is_salable' => 1,
        ]);

        $this->statusId = DB::table('catalog_product_status')->insertGetId([
            'status' => 'Em Estoque',
            'status_key' => 'in-stock',
        ]);

        $this->attributeSetId = DB::table('eav_attributes_set')->insertGetId([
            'attribute_set_key' => 'set-matrix',
            'attribute_set_name' => 'Set Matrix',
            'status' => true,
        ]);

        // Define a loja corrente para o global scope de produtos
        $storeId = DB::table('sys_store')->insertGetId([
            'code' => 'default-matrix',
            'code_order' => 'D',
            'host' => 'localhost',
            'store_name' => 'Loja Teste Matrix',
            'layout' => '1column',
            'is_default' => true,
        ]);
        app()->instance('currentStore', (object) ['store_id' => $storeId]);
    }

    private function createAttribute(string $code, string $label, string $frontendInput, bool $isConfigurable = false): int
    {
        $attributeId = DB::table('eav_attributes')->insertGetId([
            'attribute_code' => $code,
            'attribute_label' => $label,
            'note' => '',
            'is_system' => false,
            'is_global' => false,
            'is_filterable' => true,
        ]);

        DB::table('eav_entity_attribute')->insert([
            'attribute_set_id' => $this->attributeSetId,
            'attribute_id' => $attributeId,
            'frontend_input' => $frontendInput,
            'sort_order' => 0,
            'is_visible' => true,
            'is_searchable' => true,
            'is_required' => false,
            'is_configurable' => $isConfigurable ? 1 : 0,
        ]);

        return $attributeId;
    }

    private function addOption(int $attributeId, int $entityAttributeId, string $optionName, string $optionValue): void
    {
        DB::table('eav_entity_attribute_options')->insert([
            'attribute_set_id' => $this->attributeSetId,
            'attribute_id' => $attributeId,
            'entity_attribute_id' => $entityAttributeId,
            'option_name' => $optionName,
            'option_value' => $optionValue,
            'sort_order' => 0,
            'is_default' => false,
        ]);
    }

    private function createParentProduct(string $sku = 'PAI-MATRIX'): int
    {
        $productId = DB::table('catalog_product')->insertGetId([
            'attribute_set_id' => $this->attributeSetId,
            'brand_id' => $this->brandId,
            'status_id' => $this->statusId,
            'sku' => $sku,
            'name' => 'Produto Pai Matrix',
            'description' => '',
            'short_description' => '',
            'slug_key' => 'produto-pai-matrix',
            'qty' => 10,
            'weight' => 1,
            'volume_weight' => 1,
            'height' => 1,
            'width' => 1,
            'length' => 1,
            'manufacturing_time' => 0,
            'product_type' => 'configurable',
            'parent_id' => null,
            'ean' => '7890000000000',
            'is_excluded' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('catalog_product_prices')->insert([
            'product_id' => $productId,
            'price' => 100,
            'final_price' => 100,
        ]);
        DB::table('catalog_product_category')->insert([
            'product_id' => $productId,
            'category_name' => 'Categoria',
            'slug_key' => 'categoria',
        ]);
        // Vincula o produto à loja corrente para o global scope de store
        DB::table('catalog_product_store')->insert([
            'product_id' => $productId,
            'store_id' => app('currentStore')->store_id,
        ]);

        return $productId;
    }

    public function test_parent_product_has_null_parent_id(): void
    {
        $productId = $this->createParentProduct();

        $product = DB::table('catalog_product')->where('product_id', $productId)->first();

        $this->assertNotNull($product);
        $this->assertNull($product->parent_id);
        $this->assertSame('configurable', $product->product_type);
    }

    public function test_child_product_has_parent_id(): void
    {
        $parentId = $this->createParentProduct();

        $childId = DB::table('catalog_product')->insertGetId([
            'attribute_set_id' => $this->attributeSetId,
            'brand_id' => $this->brandId,
            'status_id' => $this->statusId,
            'sku' => 'FILHO-MATRIX-001',
            'name' => 'Produto Filho Matrix',
            'description' => '',
            'short_description' => '',
            'slug_key' => 'produto-filho-matrix',
            'qty' => 5,
            'weight' => 1,
            'volume_weight' => 1,
            'height' => 1,
            'width' => 1,
            'length' => 1,
            'manufacturing_time' => 0,
            'product_type' => 'simple',
            'parent_id' => $parentId,
            'ean' => '7890000000001',
            'is_excluded' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('catalog_product_prices')->insert([
            'product_id' => $childId,
            'price' => 100,
            'final_price' => 100,
        ]);

        $child = DB::table('catalog_product')->where('product_id', $childId)->first();

        $this->assertNotNull($child);
        $this->assertSame($parentId, $child->parent_id);
        $this->assertSame('simple', $child->product_type);
    }

    public function test_read_repository_excludes_children_from_listings(): void
    {
        $parentId = $this->createParentProduct('PAI-MATRIX-A');
        $childId = $this->createParentProduct('PAI-MATRIX-B');
        DB::table('catalog_product')->where('product_id', $childId)->update(['parent_id' => $parentId, 'sku' => 'FILHO-001']);
        DB::table('catalog_product_prices')->insert([
            'product_id' => $childId,
            'price' => 50,
            'final_price' => 50,
        ]);

        // Verifica que o pai existe no banco
        $parentExists = DB::table('catalog_product')->where('product_id', $parentId)->whereNull('parent_id')->exists();
        $this->assertTrue($parentExists, 'Produto pai deve existir com parent_id null');

        // Verifica que o filho existe com parent_id preenchido
        $childExists = DB::table('catalog_product')->where('product_id', $childId)->whereNotNull('parent_id')->exists();
        $this->assertTrue($childExists, 'Produto filho deve existir com parent_id preenchido');

        // O repositório de leitura deve excluir filhos das listagens
        $allProducts = CatalogProductsRepository::getProducts()->get();
        $allSkus = $allProducts->pluck('sku')->toArray();

        $this->assertTrue(in_array('PAI-MATRIX-A', $allSkus), 'Pai deve aparecer na listagem. Skus: ' . json_encode($allSkus));
        $this->assertFalse(in_array('FILHO-001', $allSkus), 'Filho não deve aparecer na listagem');
    }

    public function test_entity_attribute_repository_returns_configurable_attributes(): void
    {
        $attrId = $this->createAttribute('cor', 'Cor', 'select', true);
        $entityAttrId = DB::table('eav_entity_attribute')->where('attribute_id', $attrId)->value('entity_attribute_id');

        $this->addOption($attrId, $entityAttrId, 'Branco', 'branco');
        $this->addOption($attrId, $entityAttrId, 'Preto', 'preto');

        $configurable = EavEntityAttributeRepository::getConfigurableAttributes(attributeSetId: $this->attributeSetId);

        $this->assertTrue($configurable->contains('attribute_id', $attrId));
    }

    public function test_entity_attribute_repository_does_not_return_non_configurable_attributes(): void
    {
        $this->createAttribute('voltagem', 'Voltagem', 'text', false);

        $configurable = EavEntityAttributeRepository::getConfigurableAttributes(attributeSetId: $this->attributeSetId);

        $this->assertCount(0, $configurable);
    }

    public function test_crud_service_creates_configurable_children(): void
    {
        $parentId = $this->createParentProduct();

        $combinations = [
            [
                'sku' => 'PAI-MATRIX-BRANCO-P',
                'attribute_values' => [],
                'price' => 100,
                'stock' => 5,
                'ean' => '7890000000001',
            ],
            [
                'sku' => 'PAI-MATRIX-PRETO-P',
                'attribute_values' => [],
                'price' => 100,
                'stock' => 3,
                'ean' => '7890000000002',
            ],
        ];

        app(ProductCrudService::class)->createConfigurableChildren(
            parentId: $parentId,
            combinations: $combinations
        );

        $children = DB::table('catalog_product')->where('parent_id', $parentId)->get();

        $this->assertCount(2, $children);
        foreach ($children as $child) {
            $this->assertSame('simple', $child->product_type);
            $this->assertSame($parentId, $child->parent_id);
        }
    }

    public function test_crud_service_inserts_prices_for_children(): void
    {
        $parentId = $this->createParentProduct();

        $combinations = [
            [
                'sku' => 'PAI-MATRIX-PRICE-001',
                'attribute_values' => [],
                'price' => 150,
                'stock' => 10,
                'ean' => '7890000000001',
            ],
        ];

        app(ProductCrudService::class)->createConfigurableChildren(
            parentId: $parentId,
            combinations: $combinations
        );

        // Verifica que o filho foi criado com preço correto
        $price = DB::table('catalog_product_prices')
            ->where('product_id', DB::table('catalog_product')->where('sku', 'PAI-MATRIX-PRICE-001')->value('product_id'))
            ->first();

        $this->assertNotNull($price, 'Preço do filho deve existir');
        $this->assertSame(150.0000, (float) $price->price);
        $this->assertSame(150.0000, (float) $price->final_price);
    }

    public function test_crud_service_updates_prices_when_child_already_exists(): void
    {
        $parentId = $this->createParentProduct();

        // Cria filho primeiro com preço 100
        $combinations = [
            [
                'sku' => 'PAI-MATRIX-UPDATE-001',
                'attribute_values' => [],
                'price' => 100,
                'stock' => 5,
                'ean' => '7890000000001',
            ],
        ];

        app(ProductCrudService::class)->createConfigurableChildren(
            parentId: $parentId,
            combinations: $combinations
        );

        // Re-gera com preço diferente (simula desconto que acabou)
        $combinationsUpdated = [
            [
                'sku' => 'PAI-MATRIX-UPDATE-001',
                'attribute_values' => [],
                'price' => 200,
                'stock' => 8,
                'ean' => '7890000000001',
            ],
        ];

        app(ProductCrudService::class)->createConfigurableChildren(
            parentId: $parentId,
            combinations: $combinationsUpdated
        );

        // Verifica que o preço foi atualizado
        $childId = DB::table('catalog_product')->where('sku', 'PAI-MATRIX-UPDATE-001')->value('product_id');
        $price = DB::table('catalog_product_prices')->where('product_id', $childId)->first();
        $stock = DB::table('catalog_product')->where('product_id', $childId)->value('qty');

        $this->assertNotNull($price, 'Preço do filho deve existir após atualização');
        $this->assertSame(200.0000, (float) $price->price, 'Preço deve ser atualizado para 200');
        $this->assertSame(200.0000, (float) $price->final_price, 'Preço final deve ser atualizado para 200');
        $this->assertSame(8, $stock, 'Estoque deve ser atualizado para 8');
    }

    public function test_crud_service_updates_stock_when_child_already_exists(): void
    {
        $parentId = $this->createParentProduct();

        // Cria filho primeiro com estoque 5
        $combinations = [
            [
                'sku' => 'PAI-MATRIX-STOCK-001',
                'attribute_values' => [],
                'price' => 100,
                'stock' => 5,
                'ean' => '7890000000001',
            ],
        ];

        app(ProductCrudService::class)->createConfigurableChildren(
            parentId: $parentId,
            combinations: $combinations
        );

        // Re-gera com estoque diferente
        $combinationsUpdated = [
            [
                'sku' => 'PAI-MATRIX-STOCK-001',
                'attribute_values' => [],
                'price' => 100,
                'stock' => 20,
                'ean' => '7890000000001',
            ],
        ];

        app(ProductCrudService::class)->createConfigurableChildren(
            parentId: $parentId,
            combinations: $combinationsUpdated
        );

        // Verifica que o estoque foi atualizado
        $stock = DB::table('catalog_product')
            ->where('sku', 'PAI-MATRIX-STOCK-001')
            ->value('qty');

        $this->assertSame(20, $stock, 'Estoque deve ser atualizado para 20');
    }

    public function test_crud_service_prevents_duplicate_sku_from_other_parent(): void
    {
        // Cria um produto que não é filho mas tem o SKU
        $brandId = DB::table('catalog_product_brands')->insertGetId([
            'brand_key' => 'marca-duplicada',
            'brand_name' => 'Marca Duplicada',
            'page_title' => 'Marca Duplicada',
            'content' => '',
            'is_salable' => 1,
        ]);
        $statusId = DB::table('catalog_product_status')->insertGetId([
            'status' => 'Em Estoque',
            'status_key' => 'in-stock',
        ]);

        $sku = 'PAI-MATRIX-DUPLICATE';

        DB::table('catalog_product')->insert([
            'attribute_set_id' => $this->attributeSetId,
            'brand_id' => $brandId,
            'status_id' => $statusId,
            'sku' => $sku,
            'name' => 'Produto Existente',
            'description' => '',
            'short_description' => '',
            'slug_key' => 'produto-existente',
            'qty' => 1,
            'weight' => 1,
            'volume_weight' => 1,
            'height' => 1,
            'width' => 1,
            'length' => 1,
            'manufacturing_time' => 0,
            'product_type' => 'simple',
            'parent_id' => null,
            'ean' => '7890000000099',
            'is_excluded' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('catalog_product_prices')->insert([
            'product_id' => DB::table('catalog_product')->where('sku', $sku)->value('product_id'),
            'price' => 10,
            'final_price' => 10,
        ]);

        $parentId = $this->createParentProduct();

        $this->expectException(\InvalidArgumentException::class);

        app(ProductCrudService::class)->createConfigurableChildren(
            parentId: $parentId,
            combinations: [
                [
                    'sku' => $sku,
                    'attribute_values' => [],
                    'price' => 100,
                    'stock' => 5,
                    'ean' => '7890000000001',
                ],
            ]
        );
    }

}
