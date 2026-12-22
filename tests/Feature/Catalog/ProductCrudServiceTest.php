<?php

namespace Tests\Feature\Catalog;

use App\Models\EavAttributesSet;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Services\Backend\ProductCrudService;
use Tests\TestCase;

class ProductCrudServiceTest extends TestCase
{

    use DatabaseTransactions;

    public function test_rolls_back_and_keeps_transaction_balanced_on_early_return(): void
    {
        $levelBefore = DB::transactionLevel();
        $setsBefore = EavAttributesSet::query()->count();

        // Payload que cria o attribute set, mas retorna antes por não ter brandName
        $result = app(ProductCrudService::class)->saveOrUpdate('SKU-TESTE-ROLLBACK', [
            'attributeSet' => [
                'attributeSetKey' => 'TESTE-ROLLBACK',
                'attributeSetName' => 'Teste Rollback',
            ],
            'brand' => [],
            'name' => 'Produto Teste',
            'skus' => [],
        ]);

        $this->assertNull($result);

        // Transação interna revertida e fechada (nível volta ao da transação do teste)
        $this->assertSame($levelBefore, DB::transactionLevel());

        // Nada do attribute set criado antes do retorno permaneceu
        $this->assertDatabaseMissing('eav_attributes_set', [
            'attribute_set_key' => 'TESTE-ROLLBACK',
        ]);
        $this->assertSame($setsBefore, EavAttributesSet::query()->count());
    }

}
