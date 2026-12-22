<?php

namespace Tests\Feature\System;

use App\Models\SysStore;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\System\Services\SysStoreService;
use Tests\TestCase;

class SysStoreServiceTest extends TestCase
{

    use DatabaseTransactions;

    public function test_updating_store_code_does_not_duplicate(): void
    {
        $store = SysStore::query()->create([
            'code' => 'loja-a',
            'code_order' => 'A',
            'host' => 'loja-a.localhost',
            'store_name' => 'Loja A',
            'layout' => '1column',
            'is_default' => true,
        ]);

        // Altera o code pelo mesmo store_id
        $updated = app(SysStoreService::class)->saveStore(array_merge(
            $store->toArray(),
            ['code' => 'loja-b', 'store_name' => 'Loja B']
        ));

        $this->assertSame($store->store_id, $updated->store_id);
        $this->assertSame('loja-b', $updated->code);
        $this->assertSame('Loja B', $updated->store_name);

        // Nenhuma loja duplicada
        $this->assertSame(1, SysStore::query()->whereIn('code', ['loja-a', 'loja-b'])->count());
    }

}
