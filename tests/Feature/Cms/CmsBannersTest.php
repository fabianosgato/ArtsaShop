<?php

namespace Tests\Feature\Cms;

use App\Models\CmsBanner;
use App\Models\SysStore;
use Idea\Framework\Repository\Cms\CmsBannerRepository;
use Idea\Framework\Services\ServiceCache;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Cms\Livewire\Form\BannersForm;
use Tests\TestCase;

class CmsBannersTest extends TestCase
{

    use DatabaseTransactions;

    private int $storeId;

    protected function setUp(): void
    {
        parent::setUp();

        // Necessária para o select de loja do banner
        $this->storeId = SysStore::query()->create([
            'code' => 'default',
            'code_order' => 'D',
            'host' => 'localhost',
            'store_name' => 'Loja Teste',
            'layout' => '1column',
            'is_default' => true,
        ])->store_id;
    }

    private function makeBanner(string $local = 'banner_main_top', ?string $image = null): CmsBanner
    {
        Schema::disableForeignKeyConstraints();

        try {
            return CmsBanner::query()->create([
                'store_id' => $this->storeId,
                'banner_type' => 'banner_home',
                'banner_local' => $local,
                'title' => 'Banner Teste',
                'banner_url' => '/',
                'banner_order' => 1,
                'is_active' => 1,
                'image' => $image,
            ]);
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    public function test_banners_form_shows_updated_message_and_clears_cache(): void
    {
        $banner = $this->makeBanner();

        // Cache gravado com tags (mesmo padrão do componente do site)
        $cache = app(ServiceCache::class);
        $cache->remember('banner_home_banner_main_top', ['homepage'], fn() => 'antigo');

        Livewire::test(BannersForm::class, ['data' => $banner->toArray(), 'params' => []])
            ->fillForm(['title' => 'Banner Editado'])
            ->call('save');

        $this->assertSame('Banner atualizado com sucesso!', session('success'));

        // O cache foi invalidado (forgetByTags)
        $this->assertSame(
            'novo',
            $cache->remember('banner_home_banner_main_top', ['homepage'], fn() => 'novo')
        );
    }

    public function test_delete_banner_removes_image_and_record(): void
    {
        Storage::fake('public');

        $banner = $this->makeBanner(image: 'banners/teste.webp');
        Storage::disk('public')->put('banners/teste.webp', 'imagem');

        $deleted = CmsBannerRepository::deleteBanner($banner->banner_id);

        $this->assertTrue($deleted);
        $this->assertDatabaseMissing('cms_banners', ['banner_id' => $banner->banner_id]);
        Storage::disk('public')->assertMissing('banners/teste.webp');
    }

}
