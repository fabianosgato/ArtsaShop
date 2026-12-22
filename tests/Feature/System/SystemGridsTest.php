<?php

namespace Tests\Feature\System;

use App\Models\SeoMetaTag;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\System\Livewire\Grids\CatalogProductStatusGrid;
use Modules\System\Livewire\Grids\SeoConfigGrid;
use Modules\System\Livewire\Grids\SysGroupGrid;
use Modules\System\Livewire\Grids\SysModuleGrid;
use Modules\System\Livewire\Grids\SysUserGrid;
use Tests\TestCase;

class SystemGridsTest extends TestCase
{

    use DatabaseTransactions;

    public function test_grids_render_with_delete_actions(): void
    {
        Livewire::test(SysGroupGrid::class)
            ->assertOk()
            ->assertTableActionExists('delete');

        Livewire::test(SysModuleGrid::class)
            ->assertOk()
            ->assertTableActionExists('delete');

        Livewire::test(SysUserGrid::class)
            ->assertOk()
            ->assertTableActionExists('delete');

        Livewire::test(CatalogProductStatusGrid::class)
            ->assertOk()
            ->assertTableActionExists('delete');

        Livewire::test(SeoConfigGrid::class)
            ->assertOk()
            ->assertTableActionExists('delete');
    }

    public function test_seo_config_grid_delete_removes_meta_tag_and_page_values(): void
    {
        $tagId = DB::table('seo_meta_tags')->insertGetId(['property' => 'og:teste']);
        $pageId = DB::table('seo_pages')->insertGetId(['path' => 'pagina-seo']);

        DB::table('seo_page_meta_tags')->insert([
            'seo_page_id' => $pageId,
            'seo_meta_tag_id' => $tagId,
            'content' => 'conteudo',
        ]);

        $record = SeoMetaTag::query()->find($tagId);

        Livewire::test(SeoConfigGrid::class)
            ->callTableAction('delete', $record);

        $this->assertDatabaseMissing('seo_meta_tags', ['seo_meta_tag_id' => $tagId]);
        $this->assertDatabaseMissing('seo_page_meta_tags', ['seo_meta_tag_id' => $tagId]);
    }

}

