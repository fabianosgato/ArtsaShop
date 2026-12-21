<?php

namespace Tests\Unit\Carriers;

use Modules\Carriers\DTO\ShippingContextDTO;
use Modules\Carriers\Services\Methods\FreeShippingMethod;

class FreeShippingMethodTest extends CarriersTestCase
{

    public function test_supports_only_free_method(): void
    {
        $method = new FreeShippingMethod();

        $this->assertTrue($method->supports($this->makeCarrier(['method_code' => 'free'])));
        $this->assertFalse($method->supports($this->makeCarrier(['method_code' => 'fixed'])));
        $this->assertFalse($method->supports($this->makeCarrier(['method_code' => 'weight'])));
    }

    public function test_quotes_zero_without_minimum(): void
    {
        $method = new FreeShippingMethod();

        $option = $method->quote(
            $this->makeCarrier(['method_code' => 'free', 'title' => 'Entrega Grátis']),
            new ShippingContextDTO(subtotal: 0)
        );

        $this->assertSame(0.0, $option->price);
        $this->assertSame('Entrega Grátis (Grátis)', $option->label);
    }

    public function test_quotes_when_subtotal_reaches_minimum(): void
    {
        $method = new FreeShippingMethod();

        $option = $method->quote(
            $this->makeCarrier(['method_code' => 'free', 'min_subtotal' => 200]),
            new ShippingContextDTO(subtotal: 200)
        );

        $this->assertSame(0.0, $option->price);
    }

    public function test_unavailable_below_minimum(): void
    {
        $method = new FreeShippingMethod();

        $this->assertUnavailable(
            expectedMessage: 'A entrega grátis está disponível a partir de',
            callback: fn() => $method->quote(
                $this->makeCarrier(['method_code' => 'free', 'min_subtotal' => 200]),
                new ShippingContextDTO(subtotal: 199.99)
            )
        );
    }

    public function test_uses_custom_error_message(): void
    {
        $method = new FreeShippingMethod();

        $this->assertUnavailable(
            expectedMessage: 'Entrega grátis indisponível para este pedido',
            callback: fn() => $method->quote(
                $this->makeCarrier([
                    'method_code' => 'free',
                    'min_subtotal' => 200,
                    'error_message' => 'Entrega grátis indisponível para este pedido',
                ]),
                new ShippingContextDTO(subtotal: 10)
            )
        );
    }

}
