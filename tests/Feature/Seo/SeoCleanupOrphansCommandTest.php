<?php

namespace Tests\Feature\Seo;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeoCleanupOrphansCommandTest extends TestCase
{

    use DatabaseTransactions;

    private function makeCategory(): int
    {
        return DB::table('catalog_category_entity')->insertGetId([
            'parent_id' => 0,
            'category' => 'Categoria Válida',
            'slug_key' => 'categoria-valida',
            'category_path' => 'categoria-valida',
            'level' => 0,
        ]);
    }

    public function test_dry_run_does_not_delete_orphans(): void
    {
        DB::table('seo_pages')->insert([
            'path' => 'cat-orfa-dry',
            'object' => 'category',
            'object_id' => '999999',
        ]);

        $this->artisan('seo:cleanup-orphans --dry-run')->assertSuccessful();

        $this->assertDatabaseHas('seo_pages', ['path' => 'cat-orfa-dry']);
    }

    public function test_removes_orphans_and_keeps_valid_records(): void
    {
        $categoryId = $this->makeCategory();

        DB::table('seo_pages')->insert([
            [
                'path' => 'cat-valida',
                'object' => 'category',
                'object_id' => (string) $categoryId,
            ],
            [
                'path' => 'cat-orfa',
                'object' => 'category',
                'object_id' => '999999',
            ],
        ]);

        $this->artisan('seo:cleanup-orphans --force')->assertSuccessful();

        $this->assertDatabaseHas('seo_pages', ['path' => 'cat-valida']);
        $this->assertDatabaseMissing('seo_pages', ['path' => 'cat-orfa']);
    }

    public function test_does_not_validate_unknown_objects(): void
    {
        DB::table('seo_pages')->insert([
            'path' => 'pagina-estatica',
            'object' => 'static_page',
            'object_id' => 'contato',
        ]);

        $this->artisan('seo:cleanup-orphans --force')->assertSuccessful();

        // Tipos sem entidade no banco não são removidos
        $this->assertDatabaseHas('seo_pages', ['path' => 'pagina-estatica']);
    }

}
