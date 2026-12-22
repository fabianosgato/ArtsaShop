<?php

namespace Tests\Feature\Catalog;

use App\Models\CatalogProduct;
use Modules\Catalog\Services\Seo\ProductSeoService;
use Tests\TestCase;

class ProductSeoServiceTest extends TestCase
{

    private function makeProduct(): CatalogProduct
    {
        $product = new CatalogProduct([
            'name' => 'Produto SEO',
            'short_description' => 'Curta',
            'description' => 'Longa',
            'slug_key' => 'produto-seo',
            'sku' => 'SKU-SEO',
        ]);

        $product->product_id = 1;
        $product->image = 'https://exemplo.com/thumb.webp';

        return $product;
    }

    public function test_uses_main_image_in_seo(): void
    {
        $seo = app(ProductSeoService::class)->prepareProductSeo(
            $this->makeProduct(),
            ['default' => ['product_page' => 'https://exemplo.com/main.webp']]
        );

        $this->assertSame('https://exemplo.com/main.webp', $seo->data()->image);
    }

    public function test_falls_back_to_logo_without_images(): void
    {
        $seo = app(ProductSeoService::class)->prepareProductSeo(
            $this->makeProduct(),
            []
        );

        $this->assertSame(asset('images/frontend/logo.webp'), $seo->data()->image);
    }

}
