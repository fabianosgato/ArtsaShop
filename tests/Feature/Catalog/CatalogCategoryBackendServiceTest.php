<?php

namespace Tests\Feature\Catalog;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Services\Backend\CatalogCategoryBackendService;
use Tests\TestCase;

class CatalogCategoryBackendServiceTest extends TestCase
{

    use DatabaseTransactions;

    private function service(): CatalogCategoryBackendService
    {
        return app(CatalogCategoryBackendService::class);
    }

    public function test_creates_root_category(): void
    {
        $category = $this->service()->create(['category' => 'Eletrônicos']);

        $this->assertSame(0, $category->parent_id);
        $this->assertSame(0, $category->level);
        $this->assertSame('eletronicos', $category->category_path);
        $this->assertSame('eletronicos', $category->slug_key);

        $this->assertDatabaseHas('sys_url_rewrite', [
            'request_path' => 'eletronicos',
            'target_path' => 'category/' . $category->entity_id,
        ]);

        $this->assertDatabaseHas('seo_pages', [
            'object' => 'category',
            'object_id' => (string) $category->entity_id,
            'path' => 'eletronicos',
        ]);
    }

    public function test_creates_child_category_with_parent_path(): void
    {
        $parent = $this->service()->create(['category' => 'Eletrônicos']);

        $child = $this->service()->create([
            'category' => 'Celulares',
            'parent_id' => $parent->entity_id,
        ]);

        $this->assertSame($parent->entity_id, $child->parent_id);
        $this->assertSame(1, $child->level);
        $this->assertSame('eletronicos/celulares', $child->category_path);
    }

    public function test_update_propagates_path_to_descendants(): void
    {
        $parent = $this->service()->create(['category' => 'Eletrônicos']);
        $child = $this->service()->create(['category' => 'Celulares', 'parent_id' => $parent->entity_id]);
        $grandChild = $this->service()->create(['category' => 'iPhone', 'parent_id' => $child->entity_id]);

        // Renomeia a raiz
        $this->service()->update([
            'entity_id' => $parent->entity_id,
            'category' => 'Eletrodomésticos',
        ]);

        $child->refresh();
        $grandChild->refresh();

        $this->assertSame('eletrodomesticos/celulares', $child->category_path);
        $this->assertSame('eletrodomesticos/celulares', $child->slug_key);
        $this->assertSame(1, $child->level);

        $this->assertSame('eletrodomesticos/celulares/iphone', $grandChild->category_path);
        $this->assertSame(2, $grandChild->level);

        $this->assertDatabaseHas('sys_url_rewrite', [
            'request_path' => 'eletrodomesticos/celulares',
            'target_path' => 'category/' . $child->entity_id,
        ]);
    }

    public function test_create_throws_for_invalid_parent(): void
    {
        $this->expectException(\RuntimeException::class);

        $this->service()->create(['category' => 'Teste', 'parent_id' => 999999]);
    }

    public function test_update_throws_for_invalid_category(): void
    {
        $this->expectException(\RuntimeException::class);

        $this->service()->update(['entity_id' => 999999, 'category' => 'Teste']);
    }

    public function test_throws_for_empty_name(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service()->create(['category' => '   ']);
    }

    public function test_delete_removes_subtree_links_and_seo(): void
    {
        $service = $this->service();

        $parent = $service->create(['category' => 'Departamento']);
        $child = $service->create(['category' => 'Filha', 'parent_id' => $parent->entity_id]);

        // Produto vinculado às duas categorias (FKs desabilitadas: sem produto real)
        \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();

        try {
            DB::table('catalog_category_product')->insert([
                ['category_id' => $parent->entity_id, 'product_id' => 1, 'position' => 0],
                ['category_id' => $child->entity_id, 'product_id' => 1, 'position' => 0],
            ]);
        } finally {
            \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();
        }

        $totals = $service->delete($parent->entity_id);

        $this->assertSame(2, $totals['categories']);
        $this->assertSame(2, $totals['products']);

        $this->assertDatabaseMissing('catalog_category_entity', ['entity_id' => $parent->entity_id]);
        $this->assertDatabaseMissing('catalog_category_entity', ['entity_id' => $child->entity_id]);
        $this->assertDatabaseMissing('catalog_category_product', ['category_id' => $child->entity_id]);
        $this->assertDatabaseMissing('seo_pages', ['object' => 'category', 'object_id' => (string) $child->entity_id]);
        $this->assertDatabaseMissing('sys_url_rewrite', ['target_path' => 'category/' . $child->entity_id]);
    }

    public function test_delete_throws_for_invalid_category(): void
    {
        $this->expectException(\RuntimeException::class);

        $this->service()->delete(999999);
    }

}
