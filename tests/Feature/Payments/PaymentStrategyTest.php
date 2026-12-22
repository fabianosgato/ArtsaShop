<?php

namespace Tests\Feature\Payments;

use Mockery;
use Modules\Checkout\View\Components\OnepagePaymentsComponent;
use Modules\Payments\Contracts\GatewayInterface;
use Modules\Payments\Contracts\PaymentMethodInterface;
use Modules\Payments\Exceptions\GatewayException;
use Modules\Payments\Facade\PaymentFacade;
use Modules\Payments\Manager\GatewayManager;
use Tests\TestCase;

class PaymentStrategyTest extends TestCase
{

    public function test_gateway_throws_when_no_active_gateway(): void
    {
        $manager = Mockery::mock(GatewayManager::class);
        $manager->shouldReceive('getActive')->once()->andReturnNull();

        $facade = new PaymentFacade($manager);

        $this->expectException(GatewayException::class);

        $facade->gateway();
    }

    public function test_method_resolves_from_active_gateway(): void
    {
        $method = Mockery::mock(PaymentMethodInterface::class);

        $gateway = Mockery::mock(GatewayInterface::class);
        $gateway->shouldReceive('getMethod')->once()->with('pix')->andReturn($method);

        $manager = Mockery::mock(GatewayManager::class);
        $manager->shouldReceive('getActive')->once()->andReturn($gateway);

        $facade = new PaymentFacade($manager);

        $this->assertSame($method, $facade->method('pix'));
    }

    public function test_checkout_component_lists_gateway_methods(): void
    {
        $available = Mockery::mock(PaymentMethodInterface::class);
        $available->shouldReceive('isAvailable')->once()->andReturn(true);

        $unavailable = Mockery::mock(PaymentMethodInterface::class);
        $unavailable->shouldReceive('isAvailable')->once()->andReturn(false);

        $gateway = Mockery::mock(GatewayInterface::class);
        $gateway->shouldReceive('getAvailableMethods')->once()->andReturn([$available, $unavailable]);

        $facade = Mockery::mock(PaymentFacade::class);
        $facade->shouldReceive('gateway')->once()->andReturn($gateway);

        $component = new OnepagePaymentsComponent($facade, []);

        $this->assertCount(1, $component->methods);
        $this->assertSame($available, $component->methods[0]);
    }

}
