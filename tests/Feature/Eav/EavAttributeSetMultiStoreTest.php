<?php

namespace Tests\Feature\Eav;

use App\Models\SysStore;
use Idea\Framework\Repository\Catalog\Product\CatalogProductReadRepository;
use Idea\Framework\Repository\Catalog\Product\CatalogProductsWriteRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EavAttributeSetMultiStoreTest extends TestCase
{

    use DatabaseTransactions;

    private function makeStore(string $code, string $host): int
    {
        return SysStore::query()->insertGetId([
            'code' => $code,
            'code_order' => strtoupper($code),
            'host' => $host,
            'store_name' => 'Loja ' . $code,
            'layout' => '1column',
            'is_default' => false,
        ]);
    }

    private function makeAttributeSet(string $key): int
    {
        return DB::table('eav_attributes_set')->insertGetId([
            'attribute_set_key' => $key,
            'attribute_set_name' => 'Set ' . $key,
            'status' => true,
        ]);
    }

    private function makeProduct(int $attributeSetId, string $sku, int $storeId): int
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

    private function linkProductToStore(int $productId, int $storeId): void
    {
        DB::table('catalog_product_store')->insert([
            'store_id' => $storeId,
            'product_id' => $productId,
        ]);
    }

    public function test_get_products_by_attribute_set_id_ignores_current_store_scope(): void
    {
        $storeA = $this->makeStore('loja-a', 'loja-a.test');
        $storeB = $this->makeStore('loja-b', 'loja-b.test');

        $setId = $this->makeAttributeSet('set-multi');

        // Produto vinculado apenas à loja A
        $productId = $this->makeProduct($setId, 'SKU-MULTI-A', $storeA);
        $this->linkProductToStore($productId, $storeA);

        // Admin logado na loja B (produto não pertence à loja atual)
        $storeBModel = SysStore::find($storeB);
        $this->app->instance('currentStore', $storeBModel);

        $products = CatalogProductReadRepository::getProductsByAttributeSetId($setId);

        $skus = collect($products)->pluck('sku')->all();
        $this->assertContains('SKU-MULTI-A', $skus);
    }

    public function test_delete_by_attribute_set_removes_product_from_other_store(): void
    {
        $storeA = $this->makeStore('loja-c', 'loja-c.test');
        $storeB = $this->makeStore('loja-d', 'loja-d.test');

        $setId = $this->makeAttributeSet('set-delete');

        // Produto vinculado apenas à loja C
        $productId = $this->makeProduct($setId, 'SKU-DELETE-C', $storeA);
        $this->linkProductToStore($productId, $storeA);

        // Admin logado na loja D
        $storeBModel = SysStore::find($storeB);
        $this->app->instance('currentStore', $storeBModel);

        app(CatalogProductsWriteRepository::class)->deleteByAttributeSet($setId);

        $this->assertDatabaseMissing('catalog_product', ['product_id' => $productId]);
    }

}
