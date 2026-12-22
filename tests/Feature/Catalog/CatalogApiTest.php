<?php

namespace Tests\Feature\Catalog;

use App\Models\CatalogProduct;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Modules\Catalog\Services\Backend\ProductCrudService;
use Tests\TestCase;

class CatalogApiTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->make());
    }

    /**
     * Produto em memória com os campos usados pelo CatalogProductResource.
     */
    private function makeProduct(): CatalogProduct
    {
        $product = new CatalogProduct([
            'sku' => 'TESTE-API',
            'name' => 'Produto Teste',
            'description' => 'Descrição',
            'short_description' => 'Curta',
            'slug_key' => 'produto-teste',
            'ean' => '123',
            'qty' => 1,
        ]);

        $product->product_id = 1;
        $product->image = null;
        $product->thumbnail = null;
        $product->video_url = null;
        $product->brand_name = 'Marca';
        $product->brand_key = 'marca';
        $product->attribute_set_key = 'set';
        $product->attribute_set_name = 'Set';
        $product->price = 10.0;
        $product->final_price = 9.0;
        $product->status = 'in-stock';
        $product->weight = 1.0;
        $product->volume_weight = 1.0;
        $product->height = 1.0;
        $product->width = 1.0;
        $product->length = 1.0;
        $product->updated_at = now();

        return $product;
    }

    public function test_store_resolves_service_from_container(): void
    {
        $product = $this->makeProduct();

        $service = Mockery::mock(ProductCrudService::class);
        $service->shouldReceive('saveOrUpdate')
            ->once()
            ->withArgs(fn(string $productSku) => $productSku === 'TESTE-API')
            ->andReturn($product);

        $this->app->instance(ProductCrudService::class, $service);

        $this->postJson('/api/v1/catalog', [
            'skus' => [
                ['productSku' => 'TESTE-API'],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('request_info.success', true);
    }

    public function test_store_returns_422_without_sku(): void
    {
        $this->postJson('/api/v1/catalog', [
            'skus' => [],
        ])
            ->assertUnprocessable();
    }

}
