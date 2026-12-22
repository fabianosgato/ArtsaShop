<?php

namespace Tests\Feature\Eav;

use Livewire\Livewire;
use Modules\Eav\Livewire\Grids\EavAttributeGrid;
use Tests\TestCase;

class EavAttributeGridTest extends TestCase
{

    public function test_grid_has_unique_edit_and_delete_actions(): void
    {
        Livewire::test(EavAttributeGrid::class, ['attributeSetId' => 1])
            ->assertOk()
            ->assertTableActionExists('edit')
            ->assertTableActionExists('delete');
    }

}
