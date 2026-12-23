<?php

namespace Tests\Feature\Idea\Seo;

use App\Models\SysStore;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeoRedirectTest extends TestCase
{

    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Loja necessária para o middleware IdentifyStoreByHost
        SysStore::query()->firstOrCreate(
            ['code' => 'default'],
            [
                'code_order' => 'D',
                'host' => 'localhost',
                'store_name' => 'Loja Teste',
                'layout' => '1column',
                'is_default' => true,
            ]
        );
    }

    private function makeRedirect(string $from, string $to, int $status = 301, bool $active = true): void
    {
        DB::table('seo_redirects')->insert([
            'from_path' => $from,
            'to_path' => $to,
            'status_code' => $status,
            'is_active' => $active,
        ]);
    }

    public function test_active_redirect_redirects(): void
    {
        $this->makeRedirect('pagina-antiga', '/pagina-nova');

        $this->get('/pagina-antiga')
            ->assertRedirect('/pagina-nova');
    }

    public function test_temporary_redirect_status_is_respected(): void
    {
        $this->makeRedirect('pagina-temp', '/destino-temp', 302);

        $this->get('/pagina-temp')
            ->assertStatus(302)
            ->assertRedirect('/destino-temp');
    }

    public function test_inactive_redirect_is_ignored(): void
    {
        $this->makeRedirect('pagina-inativa', '/destino', active: false);

        $this->get('/pagina-inativa')->assertNotFound();
    }

    public function test_not_found_is_logged_and_incremented(): void
    {
        $this->get('/url-inexistente-abc')->assertNotFound();
        $this->get('/url-inexistente-abc')->assertNotFound();

        $log = DB::table('seo_404_log')
            ->where('path', 'url-inexistente-abc')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame(2, (int) $log->hits);
    }

}
