<?php

namespace Tests\Feature\Api;

use App\Models\SysStore;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HealthTest extends TestCase
{

    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Inicia transação para não persistir dados no banco de teste
        $this->beginDatabaseTransaction();

        // Garante uma loja padrão cadastrada (mesmo padrão dos testes SalesApiTest e ReviewTest),
        // pois o middleware IdentifyStoreByHost é executado nas rotas da API.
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

    public function test_health_returns_up_when_database_is_connected(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('status', 'up')
            ->assertJsonPath('database', 'connected')
            ->assertJsonStructure([
                'status',
                'timestamp',
                'environment',
                'database',
                'version',
            ]);
    }

    public function test_health_returns_json_content_type(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertHeader('content-type', 'application/json');
    }

}
