<?php

namespace Tests\Feature\Idea\Seo;

use App\Models\CatalogProduct;
use App\Models\SysStore;
use Idea\Framework\Contracts\Seo\SeoStaticPage;
use Idea\Framework\Seo\SeoResponse;
use Idea\Framework\Seo\Traits\HasSeoResponse;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeoResponseTest extends TestCase
{

    use DatabaseTransactions;

    /**
     * Objeto simples usando a trait
     */
    private function seoPage(): object
    {
        return new class {
            use HasSeoResponse;
        };
    }

    public function test_product_without_seo_record_uses_defaults(): void
    {
        $product = new CatalogProduct([
            'name' => 'Produto SEO',
            'short_description' => 'Descrição curta',
        ]);
        $product->product_id = 1;

        $data = app(SeoResponse::class)->seoData($product);

        $this->assertSame('Produto SEO', $data->title);
        $this->assertSame('Descrição curta', $data->description);
        $this->assertFalse($data->noIndex);
        $this->assertFalse($data->noFollow);
    }

    public function test_store_without_seo_record_uses_defaults(): void
    {
        $store = new SysStore(['store_name' => 'Loja SEO']);
        $store->store_id = 1;

        $data = app(SeoResponse::class)->seoData($store);

        $this->assertSame('Loja SEO', $data->title);
        $this->assertEmpty($data->description);
    }

    public function test_static_page_no_follow_is_independent_from_no_index(): void
    {
        $page = new SeoStaticPage('contatos', 'Contato', noIndex: false, noFollow: true);

        $this->assertFalse($page->getDefaultNoIndex());
        $this->assertTrue($page->getDefaultNoFollow());
    }

    public function test_seo_meta_cache_is_shared_by_object_and_id(): void
    {
        $component = $this->seoPage();

        // Duas instâncias diferentes com o mesmo object/object_id
        $component->getSeoMetaTags(new SeoStaticPage('contatos', 'Primeiro título'));
        $first = view()->shared('seoData');

        $component->getSeoMetaTags(new SeoStaticPage('contatos', 'Segundo título'));
        $second = view()->shared('seoData');

        // A cache key é estável: retorna o primeiro resultado
        $this->assertSame('Primeiro título', $first->title);
        $this->assertSame('Primeiro título', $second->title);
    }


    public function test_stored_og_image_overrides_seo_data(): void
    {
        // Registro de SEO do produto + imagem OG cadastrada no admin
        $pageId = DB::table('seo_pages')->insertGetId([
            'path' => 'produto-og-' . uniqid(),
            'object' => 'product',
            'object_id' => '1',
            'title' => 'Produto OG',
        ]);

        DB::table('seo_page_images')->insert([
            'seo_page_id' => $pageId,
            'src' => 'http://localhost/storage/seo/og/imagem.jpg',
            'location' => 'og',
        ]);

        $product = new CatalogProduct(['name' => 'Produto OG']);
        $product->product_id = 1;

        $data = app(SeoResponse::class)->seoData($product);

        $this->assertSame('http://localhost/storage/seo/og/imagem.jpg', $data->image);
        $this->assertSame(['http://localhost/storage/seo/og/imagem.jpg'], $data->ogImages);
    }

}
