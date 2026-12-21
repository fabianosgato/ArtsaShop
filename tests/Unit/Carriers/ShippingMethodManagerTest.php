<?php

namespace Tests\Unit\Carriers;

use Illuminate\Database\Eloquent\Collection;
use Modules\Carriers\DTO\ShippingContextDTO;
use Modules\Carriers\Services\ShippingMethodManager;

class ShippingMethodManagerTest extends CarriersTestCase
{

    protected function manager(): ShippingMethodManager
    {
        return new ShippingMethodManager($this->methods());
    }

    public function test_resolves_strategy_by_method_code(): void
    {
        $manager = $this->manager();

        $this->assertInstanceOf(
            \Modules\Carriers\Services\Methods\FixedShippingMethod::class,
            $manager->resolve($this->makeCarrier(['method_code' => 'fixed']))
        );

        $this->assertInstanceOf(
            \Modules\Carriers\Services\Methods\FreeShippingMethod::class,
            $manager->resolve($this->makeCarrier(['method_code' => 'free']))
        );

        $this->assertInstanceOf(
            \Modules\Carriers\Services\Methods\WeightShippingMethod::class,
            $manager->resolve($this->makeCarrier(['method_code' => 'weight']))
        );
    }

    public function test_returns_null_for_unknown_method(): void
    {
        $this->assertNull(
            $this->manager()->resolve($this->makeCarrier(['method_code' => 'unknown']))
        );
    }

    public function test_quotes_all_carriers_and_collects_errors(): void
    {
        $carriers = new Collection([
            $this->makeCarrier([
                'method_code' => 'fixed',
                'title' => 'Valor Fixo',
                'fixed_cost' => 10,
            ], carrierId: 1),
            $this->makeCarrier([
                'method_code' => 'free',
                'title' => 'Entrega Grátis',
                'min_subtotal' => 200,
            ], carrierId: 2),
            $this->makeCarrier([
                'method_code' => 'weight',
                'title' => 'Correios',
                'weight_cost_kg' => 10,
            ], carrierId: 3),
        ]);

        $result = $this->manager()->quote(
            new ShippingContextDTO(subtotal: 100, totalQty: 1, weight: 2),
            $carriers
        );

        $this->assertCount(2, $result->options);
        $this->assertSame(10.0, $result->options[0]->price);
        $this->assertSame(20.0, $result->options[1]->price);

        $this->assertCount(1, $result->errors);
        $this->assertSame(2, $result->errors[0]['carrier_id']);
        $this->assertStringContainsString('A entrega grátis está disponível a partir de', $result->errors[0]['message']);
    }

    public function test_skips_carriers_without_strategy(): void
    {
        $carriers = new Collection([
            $this->makeCarrier(['method_code' => 'unknown'], carrierId: 1),
        ]);

        $result = $this->manager()->quote(new ShippingContextDTO(), $carriers);

        $this->assertCount(0, $result->options);
        $this->assertCount(0, $result->errors);
    }

}
