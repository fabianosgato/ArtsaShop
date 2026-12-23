<?php

namespace Tests\Feature\Catalog;

use Idea\Framework\Repository\System\SysConfigRepository;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Services\Backend\ProductCrudService;
use Tests\TestCase;

class VolumeWeightConfigTest extends TestCase
{

    public function test_uses_cubed_weight_configuration(): void
    {
        // Fator configurado no admin
        DB::table('sys_config_data')->updateOrInsert(
            ['path' => 'catalog/general/cubed_weight'],
            ['label' => 'catalog/general/cubed_weight', 'value' => '1000']
        );

        // Limpa o cache das configurações
        SysConfigRepository::forgetCache();

        // (10 × 10 × 10) / 1000 = 1,0
        $this->assertSame(1.0, ProductCrudService::calculateVolumeWeight(10, 10, 10));
    }

}
