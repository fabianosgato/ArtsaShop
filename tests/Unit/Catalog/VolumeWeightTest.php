<?php

namespace Tests\Unit\Catalog;

use Modules\Catalog\Services\Backend\ProductCrudService;
use PHPUnit\Framework\TestCase;

class VolumeWeightTest extends TestCase
{

    public function test_calculates_volume_weight_with_factor_5000(): void
    {
        // (10 × 20 × 30) / 5000 = 1,2 kg
        $this->assertSame(1.2, ProductCrudService::calculateVolumeWeight(10, 20, 30, 5000));
    }

    public function test_rounds_to_four_decimals(): void
    {
        // (10 × 10 × 13,3333) / 5000 = 0,266666 -> 0,2667
        $this->assertSame(0.2667, ProductCrudService::calculateVolumeWeight(10, 10, 13.3333, 5000));
    }

    public function test_returns_zero_for_zero_dimensions(): void
    {
        $this->assertSame(0.0, ProductCrudService::calculateVolumeWeight(0, 0, 0, 5000));
    }

    public function test_uses_default_factor_when_factor_is_invalid(): void
    {
        // Fator 0 (ou negativo) usa o fallback de 5000
        $this->assertSame(1.2, ProductCrudService::calculateVolumeWeight(10, 20, 30, 0));
        $this->assertSame(1.2, ProductCrudService::calculateVolumeWeight(10, 20, 30, -10));
    }

}
