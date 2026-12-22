<?php

namespace Tests\Feature\Catalog;

use Livewire\Livewire;
use Modules\Catalog\Livewire\Products\Grids\CatalogProductGrid;
use Tests\TestCase;

class CatalogProductGridTest extends TestCase
{

    public function test_grid_renders_with_brand_bulk_action(): void
    {
        Livewire::test(CatalogProductGrid::class)
            ->assertOk()
            ->assertTableActionExists('delete')
            ->assertTableBulkActionExists('updateBrands')
            ->assertTableBulkActionExists('updateAttributeSets')
            ->assertTableBulkActionExists('deleteProducts');
    }

}
