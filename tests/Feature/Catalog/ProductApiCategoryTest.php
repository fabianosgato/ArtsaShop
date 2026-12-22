<?php

namespace Tests\Feature\Catalog;

use App\Models\CatalogProduct;
use Modules\Catalog\Services\Frontend\ProductListingService;
use ReflectionMethod;
use Tests\TestCase;

class ProductApiCategoryTest extends TestCase
{

    private function productCategory(CatalogProduct $product): array
    {
        $service = app(ProductListingService::class);
        $method = new ReflectionMethod($service, 'productCategory');

        return $method->invoke($service, $product);
    }

    public function test_returns_category_from_product(): void
    {
        $product = new CatalogProduct();
        $product->category_name = 'Categoria X';
        $product->category_slug_key = 'categoria-x';

        $this->assertSame(
            ['categorySlug' => 'categoria-x', 'categoryName' => 'Categoria X'],
            $this->productCategory($product)
        );
    }

    public function test_returns_empty_category_when_attribute_set_has_no_category(): void
    {
        $product = new CatalogProduct();
        $product->attribute_set_id = 1;
        $product->category_name = null;
        $product->category_slug_key = null;

        $this->assertSame(
            ['categorySlug' => '', 'categoryName' => ''],
            $this->productCategory($product)
        );
    }

    public function test_coalesces_partial_category_data(): void
    {
        $product = new CatalogProduct();
        $product->category_name = null;
        $product->category_slug_key = 'categoria-x';

        $this->assertSame(
            ['categorySlug' => 'categoria-x', 'categoryName' => ''],
            $this->productCategory($product)
        );
    }

}
