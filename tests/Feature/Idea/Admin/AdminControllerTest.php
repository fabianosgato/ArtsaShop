<?php

namespace Tests\Feature\Idea\Admin;

use Idea\Framework\Admin\AdminController;
use Idea\Framework\Admin\Components\GridsTitlesCompoments;
use Tests\TestCase;

class AdminControllerTest extends TestCase
{

    public function test_admin_controller_works_without_current_route(): void
    {
        // Sem rota atual (fora do contexto de request) não pode quebrar
        $controller = new class extends AdminController {
        };

        $this->assertTrue($controller->buttonInsert);
    }

    public function test_titles_component_renders_without_current_route(): void
    {
        $component = new GridsTitlesCompoments();

        $this->assertNotNull($component->render());
    }

}
