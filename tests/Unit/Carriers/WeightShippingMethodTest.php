<?php

namespace Tests\Unit\Carriers;

use Modules\Carriers\DTO\ShippingContextDTO;
use Modules\Carriers\Services\Methods\WeightShippingMethod;

class WeightShippingMethodTest extends CarriersTestCase
{

    public function test_supports_only_weight_method(): void
    {
        $method = new WeightShippingMethod();

        $this->assertTrue($method->supports($this->makeCarrier(['method_code' => 'weight'])));
        $this->assertFalse($method->supports($this->makeCarrier(['method_code' => 'fixed'])));
        $this->assertFalse($method->supports($this->makeCarrier(['method_code' => 'free'])));
    }

    public function test_quotes_real_weight(): void
    {
        $method = new WeightShippingMethod();

        $option = $method->quote(
            $this->makeCarrier([
                'method_code' => 'weight',
                'pricing_type' => 'WEIGHT',
                'weight_cost_kg' => 10,
                'multiplier' => 2,
            ]),
            new ShippingContextDTO(weight: 2.5, volumeWeight: 9)
        );

        $this->assertSame(50.0, $option->price);
    }

    public function test_quotes_greater_weight_using_volume_weight(): void
    {
        $method = new WeightShippingMethod();

        $option = $method->quote(
            $this->makeCarrier([
                'method_code' => 'weight',
                'pricing_type' => 'GREATER_WEIGHT',
                'weight_cost_kg' => 10,
                'multiplier' => 2,
            ]),
            new ShippingContextDTO(weight: 2.5, volumeWeight: 9)
        );

        $this->assertSame(180.0, $option->price);
    }

    public function test_greater_weight_keeps_real_weight_when_higher(): void
    {
        $method = new WeightShippingMethod();

        $option = $method->quote(
            $this->makeCarrier([
                'method_code' => 'weight',
                'pricing_type' => 'GREATER_WEIGHT',
                'weight_cost_kg' => 10,
                'multiplier' => 1,
            ]),
            new ShippingContextDTO(weight: 7, volumeWeight: 3)
        );

        $this->assertSame(70.0, $option->price);
    }

    public function test_limits_to_highest_cost(): void
    {
        $method = new WeightShippingMethod();

        $option = $method->quote(
            $this->makeCarrier([
                'method_code' => 'weight',
                'pricing_type' => 'WEIGHT',
                'weight_cost_kg' => 10,
                'multiplier' => 1,
                'highest_cost_kg' => 50,
            ]),
            new ShippingContextDTO(weight: 9)
        );

        $this->assertSame(50.0, $option->price);
    }

    public function test_unavailable_without_weight(): void
    {
        $method = new WeightShippingMethod();

        $this->assertUnavailable(
            expectedMessage: 'Peso do pedido não informado',
            callback: fn() => $method->quote(
                $this->makeCarrier(['method_code' => 'weight']),
                new ShippingContextDTO(weight: 0, volumeWeight: 0)
            )
        );
    }

}
