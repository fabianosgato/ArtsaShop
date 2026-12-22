<?php

namespace Tests\Feature\Cms;

use App\Models\CmsPage;
use Idea\Framework\Repository\Cms\CmsPageRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CmsPageRepositoryTest extends TestCase
{

    use DatabaseTransactions;

    public function test_get_page_returns_only_active_pages(): void
    {
        $active = CmsPage::query()->create([
            'title' => 'Ativa',
            'content' => 'conteudo',
            'slug_key' => 'ativa',
            'is_active' => true,
        ]);

        $inactive = CmsPage::query()->create([
            'title' => 'Inativa',
            'content' => 'conteudo',
            'slug_key' => 'inativa',
            'is_active' => false,
        ]);

        $this->assertNotNull(CmsPageRepository::getPage($active->page_id));
        $this->assertNull(CmsPageRepository::getPage($inactive->page_id));
    }

}
