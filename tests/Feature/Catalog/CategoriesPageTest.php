<?php

namespace Tests\Feature\Catalog;

use Livewire\Livewire;
use Modules\Catalog\Livewire\Categories\CategoriesPage;
use Tests\TestCase;

class CategoriesPageTest extends TestCase
{

    public function test_renders_and_resets_to_new_category(): void
    {
        Livewire::test(CategoriesPage::class)
            ->assertOk()
            ->call('newCategory')
            ->assertSet('categoryId', null);
    }

    public function test_new_category_uses_selected_category_as_parent(): void
    {
        Livewire::test(CategoriesPage::class)
            ->set('categoryId', 10)
            ->call('newCategory')
            ->assertSet('categoryId', null)
            ->assertSet('parentId', 10);
    }

}
