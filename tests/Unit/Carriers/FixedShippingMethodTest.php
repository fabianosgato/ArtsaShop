<?php

namespace Tests\Unit\Carriers;

use Modules\Carriers\DTO\ShippingContextDTO;
use Modules\Carriers\Services\Methods\FixedShippingMethod;

class FixedShippingMethodTest extends CarriersTestCase
{

    public function test_supports_only_fixed_method(): void
    {
        $method = new FixedShippingMethod();

        $this->assertTrue($method->supports($this->makeCarrier(['method_code' => 'fixed'])));
        $this->assertFalse($method->supports($this->makeCarrier(['method_code' => 'free'])));
        $this->assertFalse($method->supports($this->makeCarrier(['method_code' => 'weight'])));
    }

    public function test_quotes_fixed_value_per_order(): void
    {
        $method = new FixedShippingMethod();

        $option = $method->quote(
            $this->makeCarrier(['fixed_cost' => 15.90, 'charge_type' => 'order']),
            new ShippingContextDTO(subtotal: 100, totalQty: 3)
        );

        $this->assertSame(15.90, $option->price);
    }

    public function test_quotes_fixed_value_per_item(): void
    {
        $method = new FixedShippingMethod();

        $option = $method->quote(
            $this->makeCarrier(['fixed_cost' => 15.90, 'charge_type' => 'item']),
            new ShippingContextDTO(subtotal: 100, totalQty: 3)
        );

        $this->assertSame(47.70, $option->price);
    }

    public function test_quotes_at_least_one_item_when_per_item(): void
    {
        $method = new FixedShippingMethod();

        $option = $method->quote(
            $this->makeCarrier(['fixed_cost' => 10, 'charge_type' => 'item']),
            new ShippingContextDTO(totalQty: 0)
        );

        $this->assertSame(10.0, $option->price);
    }

    public function test_uses_fallback_name_when_title_is_empty(): void
    {
        $method = new FixedShippingMethod();

        $option = $method->quote(
            $this->makeCarrier(['title' => null, 'carrier_name' => 'Valor Fixo']),
            new ShippingContextDTO()
        );

        $this->assertSame('Valor Fixo', $option->carrierName);
        $this->assertSame('fixed', $option->methodCode);
    }

}
