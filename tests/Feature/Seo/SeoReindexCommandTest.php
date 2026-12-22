<?php

namespace Tests\Feature\Seo;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeoReindexCommandTest extends TestCase
{

    use DatabaseTransactions;

    private int $seoPageId;
    private int $siteNameTagId;
    private int $authorTagId;
    private int $ogImageTagId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seoPageId = DB::table('seo_pages')->insertGetId([
            'path' => 'categoria-x',
            'object' => 'category',
            'object_id' => '1',
            'canonical_url' => 'https://cliente-antigo.com/categoria-x',
        ]);

        $this->siteNameTagId = DB::table('seo_meta_tags')->insertGetId(['property' => 'og:site_name']);
        $this->authorTagId = DB::table('seo_meta_tags')->insertGetId(['name' => 'author']);
        $this->ogImageTagId = DB::table('seo_meta_tags')->insertGetId(['property' => 'og:image']);

        DB::table('seo_page_meta_tags')->insert([
            ['seo_page_id' => $this->seoPageId, 'seo_meta_tag_id' => $this->siteNameTagId, 'content' => 'Cliente Antigo'],
            ['seo_page_id' => $this->seoPageId, 'seo_meta_tag_id' => $this->authorTagId, 'content' => 'Cliente Antigo'],
            ['seo_page_id' => $this->seoPageId, 'seo_meta_tag_id' => $this->ogImageTagId, 'content' => 'https://cliente-antigo.com/storage/produto.webp'],
            ['seo_page_id' => $this->seoPageId, 'seo_meta_tag_id' => $this->ogImageTagId, 'content' => 'https://youtu.be/abc123'],
        ]);
    }

    public function test_reindex_updates_urls_and_site_name(): void
    {
        $this->artisan('seo:reindex', [
            '--url' => 'https://novo.com',
            '--name' => 'Novo Site',
            '--force' => true,
        ])->assertSuccessful();

        // Canonical regenerado a partir do path
        $this->assertDatabaseHas('seo_pages', [
            'seo_page_id' => $this->seoPageId,
            'canonical_url' => 'https://novo.com/categoria-x',
        ]);

        // Nome do site nas meta tags
        $this->assertDatabaseHas('seo_page_meta_tags', [
            'seo_meta_tag_id' => $this->siteNameTagId,
            'content' => 'Novo Site',
        ]);
        $this->assertDatabaseHas('seo_page_meta_tags', [
            'seo_meta_tag_id' => $this->authorTagId,
            'content' => 'Novo Site',
        ]);

        // Host antigo trocado nas URLs e YouTube preservado
        $this->assertDatabaseHas('seo_page_meta_tags', [
            'seo_meta_tag_id' => $this->ogImageTagId,
            'content' => 'https://novo.com/storage/produto.webp',
        ]);
        $this->assertDatabaseHas('seo_page_meta_tags', [
            'seo_meta_tag_id' => $this->ogImageTagId,
            'content' => 'https://youtu.be/abc123',
        ]);
    }

    public function test_dry_run_does_not_change_data(): void
    {
        $this->artisan('seo:reindex', [
            '--url' => 'https://novo.com',
            '--name' => 'Novo Site',
            '--dry-run' => true,
        ])->assertSuccessful();

        $this->assertDatabaseHas('seo_pages', [
            'seo_page_id' => $this->seoPageId,
            'canonical_url' => 'https://cliente-antigo.com/categoria-x',
        ]);
        $this->assertDatabaseHas('seo_page_meta_tags', [
            'seo_meta_tag_id' => $this->siteNameTagId,
            'content' => 'Cliente Antigo',
        ]);
        $this->assertDatabaseHas('seo_page_meta_tags', [
            'seo_meta_tag_id' => $this->ogImageTagId,
            'content' => 'https://cliente-antigo.com/storage/produto.webp',
        ]);
    }

    public function test_from_option_limits_hosts(): void
    {
        $this->artisan('seo:reindex', [
            '--url' => 'https://novo.com',
            '--from' => ['outro-host.com'],
            '--force' => true,
        ])->assertSuccessful();

        // Host não listado não é trocado nas URLs
        $this->assertDatabaseHas('seo_page_meta_tags', [
            'seo_meta_tag_id' => $this->ogImageTagId,
            'content' => 'https://cliente-antigo.com/storage/produto.webp',
        ]);
    }

}
