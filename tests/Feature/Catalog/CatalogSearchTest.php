<?php

namespace Tests\Feature\Catalog;

use App\Models\SysStore;
use App\Models\User;
use Idea\Framework\Repository\SearchRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CatalogSearchTest extends TestCase
{

    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Loja default necessária pelo middleware IdentifyStoreByHost
        SysStore::query()->firstOrCreate(
            ['code' => 'default'],
            [
                'code_order' => 'D',
                'host' => 'localhost',
                'store_name' => 'Loja Teste',
                'layout' => '1column',
                'is_default' => true,
            ]
        );

        Sanctum::actingAs(User::factory()->make());
    }

    private function makeProduct(array $data = []): int
    {
        // Dados relacionados que getSearchProductsQuery precisa (JOINs internos)
        $setId = DB::table('eav_attributes_set')->insertGetId([
            'attribute_set_key' => 'set-search-' . uniqid(),
            'attribute_set_name' => 'Set Search',
            'status' => true,
        ]);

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

        Schema::disableForeignKeyConstraints();

        try {
            $productId = DB::table('catalog_product')->insertGetId(array_merge([
                'attribute_set_id' => $setId,
                'brand_id' => 1,
                'status_id' => 1,
                'sku' => 'SKU-SEARCH-' . uniqid(),
                'name' => 'Produto Busca Teste',
                'description' => 'Descricao do produto para busca',
                'short_description' => 'Curta',
                'slug_key' => 'produto-busca-teste',
                'qty' => 1,
                'weight' => 0,
                'volume_weight' => 0,
                'height' => 0,
                'width' => 0,
                'length' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ], $data));

            DB::table('catalog_product_prices')->insertOrIgnore([
                'product_id' => $productId,
                'price' => 10.0,
                'final_price' => 10.0,
            ]);

            DB::table('catalog_category_entity')->insertOrIgnore([
                'entity_id' => 1,
                'parent_id' => 0,
                'category' => 'Categoria Teste',
                'slug_key' => 'categoria-teste',
                'category_path' => 'categoria-teste',
                'level' => 0,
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
                'eav_attribute_set_id' => $setId,
                'eav_category_products_id' => 1,
            ]);

            return $productId;
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    public function test_search_repository_with_no_term_returns_all_active_products(): void
    {
        $this->makeProduct();
        $this->makeProduct();

        $result = SearchRepository::searchProductsPagination([
            'word' => '',
        ]);

        $this->assertSame(2, $result->total());
    }

    public function test_search_repository_returns_paginator(): void
    {
        $this->makeProduct();

        $result = SearchRepository::searchProductsPagination([
            'word' => '',
        ]);

        $this->assertNotNull($result);
        $this->assertSame(1, $result->total());
    }

    public function test_catalogsearch_result_route_returns_ok(): void
    {
        $this->makeProduct();

        // Termo vazio evita FULLTEXT (depende de índice que pode não existir)
        $response = $this->get(route('catalogsearch.result', ['q' => '']));

        $response->assertOk();
    }

    public function test_catalogsearch_suggestions_route_returns_json(): void
    {
        $this->makeProduct();

        $response = $this->get(route('catalogsearch.suggestions', ['q' => '']));

        $response->assertOk();
        $response->assertJsonStructure([
            'products',
            'total',
            'url',
        ]);
    }

}
