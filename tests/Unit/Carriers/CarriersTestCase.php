<?php

namespace Tests\Unit\Carriers;

use App\Models\SysCarrier;
use Modules\Carriers\Exceptions\ShippingUnavailableException;
use Modules\Carriers\Services\Methods\FixedShippingMethod;
use Modules\Carriers\Services\Methods\FreeShippingMethod;
use Modules\Carriers\Services\Methods\WeightShippingMethod;
use PHPUnit\Framework\TestCase;

abstract class CarriersTestCase extends TestCase
{

    /**
     * Cria uma transportadora em memória (sem banco)
     * @param array $attributes
     * @param int $carrierId
     * @return \App\Models\SysCarrier
     */
    protected function makeCarrier(array $attributes = [], int $carrierId = 1): SysCarrier
    {
        $carrier = new SysCarrier(array_merge([
            'carrier_name' => 'Transportadora Teste',
            'title' => 'Transportadora Teste',
            'method_code' => 'fixed',
            'status' => true,
            'charge_type' => 'order',
            'fixed_cost' => 0,
            'min_subtotal' => null,
            'error_message' => null,
            'multiplier' => 1,
            'pricing_type' => 'WEIGHT',
            'weight_cost_kg' => 0,
            'highest_cost_kg' => 0,
        ], $attributes));

        // carrier_id não é fillable
        $carrier->carrier_id = $carrierId;

        return $carrier;
    }

    /**
     * Estratégias registradas para os testes de manager
     * @return array
     */
    protected function methods(): array
    {
        return [
            new FixedShippingMethod(),
            new FreeShippingMethod(),
            new WeightShippingMethod(),
        ];
    }

    /**
     * Valida que a exceção foi lançada com a mensagem esperada
     * @param string $expectedMessage
     * @param callable $callback
     * @return void
     */
    protected function assertUnavailable(string $expectedMessage, callable $callback): void
    {
        try {
            $callback();
            $this->fail('ShippingUnavailableException não foi lançada.');
        } catch (ShippingUnavailableException $e) {
            $this->assertStringContainsString($expectedMessage, $e->getMessage());
        }
    }

}
