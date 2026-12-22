<?php

namespace Tests\Feature\Catalog;

use App\Models\SysStore;
use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CatalogProductTagsTest extends TestCase
{

    use DatabaseTransactions;

    private function makeProduct(string $sku = 'SKU-TAGS'): int
    {
        Schema::disableForeignKeyConstraints();

        try {
            return DB::table('catalog_product')->insertGetId([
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

    private function makeTag(string $name): int
    {
        return DB::table('catalog_product_tags')->insertGetId([
            'tag_name' => $name,
            'slug_key' => strtolower($name),
        ]);
    }

    public function test_sync_product_tags_inserts_and_removes(): void
    {
        $productId = $this->makeProduct();
        $tagA = $this->makeTag('Tag A');
        $tagB = $this->makeTag('Tag B');

        // Insere a Tag A
        CatalogProductsRepository::syncProductTags($productId, [$tagA]);

        $this->assertDatabaseHas('catalog_product_tags_entity', ['product_id' => $productId, 'tag_id' => $tagA]);
        $this->assertDatabaseMissing('catalog_product_tags_entity', ['product_id' => $productId, 'tag_id' => $tagB]);

        // Troca para a Tag B: A deve ser removida
        CatalogProductsRepository::syncProductTags($productId, [$tagB]);

        $this->assertDatabaseMissing('catalog_product_tags_entity', ['product_id' => $productId, 'tag_id' => $tagA]);
        $this->assertDatabaseHas('catalog_product_tags_entity', ['product_id' => $productId, 'tag_id' => $tagB]);
    }

    public function test_sync_product_tags_ignores_current_store_scope(): void
    {
        $productId = $this->makeProduct('SKU-TAGS-LOJA');
        $tagId = $this->makeTag('Tag Loja');

        // Admin em outra loja: o produto não pertence a ela
        $store = new SysStore();
        $store->store_id = 999;
        $this->app->instance('currentStore', $store);

        CatalogProductsRepository::syncProductTags($productId, [$tagId]);

        $this->assertDatabaseHas('catalog_product_tags_entity', ['product_id' => $productId, 'tag_id' => $tagId]);
    }

}
