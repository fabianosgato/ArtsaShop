<?php

namespace Tests\Feature\Brands;

use App\Models\CatalogProductBrand;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BrandsApiTest extends TestCase
{

    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Usuário em memória (não precisa de banco para autenticar)
        Sanctum::actingAs(User::factory()->make());
    }

    public function test_deletes_brand_without_products(): void
    {
        $brand = CatalogProductBrand::query()->create([
            'brand_name' => 'Marca API Exclusão',
            'brand_key' => 'marca-api-exclusao',
        ]);

        $this->deleteJson("/api/v1/brands/{$brand->brand_key}")
            ->assertOk()
            ->assertJsonPath('request_info.success', true)
            ->assertJsonPath('data.brand_id', $brand->brand_id);

        $this->assertDatabaseMissing('catalog_product_brands', [
            'brand_id' => $brand->brand_id,
        ]);
    }

    public function test_returns_404_when_brand_does_not_exist(): void
    {
        $this->deleteJson('/api/v1/brands/marca-inexistente')
            ->assertNotFound()
            ->assertJsonPath('request_info.success', false);
    }

    public function test_updates_brand_identified_by_route_key_without_duplicating(): void
    {
        $brand = CatalogProductBrand::query()->create([
            'brand_name' => 'Marca Original',
            'brand_key' => 'marca-original',
        ]);

        $this->putJson("/api/v1/brands/{$brand->brand_key}", [
            'brandName' => 'Marca Alterada',
            'brandKey' => 'marca-nova', // deve ser ignorada (a rota identifica a marca)
        ])
            ->assertOk()
            ->assertJsonPath('request_info.success', true)
            ->assertJsonPath('data.brandId', $brand->brand_id);

        // A marca existente foi atualizada (sem duplicar e mantendo a key)
        $this->assertDatabaseHas('catalog_product_brands', [
            'brand_id' => $brand->brand_id,
            'brand_name' => 'Marca Alterada',
            'brand_key' => 'marca-original',
        ]);

        // Nenhuma marca duplicada foi criada
        $this->assertDatabaseMissing('catalog_product_brands', [
            'brand_key' => 'marca-nova',
        ]);
    }

    public function test_update_returns_404_when_brand_does_not_exist(): void
    {
        $this->putJson('/api/v1/brands/marca-inexistente', [
            'brandName' => 'Qualquer',
        ])
            ->assertNotFound()
            ->assertJsonPath('request_info.success', false);
    }

    public function test_update_requires_brand_name(): void
    {
        $brand = CatalogProductBrand::query()->create([
            'brand_name' => 'Marca Sem Nome',
            'brand_key' => 'marca-sem-nome',
        ]);

        $this->putJson("/api/v1/brands/{$brand->brand_key}", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['brandName']);
    }

    public function test_store_creates_brand(): void
    {
        $this->postJson('/api/v1/brands', [
            'brandName' => 'Marca da API',
            'brandKey' => 'marca-da-api',
        ])
            ->assertCreated()
            ->assertJsonPath('request_info.success', true)
            ->assertJsonPath('data.brandName', 'Marca da API');

        $this->assertDatabaseHas('catalog_product_brands', [
            'brand_key' => 'marca-da-api',
        ]);
    }

    public function test_store_validates_required_fields(): void
    {
        $this->postJson('/api/v1/brands', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['brandName', 'brandKey']);
    }

    public function test_index_uses_same_contract_as_store(): void
    {
        CatalogProductBrand::query()->create([
            'brand_name' => 'Marca Listada',
            'brand_key' => 'marca-listada',
        ]);

        $this->getJson('/api/v1/brands')
            ->assertOk()
            ->assertJsonPath('request_info.success', true)
            ->assertJsonStructure([
                'data' => [
                    ['brandId', 'brandName', 'brandKey', 'brandUrl'],
                ],
            ]);
    }

}
