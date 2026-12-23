<?php

namespace Tests\Feature\Idea\Seo;

use App\Models\CatalogProduct;
use App\Models\SysStore;
use Idea\Framework\Contracts\Seo\SeoStaticPage;
use Idea\Framework\Seo\SeoResponse;
use Idea\Framework\Seo\Traits\HasSeoResponse;
use Tests\TestCase;

class SeoResponseTest extends TestCase
{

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

}
