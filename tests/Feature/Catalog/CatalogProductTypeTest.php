<?php

namespace Tests\Feature\Catalog;

use App\Models\CatalogProduct;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogProductTypeTest extends TestCase
{

    use DatabaseTransactions;

    private int $brandId;
    private int $statusId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->brandId = DB::table('catalog_product_brands')->insertGetId([
            'brand_key' => 'marca-tipo-teste',
            'brand_name' => 'Marca Tipo Teste',
            'page_title' => 'Marca Tipo Teste',
            'content' => '',
            'is_salable' => 1,
        ]);

        $this->statusId = DB::table('catalog_product_status')->insertGetId([
            'status' => 'Em Estoque',
            'status_key' => 'in-stock',
        ]);

        DB::table('eav_attributes_set')->insert([
            'attribute_set_id' => 1,
            'attribute_set_key' => 'set-tipo',
            'attribute_set_name' => 'Set Tipo',
        ]);
    }

    private function insertProduct(array $overrides = []): int
    {
        return DB::table('catalog_product')->insertGetId(array_merge([
            'attribute_set_id' => 1,
            'brand_id' => $this->brandId,
            'status_id' => $this->statusId,
            'sku' => 'SKU-TIPO-' . uniqid(),
            'name' => 'Produto Tipo Teste',
            'description' => '',
            'short_description' => '',
            'slug_key' => 'produto-tipo-teste',
            'qty' => 1,
            'weight' => 1,
            'volume_weight' => 1,
            'height' => 1,
            'width' => 1,
            'length' => 1,
            'product_type' => 'simple',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    public function test_product_default_type_is_simple(): void
    {
        $productId = $this->insertProduct(['product_type' => 'simple']);

        $product = DB::table('catalog_product')->where('product_id', $productId)->first();

        $this->assertNotNull($product);
        $this->assertSame('simple', $product->product_type);
    }

    public function test_can_create_configurable_product(): void
    {
        $productId = $this->insertProduct(['product_type' => 'configurable']);

        $product = DB::table('catalog_product')->where('product_id', $productId)->first();

        $this->assertNotNull($product);
        $this->assertSame('configurable', $product->product_type);
    }

    public function test_all_products_inserted_are_simple_by_default(): void
    {
        // Produto sem informar product_type deve receber o default 'simple'
        $productId = DB::table('catalog_product')->insertGetId([
            'attribute_set_id' => 1,
            'brand_id' => $this->brandId,
            'status_id' => $this->statusId,
            'sku' => 'SKU-DEFAULT-' . uniqid(),
            'name' => 'Produto Default',
            'description' => '',
            'short_description' => '',
            'slug_key' => 'produto-default',
            'qty' => 1,
            'weight' => 1,
            'volume_weight' => 1,
            'height' => 1,
            'width' => 1,
            'length' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $product = DB::table('catalog_product')->where('product_id', $productId)->first();

        $this->assertNotNull($product);
        $this->assertSame('simple', $product->product_type);
    }

    public function test_repository_returns_product_type_field(): void
    {
        $sku = 'SKU-REPO-' . uniqid();
        $productId = $this->insertProduct(['product_type' => 'configurable', 'sku' => $sku]);

        // Garante os joined tables usados por getProductBySku
        DB::table('catalog_product_prices')->insert([
            'product_id' => $productId,
            'price' => 10.5,
            'final_price' => 9.9,
        ]);
        DB::table('catalog_product_category')->insert([
            'product_id' => $productId,
            'category_name' => 'Categoria',
            'slug_key' => 'categoria',
        ]);

        $product = \Idea\Framework\Repository\Catalog\CatalogProductsRepository::getProductBySku($sku);

        $this->assertNotNull($product);
        $this->assertSame('configurable', $product->product_type);
    }

    public function test_model_fillable_includes_product_type(): void
    {
        $model = new CatalogProduct();

        $this->assertTrue(in_array('product_type', $model->getFillable()));
    }

    public function test_model_cast_product_type_is_string(): void
    {
        $model = new CatalogProduct();

        $casts = $model->getCasts();

        $this->assertSame('string', $casts['product_type'] ?? null);
    }

}
