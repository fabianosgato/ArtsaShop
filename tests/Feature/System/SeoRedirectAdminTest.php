<?php

namespace Tests\Feature\System;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Modules\System\Livewire\Form\SeoRedirectForm;
use Modules\System\Livewire\Grids\Seo404LogGrid;
use Modules\System\Livewire\Grids\SeoRedirectGrid;
use Tests\TestCase;

class SeoRedirectAdminTest extends TestCase
{

    use DatabaseTransactions;

    public function test_grids_render(): void
    {
        Livewire::test(SeoRedirectGrid::class)->assertOk();
        Livewire::test(Seo404LogGrid::class)->assertOk();
    }

    public function test_form_creates_redirect(): void
    {
        Livewire::test(SeoRedirectForm::class, ['data' => [], 'params' => []])
            ->fillForm([
                'from_path' => '/pagina-antiga',
                'to_path' => '/pagina-nova',
                'status_code' => 301,
                'is_active' => true,
            ])
            ->call('save');

        $this->assertDatabaseHas('seo_redirects', [
            'from_path' => 'pagina-antiga',
            'to_path' => '/pagina-nova',
            'status_code' => 301,
        ]);
    }
}
