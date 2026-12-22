<?php

namespace Tests\Feature\Cms;

use App\Models\CmsBlock;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Cms\View\Components\Frontend\CmsBlockComponent;
use Tests\TestCase;

class CmsBlockComponentTest extends TestCase
{

    use DatabaseTransactions;

    public function test_block_component_ignores_inactive_blocks(): void
    {
        CmsBlock::query()->create([
            'title' => 'Ativo',
            'identifier' => 'bloco-a',
            'content' => '<p>A</p>',
            'is_active' => 1,
        ]);

        CmsBlock::query()->create([
            'title' => 'Inativo',
            'identifier' => 'bloco-b',
            'content' => '<p>B</p>',
            'is_active' => 0,
        ]);

        $this->assertSame('<p>A</p>', (new CmsBlockComponent('bloco-a'))->blockContent->content);
        $this->assertNull((new CmsBlockComponent('bloco-b'))->blockContent);
    }

}
