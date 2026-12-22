<?php

namespace Tests\Feature\Cms;

use App\Models\CmsBanner;
use App\Models\CmsPage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Cms\Livewire\Grids\BannersGrid;
use Modules\Cms\Livewire\Grids\PagesGrid;
use Tests\TestCase;

class CmsGridsTest extends TestCase
{

    use DatabaseTransactions;

    public function test_pages_grid_delete_cleans_seo_and_url_rewrite(): void
    {
        $page = CmsPage::query()->create([
            'title' => 'Página Grid',
            'content' => 'conteudo',
            'slug_key' => 'pagina-grid',
            'is_active' => true,
        ]);

        DB::table('seo_pages')->insert([
            'path' => 'pagina-grid',
            'object' => 'cms',
            'object_id' => (string) $page->page_id,
        ]);

        DB::table('sys_url_rewrite')->insert([
            'request_path' => 'pagina-grid',
            'target_path' => 'cms/' . $page->page_id,
            'target_type' => 'cms',
        ]);

        Livewire::test(PagesGrid::class)
            ->callTableAction('delete', $page);

        $this->assertDatabaseMissing('cms_page', ['page_id' => $page->page_id]);
        $this->assertDatabaseMissing('seo_pages', ['object' => 'cms', 'object_id' => (string) $page->page_id]);
        $this->assertDatabaseMissing('sys_url_rewrite', ['target_path' => 'cms/' . $page->page_id]);
    }

    public function test_banners_grid_delete_removes_image(): void
    {
        Storage::fake('public');

        Schema::disableForeignKeyConstraints();

        try {
            $banner = CmsBanner::query()->create([
                'store_id' => 1,
                'banner_type' => 'banner_home',
                'banner_local' => 'banner_main_top',
                'title' => 'Banner Grid',
                'banner_url' => '/',
                'banner_order' => 1,
                'is_active' => 1,
                'image' => 'banners/grid.webp',
            ]);
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        Storage::disk('public')->put('banners/grid.webp', 'imagem');

        Livewire::test(BannersGrid::class)
            ->callTableAction('delete', $banner);

        $this->assertDatabaseMissing('cms_banners', ['banner_id' => $banner->banner_id]);
        Storage::disk('public')->assertMissing('banners/grid.webp');
    }

}
