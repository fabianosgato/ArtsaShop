<?php

namespace Tests\Feature\Catalog;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Modules\Catalog\Livewire\Categories\CategoriesForm;
use Modules\Catalog\Services\Backend\CatalogCategoryBackendService;
use Tests\TestCase;

class CategoriesFormTest extends TestCase
{

    use DatabaseTransactions;

    public function test_creates_a_category_from_the_form(): void
    {
        Livewire::test(CategoriesForm::class, ['data' => [], 'params' => []])
            ->fillForm([
                'category' => 'Nova Categoria',
            ])
            ->call('save');

        $this->assertDatabaseHas('catalog_category_entity', [
            'category' => 'Nova Categoria',
            'category_path' => 'nova-categoria',
        ]);
    }

    public function test_deletes_the_category_from_the_form(): void
    {
        $category = app(CatalogCategoryBackendService::class)
            ->create(['category' => 'Para Excluir']);

        Livewire::test(CategoriesForm::class, [
            'data' => $category->toArray(),
            'params' => ['categoryId' => $category->entity_id],
        ])
            ->call('deleteCategory')
            ->assertRedirect(route('wsdadm.categories'));

        $this->assertDatabaseMissing('catalog_category_entity', [
            'entity_id' => $category->entity_id,
        ]);
    }

}
