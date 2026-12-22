<?php

namespace Tests\Feature\Catalog;

use App\Models\CatalogProduct;
use Modules\Catalog\Transformers\CatalogProductResource;
use Tests\TestCase;

class CatalogProductResourceTest extends TestCase
{

    public function test_formats_nullable_price_and_dimensions(): void
    {
        $product = new CatalogProduct([
            'sku' => 'SKU-R',
            'name' => 'Produto Resource',
            'description' => '',
            'short_description' => '',
            'slug_key' => 'produto-resource',
            'qty' => 1,
        ]);

        $product->product_id = 1;
        $product->attribute_set_key = 'set';
        $product->attribute_set_name = 'Set';
        $product->brand_name = 'Marca';
        $product->brand_key = 'marca';
        $product->price = null;
        $product->final_price = null;
        $product->status = 'Em Estoque';
        $product->weight = 1234.5;
        $product->volume_weight = 1;
        $product->height = 1;
        $product->width = 1;
        $product->length = 1;
        $product->ean = null;
        $product->image = null;
        $product->thumbnail = null;
        $product->video_url = null;

        $data = (new CatalogProductResource($product))->resolve();

        $sku = $data['skus']['SKU-R'];

        // Preço nulo não gera deprecation e vira zero formatado
        $this->assertSame('0.00', $sku['prices']['price']);
        $this->assertSame('0.00', $sku['prices']['finalPrice']);

        // Sem separador de milhar (1234.50, e não 1,234.50)
        $this->assertSame('1234.50', $sku['dimensions']['weight']);
        $this->assertSame('1.00', $sku['dimensions']['height']);
    }

}
