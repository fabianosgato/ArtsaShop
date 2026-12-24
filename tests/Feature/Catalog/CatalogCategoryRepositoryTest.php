<?php

namespace Tests\Feature\Catalog;

use App\Models\CatalogCategoryEntity;
use Idea\Framework\Repository\Catalog\Category\CatalogCategoryRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CatalogCategoryRepositoryTest extends TestCase
{

    use DatabaseTransactions;

    private function makeCategory(array $attributes = []): CatalogCategoryEntity
    {
        return CatalogCategoryEntity::query()->create(array_merge([
            'parent_id' => 0,
            'category' => 'Categoria',
            'slug_key' => 'categoria',
            'category_path' => 'categoria',
            'level' => 0,
        ], $attributes));
    }

    public function test_get_category_by_parent_id_returns_null_when_missing(): void
    {
        $this->assertNull(
            CatalogCategoryRepository::getCategoryByParentId(999999)
        );
    }

    public function test_save_or_update_propagates_path_to_descendants(): void
    {
        $root = $this->makeCategory([
            'category' => 'Brinquedos',
            'slug_key' => 'brinquedos',
            'category_path' => 'brinquedos',
        ]);

        $child = $this->makeCategory([
            'parent_id' => $root->entity_id,
            'category' => 'Camas',
            'slug_key' => 'brinquedos/camas',
            'category_path' => 'brinquedos/camas',
            'level' => 1,
        ]);

        // Renomeia a raiz
        CatalogCategoryRepository::saveOrUpdate([
            'entity_id' => $root->entity_id,
            'category' => 'Brinquedos e Hobbies',
        ]);

        $root->refresh();
        $child->refresh();

        $this->assertSame('brinquedos-e-hobbies', $root->slug_key);
        $this->assertSame('brinquedos-e-hobbies', $root->category_path);

        $this->assertSame('brinquedos-e-hobbies/camas', $child->slug_key);
        $this->assertSame('brinquedos-e-hobbies/camas', $child->category_path);
        $this->assertSame(1, (int) $child->level);
    }

    public function test_save_category_tree_updates_node_by_parent_and_name(): void
    {
        $created = CatalogCategoryRepository::saveCategoryTree([
            'parent_id' => 0,
            'category' => 'Brinquedos',
            'category_path' => 'brinquedos',
            'slug_key' => 'brinquedos',
            'level' => 0,
        ]);

        // Mesmo nó com novo caminho (renomeação do grupo de atributos)
        $updated = CatalogCategoryRepository::saveCategoryTree([
            'parent_id' => 0,
            'category' => 'Brinquedos',
            'category_path' => 'brinquedos-e-hobbies',
            'slug_key' => 'brinquedos-e-hobbies',
            'level' => 0,
        ]);

        $this->assertSame($created->entity_id, $updated->entity_id);
        $this->assertSame('brinquedos-e-hobbies', $updated->category_path);
        $this->assertSame(1, CatalogCategoryEntity::query()->where('category', 'Brinquedos')->count());
    }

    public function test_menu_categories_expose_real_has_products(): void
    {
        $root = $this->makeCategory([
            'category' => 'Departamento',
            'slug_key' => 'departamento',
            'category_path' => 'departamento',
        ]);

        $child = $this->makeCategory([
            'parent_id' => $root->entity_id,
            'category' => 'Filha',
            'slug_key' => 'departamento/filha',
            'category_path' => 'departamento/filha',
            'level' => 1,
        ]);

        // Produto vinculado apenas à categoria filha
        Schema::disableForeignKeyConstraints();
        DB::table('catalog_category_product')->insert([
            'category_id' => $child->entity_id,
            'product_id' => 1,
            'position' => 0,
        ]);
        Schema::enableForeignKeyConstraints();

        $menu = CatalogCategoryRepository::getMenuCategories();

        $department = collect($menu)->firstWhere('entityId', $root->entity_id);
        $childNode = collect($department['children'])->firstWhere('entityId', $child->entity_id);

        $this->assertFalse($department['hasProducts']);
        $this->assertTrue($childNode['hasProducts']);
    }

}
