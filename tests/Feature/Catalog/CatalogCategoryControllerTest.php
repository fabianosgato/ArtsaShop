<?php

namespace Tests\Feature\Catalog;

use App\Models\SysStore;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogCategoryControllerTest extends TestCase
{

    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Loja necessária para o middleware IdentifyStoreByHost
        SysStore::query()->create([
            'code' => 'default',
            'code_order' => 'D',
            'host' => 'localhost',
            'store_name' => 'Loja Teste',
            'layout' => '1column',
            'is_default' => true,
        ]);
    }

    public function test_returns_404_when_category_does_not_exist(): void
    {
        // URL amigável apontando para uma categoria inexistente
        DB::table('sys_url_rewrite')->insert([
            'request_path' => 'categoria-inexistente',
            'target_path' => 'category/999999',
            'target_type' => 'category',
        ]);

        $this->get('/categoria-inexistente')
            ->assertNotFound();
    }

    public function test_returns_category_page_when_category_exists(): void
    {
        $categoryId = DB::table('catalog_category_entity')->insertGetId([
            'parent_id' => 0,
            'category' => 'Categoria Teste',
            'slug_key' => 'categoria-teste',
            'level' => 0,
            'category_path' => 'categoria-teste',
        ]);

        DB::table('sys_url_rewrite')->insert([
            'request_path' => 'categoria-teste',
            'target_path' => 'category/' . $categoryId,
            'target_type' => 'category',
        ]);

        $this->get('/categoria-teste')
            ->assertOk()
            ->assertSee('Categoria Teste');
    }

}
