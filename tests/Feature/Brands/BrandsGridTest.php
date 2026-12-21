<?php

namespace Tests\Feature\Brands;

use App\Models\CatalogProductBrand;
use Livewire\Livewire;
use Modules\Brands\Livewire\Grids\BrandsGrid;
use Tests\TestCase;

class BrandsGridTest extends TestCase
{

    public function test_deletes_brand_without_products(): void
    {
        $brand = CatalogProductBrand::query()->create([
            'brand_name' => 'Marca Teste Exclusão',
            'brand_key' => 'marca-teste-exclusao',
        ]);

        Livewire::test(BrandsGrid::class)
            ->callTableAction('delete', $brand);

        $this->assertDatabaseMissing('catalog_product_brands', [
            'brand_id' => $brand->brand_id,
        ]);
    }

}
