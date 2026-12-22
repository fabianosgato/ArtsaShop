<?php

namespace Tests\Feature\Catalog;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Catalog\Services\Queue\CatalogProductQueueService;
use Tests\TestCase;

class CatalogProductQueueServiceTest extends TestCase
{

    use DatabaseTransactions;

    private int $brandId;
    private int $statusId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->brandId = DB::table('catalog_product_brands')->insertGetId([
            'brand_key' => 'marca-teste',
            'brand_name' => 'Marca',
            'page_title' => 'Marca',
            'content' => '',
            'is_salable' => 1,
        ]);

        $this->statusId = DB::table('catalog_product_status')->insertGetId([
            'status' => 'Em Estoque',
            'status_key' => 'in-stock',
        ]);

        DB::table('eav_attributes_set')->insert([
            ['attribute_set_id' => 1, 'attribute_set_key' => 'set-a', 'attribute_set_name' => 'Set A'],
            ['attribute_set_id' => 2, 'attribute_set_key' => 'set-b', 'attribute_set_name' => 'Set B'],
        ]);

        // Categorias do catálogo (path = slug do nome do grupo de atributos)
        DB::table('catalog_category_entity')->insert([
            ['entity_id' => 101, 'parent_id' => 0, 'category' => 'Categoria A', 'slug_key' => 'set-a', 'category_path' => 'set-a', 'level' => 0],
            ['entity_id' => 102, 'parent_id' => 0, 'category' => 'Categoria B', 'slug_key' => 'set-b', 'category_path' => 'set-b', 'level' => 0],
        ]);

        // Categoria vinculada a cada grupo de atributos
        DB::table('eav_attributes_category')->insert([
            ['eav_attribute_set_id' => 1, 'eav_category_products_id' => 101],
            ['eav_attribute_set_id' => 2, 'eav_category_products_id' => 102],
        ]);
    }

    /**
     * Cria produto + preço + categoria final + fila
     */
    private function makeQueuedProduct(
        string $sku,
        int $attributeSetId,
        int $categoryId,
        bool $withRelations = true
    ): int {

        Schema::disableForeignKeyConstraints();

        try {
            $productId = DB::table('catalog_product')->insertGetId([
                'attribute_set_id' => $attributeSetId,
                'brand_id' => $this->brandId,
                'status_id' => $this->statusId,
                'sku' => $sku,
                'name' => 'Produto ' . $sku,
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

            if ($withRelations) {
                DB::table('catalog_product_prices')->insert([
                    'product_id' => $productId,
                    'price' => 10,
                ]);

                DB::table('catalog_product_category')->insert([
                    'product_id' => $productId,
                    'category_name' => 'Categoria do Produto',
                    'slug_key' => strtolower($sku),
                ]);

                DB::table('catalog_category_product')->insert([
                    'category_id' => $categoryId,
                    'product_id' => $productId,
                    'position' => 0,
                ]);
            }

            DB::table('catalog_product_queue')->insert([
                'product_id' => $productId,
                'product_sku' => $sku,
            ]);

            return $productId;

        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    public function test_tags_do_not_leak_between_products(): void
    {
        $productA = $this->makeQueuedProduct('SKU-QA', 1, 101);
        $productB = $this->makeQueuedProduct('SKU-QB', 2, 102);

        app(CatalogProductQueueService::class)->processQueue();

        $tagA = DB::table('catalog_product_tags')->where('slug_key', 'categoria-a')->value('tag_id');
        $tagB = DB::table('catalog_product_tags')->where('slug_key', 'categoria-b')->value('tag_id');

        // Cada produto recebe somente a tag da sua categoria
        $this->assertDatabaseHas('catalog_product_tags_entity', ['product_id' => $productA, 'tag_id' => $tagA]);
        $this->assertDatabaseHas('catalog_product_tags_entity', ['product_id' => $productB, 'tag_id' => $tagB]);
        $this->assertDatabaseMissing('catalog_product_tags_entity', ['product_id' => $productB, 'tag_id' => $tagA]);

        // Fila processada
        $this->assertDatabaseMissing('catalog_product_queue', ['product_id' => $productA]);
        $this->assertDatabaseMissing('catalog_product_queue', ['product_id' => $productB]);
    }

    public function test_product_without_required_relations_is_removed_from_queue(): void
    {
        // Produto sem preço/categoria: getProductById retorna null
        $productId = $this->makeQueuedProduct('SKU-INCONSISTENTE', 1, 101, withRelations: false);

        app(CatalogProductQueueService::class)->processQueue();

        // Não estoura e remove o item da fila
        $this->assertDatabaseMissing('catalog_product_queue', ['product_id' => $productId]);
    }

}
