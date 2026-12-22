<?php

namespace Tests\Feature\Seo;

use Idea\Framework\Services\SeoPageService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeoPageRepositoryTest extends TestCase
{

    use DatabaseTransactions;

    public function test_reuses_seo_record_when_path_already_exists_for_old_object(): void
    {
        // SEO órfão da "categoria antiga" (object_id que não existe mais)
        DB::table('seo_pages')->insert([
            'path' => 'categoria-x',
            'object' => 'category',
            'object_id' => '999',
            'title' => 'Antigo',
        ]);

        // Nova categoria com o mesmo path: não pode estourar o índice único
        SeoPageService::saveSeoData(
            objectId: 101,
            object: 'category',
            seoPageData: [
                'object' => 'category',
                'object_id' => 101,
                'path' => 'categoria-x',
                'title' => 'Novo',
            ]
        );

        $this->assertDatabaseCount('seo_pages', 1);
        $this->assertDatabaseHas('seo_pages', [
            'path' => 'categoria-x',
            'object' => 'category',
            'object_id' => '101',
            'title' => 'Novo',
        ]);
    }

    public function test_creates_new_seo_record_when_path_is_free(): void
    {
        SeoPageService::saveSeoData(
            objectId: 102,
            object: 'category',
            seoPageData: [
                'object' => 'category',
                'object_id' => 102,
                'path' => 'categoria-y',
                'title' => 'Nova',
            ]
        );

        $this->assertDatabaseHas('seo_pages', [
            'path' => 'categoria-y',
            'object_id' => '102',
        ]);
    }

}
