<?php

namespace Tests\Feature\Cms;

use App\Models\CmsBlock;
use App\Models\CmsPage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Cms\Livewire\Form\BlocksForm;
use Modules\Cms\Livewire\Form\PagesForm;
use Tests\TestCase;

class CmsFormsTest extends TestCase
{

    use DatabaseTransactions;

    public function test_blocks_form_shows_updated_message_on_edit(): void
    {
        $block = CmsBlock::query()->create([
            'title' => 'Bloco',
            'identifier' => 'bloco-teste',
            'content' => 'conteudo',
            'is_active' => 1,
        ]);

        Livewire::test(BlocksForm::class, ['data' => $block->toArray(), 'params' => []])
            ->fillForm(['title' => 'Bloco Editado'])
            ->call('save');

        $this->assertSame('Bloco atualizado com sucesso!', session('success'));
        $this->assertDatabaseHas('cms_block', [
            'block_id' => $block->block_id,
            'title' => 'Bloco Editado',
        ]);
    }

    public function test_pages_form_creates_page_with_seo_and_url_rewrite(): void
    {
        Livewire::test(PagesForm::class, ['data' => [], 'params' => []])
            ->fillForm([
                'title' => 'Minha Página',
                'content' => '<p>Conteúdo</p>',
                'is_active' => 1,
            ])
            ->call('save');

        $page = CmsPage::query()->where('slug_key', 'minha-pagina')->first();

        $this->assertNotNull($page);

        $this->assertDatabaseHas('seo_pages', [
            'object' => 'cms',
            'object_id' => (string) $page->page_id,
            'path' => 'minha-pagina',
        ]);

        $this->assertDatabaseHas('sys_url_rewrite', [
            'request_path' => 'minha-pagina',
            'target_path' => 'cms/' . $page->page_id,
        ]);
    }

    public function test_pages_form_keeps_seo_path_in_sync_on_edit(): void
    {
        $page = CmsPage::query()->create([
            'title' => 'Página Antiga',
            'content' => 'conteudo',
            'slug_key' => 'pagina-antiga',
            'is_active' => true,
        ]);

        DB::table('seo_pages')->insert([
            'path' => 'pagina-antiga',
            'object' => 'cms',
            'object_id' => (string) $page->page_id,
        ]);

        Livewire::test(PagesForm::class, ['data' => $page->toArray(), 'params' => []])
            ->fillForm(['title' => 'Página Nova'])
            ->call('save');

        $this->assertDatabaseHas('seo_pages', [
            'object' => 'cms',
            'object_id' => (string) $page->page_id,
            'path' => 'pagina-nova',
        ]);
    }

}
