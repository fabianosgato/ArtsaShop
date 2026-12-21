<?php

namespace Tests\Feature\Brands;

use App\Models\CatalogProductBrand;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Modules\Brands\Livewire\Form\CatalogProductBrandForm;
use Tests\TestCase;

class BrandsAdminTest extends TestCase
{

    use DatabaseTransactions;

    public function test_edit_redirects_when_brand_does_not_exist(): void
    {
        // Loja necessária para o middleware IdentifyStoreByHost
        \App\Models\SysStore::query()->create([
            'code' => 'default',
            'code_order' => 'D',
            'host' => 'localhost',
            'store_name' => 'Loja Teste',
            'layout' => '1column',
            'is_default' => true,
        ]);

        $this->actingAs(\App\Models\User::factory()->make())
            ->get('/wsdadm/brands/edit/999999')
            ->assertRedirect(route('wsdadm.brands'));
    }

    public function test_form_generates_brand_key_from_brand_name(): void
    {
        $brand = CatalogProductBrand::query()->create([
            'brand_name' => 'Marca Antiga',
            'brand_key' => 'marca-antiga',
            'page_title' => 'Titulo Antigo',
            'content' => 'Conteudo',
            'is_salable' => true,
        ]);

        Livewire::test(CatalogProductBrandForm::class, ['data' => $brand->toArray(), 'params' => []])
            ->fillForm([
                'brand_name' => 'Marca Nova',
                'page_title' => 'Titulo Diferente',
                'content' => 'Novo conteudo',
                'is_salable' => 1,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        // A key vem do nome da marca (não do título da página)
        $this->assertDatabaseHas('catalog_product_brands', [
            'brand_id' => $brand->brand_id,
            'brand_name' => 'Marca Nova',
            'brand_key' => 'marca-nova',
        ]);

        // Mensagem de atualização (não de criação)
        $this->assertSame('Marca atualizada com sucesso', session('success'));
    }

    public function test_form_shows_created_message_for_new_brand(): void
    {
        Livewire::test(CatalogProductBrandForm::class, ['data' => [], 'params' => []])
            ->fillForm([
                'brand_name' => 'Marca Criada',
                'page_title' => 'Titulo da Marca',
                'content' => 'Conteudo',
                'is_salable' => 1,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('catalog_product_brands', [
            'brand_name' => 'Marca Criada',
            'brand_key' => 'marca-criada',
        ]);

        $this->assertSame('Marca criada com sucesso!', session('success'));
    }

}
