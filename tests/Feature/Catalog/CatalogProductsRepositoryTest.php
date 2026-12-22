<?php

namespace Tests\Feature\Catalog;

use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogProductsRepositoryTest extends TestCase
{

    use DatabaseTransactions;

    private int $brandId;
    private int $statusId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->brandId = DB::table('catalog_product_brands')->insertGetId([
            'brand_key' => 'marca-teste',
            'brand_name' => 'Marca Teste',
            'page_title' => 'Marca Teste',
            'content' => '',
            'is_salable' => 1,
        ]);

        $this->statusId = DB::table('catalog_product_status')->insertGetId([
            'status' => 'Em Estoque',
            'status_key' => 'in-stock',
        ]);

        DB::table('eav_attributes_set')->insert([
            'attribute_set_id' => 1,
            'attribute_set_key' => 'set-a',
            'attribute_set_name' => 'Set A',
        ]);
    }

    public function test_get_product_by_sku_returns_joined_fields(): void
    {
        $productId = DB::table('catalog_product')->insertGetId([
            'attribute_set_id' => 1,
            'brand_id' => $this->brandId,
            'status_id' => $this->statusId,
            'sku' => 'SKU-JOIN',
            'name' => 'Produto Join',
            'description' => '',
            'short_description' => '',
            'slug_key' => 'produto-join',
            'qty' => 1,
            'weight' => 1,
            'volume_weight' => 1,
            'height' => 1,
            'width' => 1,
            'length' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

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

        $product = CatalogProductsRepository::getProductBySku('SKU-JOIN');

        $this->assertNotNull($product);
        $this->assertSame('Marca Teste', $product->brand_name);
        $this->assertSame('set-a', $product->attribute_set_key);
        $this->assertSame('Em Estoque', $product->status);
        $this->assertEquals(10.5, $product->price);
        $this->assertEquals(9.9, $product->final_price);
    }

    public function test_get_product_by_sku_returns_null_when_missing(): void
    {
        $this->assertNull(CatalogProductsRepository::getProductBySku('SKU-NAO-EXISTE'));
    }

}
