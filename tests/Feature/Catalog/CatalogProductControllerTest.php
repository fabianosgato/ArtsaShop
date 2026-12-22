<?php

namespace Tests\Feature\Catalog;

use App\Models\SysStore;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CatalogProductControllerTest extends TestCase
{

    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Loja necessária para o middleware IdentifyStoreByHost
        SysStore::query()->create([
            'code' => 'default',
            'code_order' => 'D',
            'host' => 'localhost',
            'store_name' => 'Loja Teste',
            'layout' => '1column',
            'is_default' => true,
        ]);
    }

    public function test_show_redirects_when_product_does_not_exist(): void
    {
        $this->actingAs(User::factory()->make())
            ->get('/wsdadm/catalog/products/show/999999')
            ->assertRedirect(route('wsdadm.catalog.products'));
    }

    public function test_edit_redirects_when_product_does_not_exist(): void
    {
        $this->actingAs(User::factory()->make())
            ->get('/wsdadm/catalog/products/edit/999999')
            ->assertRedirect(route('wsdadm.catalog.products'));
    }

    public function test_reorder_images_without_payload_does_not_error(): void
    {
        $this->actingAs(User::factory()->make())
            ->post('/wsdadm/catalog/products/reorder-images')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'media' => [],
            ]);
    }

}
