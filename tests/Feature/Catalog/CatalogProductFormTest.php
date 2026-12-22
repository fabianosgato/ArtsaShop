<?php

namespace Tests\Feature\Catalog;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Catalog\Livewire\Products\Form\CatalogProductForm;
use Tests\TestCase;

class CatalogProductFormTest extends TestCase
{

    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Attribute sets necessários para o mount e para a troca de grupo
        DB::table('eav_attributes_set')->insert([
            [
                'attribute_set_id' => 1,
                'attribute_set_key' => 'teste',
                'attribute_set_name' => 'Teste',
            ],
            [
                'attribute_set_id' => 2,
                'attribute_set_key' => 'teste-2',
                'attribute_set_name' => 'Teste 2',
            ],
        ]);
    }

    /**
     * Insere um produto direto na tabela (sem constraints de FK para o teste)
     */
    private function insertProduct(string $sku): int
    {
        Schema::disableForeignKeyConstraints();

        try {
            return DB::table('catalog_product')->insertGetId([
                'sku' => $sku,
                'name' => 'Produto ' . $sku,
                'description' => '',
                'short_description' => '',
                'slug_key' => strtolower($sku),
                'qty' => 0,
                'weight' => 0,
                'volume_weight' => 0,
                'height' => 0,
                'width' => 0,
                'length' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    /**
     * Retorna as chaves de erro de validação do form
     */
    private function validationErrorKeys(array $mountData, array $fillData): array
    {
        $component = Livewire::test(CatalogProductForm::class, [
            'data' => $mountData,
            'params' => [],
        ])->fillForm($fillData);

        try {
            $component->instance()->form->getState();
            return [];
        } catch (ValidationException $e) {
            return array_keys($e->errors());
        }
    }

    public function test_sku_is_unique_on_create(): void
    {
        $this->insertProduct('SKU-EXISTENTE');

        // SKU duplicado -> erro de validação
        $errors = $this->validationErrorKeys(
            ['attribute_set_id' => 1],
            ['sku' => 'SKU-EXISTENTE']
        );
        $this->assertContains('data.sku', $errors);

        // SKU novo -> sem erro no campo sku
        $errors = $this->validationErrorKeys(
            ['attribute_set_id' => 1],
            ['sku' => 'SKU-NOVO']
        );
        $this->assertNotContains('data.sku', $errors);
    }

    public function test_sku_unique_ignores_the_same_product_on_edit(): void
    {        $productId = $this->insertProduct('SKU-EDIT');

        // Editando o próprio produto, o SKU dele não conta como duplicado
        $errors = $this->validationErrorKeys(
            [
                'attribute_set_id' => 1,
                'attribute_set_name' => 'Teste',
                'product_id' => $productId,
                'sku' => 'SKU-EDIT',
                'name' => 'Produto SKU-EDIT',
            ],
            ['sku' => 'SKU-EDIT']
        );

        $this->assertNotContains('data.sku', $errors);
    }

    public function test_form_maps_tags_state(): void
    {
        $component = Livewire::test(CatalogProductForm::class, [
            'data' => ['attribute_set_id' => 1],
            'params' => [],
        ])->fillForm(['tags' => [1, 2]]);

        $this->assertEquals([1, 2], $component->get('data.tags'));
    }

    public function test_attribute_set_change_on_create_does_not_error(): void
    {
        Livewire::test(CatalogProductForm::class, [
            'data' => ['attribute_set_id' => 1],
            'params' => [],
        ])
            ->set('data.attribute_set_id', 2)
            ->assertOk();
    }

    public function test_attribute_set_change_on_edit_updates_product(): void
    {
        $productId = $this->insertProduct('SKU-SET');

        Livewire::test(CatalogProductForm::class, [
            'data' => [
                'attribute_set_id' => 1,
                'attribute_set_name' => 'Teste',
                'product_id' => $productId,
                'sku' => 'SKU-SET',
                'name' => 'Produto SKU-SET',
            ],
            'params' => [],
        ])
            ->set('data.attribute_set_id', 2);

        $this->assertDatabaseHas('catalog_product', [
            'product_id' => $productId,
            'attribute_set_id' => 2,
        ]);
    }

}
