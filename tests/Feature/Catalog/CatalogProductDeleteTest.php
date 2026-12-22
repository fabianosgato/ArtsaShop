<?php

namespace Tests\Feature\Catalog;

use App\Models\SysStore;
use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CatalogProductDeleteTest extends TestCase
{

    use DatabaseTransactions;

    /**
     * Insere um produto direto na tabela (sem constraints de FK para o teste)
     */
    private function makeProduct(string $sku = 'SKU-DELETE'): int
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

    public function test_deletes_product_and_related_data_even_when_not_in_current_store(): void
    {
        $productId = $this->makeProduct();

        // Dados relacionados ao produto
        DB::table('sys_url_rewrite')->insert([
            'request_path' => 'sku-delete',
            'target_path' => 'product/' . $productId,
            'target_type' => 'product',
        ]);

        DB::table('seo_pages')->insert([
            'path' => 'sku-delete',
            'object' => 'product',
            'object_id' => (string) $productId,
        ]);

        DB::table('catalog_product_media')->insert([
            'product_id' => $productId,
            'media_type' => 'webp',
            'media_file' => 'media/teste.webp',
            'media_url' => 'http://localhost/storage/media/teste.webp',
        ]);

        // Simula o admin logado em outra loja (produto não vinculado a ela)
        $store = new SysStore();
        $store->store_id = 999;
        $this->app->instance('currentStore', $store);

        CatalogProductsRepository::deleteProduct($productId);

        // O produto e TODOS os dados relacionados devem sumir (antes o produto ficava órfão)
        $this->assertDatabaseMissing('catalog_product', ['product_id' => $productId]);
        $this->assertDatabaseMissing('sys_url_rewrite', ['target_path' => 'product/' . $productId]);
        $this->assertDatabaseMissing('seo_pages', ['object' => 'product', 'object_id' => (string) $productId]);
        $this->assertDatabaseMissing('catalog_product_media', ['product_id' => $productId]);
    }

}
