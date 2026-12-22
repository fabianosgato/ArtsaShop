<?php

namespace Tests\Feature\Sales;

use App\Models\SalesOrder;
use App\Models\SalesOrderPayment;
use App\Models\SysStore;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Modules\Payments\Contracts\PaymentMethodInterface;
use Modules\Payments\Facade\PaymentFacade;
use Modules\Sales\Services\Concerns\ValidatePayments;
use Tests\TestCase;

class ValidatePaymentsTest extends TestCase
{

    use DatabaseTransactions;

    private SalesOrder $order;
    private SalesOrderPayment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $store = SysStore::query()->firstOrCreate(
            ['code' => 'default'],
            [
                'code_order' => 'D',
                'host' => 'localhost',
                'store_name' => 'Loja Teste',
                'layout' => '1column',
                'is_default' => true,
            ]
        );

        Schema::disableForeignKeyConstraints();

        try {
            foreach (['processing', 'approved', 'pending_payment', 'canceled'] as $status) {
                if (!DB::table('sales_order_status')->where('status', $status)->exists()) {
                    DB::table('sales_order_status')->insert([
                        'status' => $status,
                        'label' => ucfirst($status),
                    ]);
                }
            }

            $statusId = (int) DB::table('sales_order_status')->where('status', 'processing')->value('status_id');

            $orderId = DB::table('sales_orders')->insertGetId([
                'store_id' => $store->store_id,
                'status_id' => $statusId,
                'store_code' => 'D',
                'status_type' => 'processing',
                'status_label' => 'Processando',
                'status_code' => 'processing',
                'payment_method' => 'pix',
                'payment_description' => 'Pix',
                'base_discount_amount' => 0,
                'base_subtotal' => 100,
                'base_grand_total' => 125,
                'base_shipping_amount' => 25,
                'canal' => 'api',
                'remote_ip' => '127.0.0.1',
            ]);

            DB::table('sales_order_code')->insert([
                'order_id' => $orderId,
                'increment_code' => 'D-' . str_pad((string) $orderId, 11, '0', STR_PAD_LEFT),
            ]);

            $paymentId = DB::table('sales_order_payments')->insertGetId([
                'order_id' => $orderId,
                'method' => 'pix',
                'description' => 'Pix',
                'value' => 125,
            ]);

        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->order = SalesOrder::query()->find($orderId);
        $this->payment = SalesOrderPayment::query()->find($paymentId);
    }

    /**
     * Executa a validação com o método usando a trait
     */
    private function validate(): ?SalesOrder
    {
        $service = new class {
            use ValidatePayments;
        };

        return $service->validatePayment($this->order, $this->payment);
    }

    /**
     * Mocka o PaymentManager retornando um método de pagamento
     */
    private function mockPaymentMethod(array $result): void
    {
        $method = Mockery::mock(PaymentMethodInterface::class);
        $method->shouldReceive('authorize')->once()->andReturn($result);

        $manager = Mockery::mock(PaymentFacade::class);
        $manager->shouldReceive('method')->once()->with('pix')->andReturn($method);

        $this->app->instance(PaymentFacade::class, $manager);
    }

    public function test_authorized_payment_sets_pending_and_saves_information(): void
    {
        $this->mockPaymentMethod([
            'status' => 'authorized',
            'qr_code' => 'PIX-123',
        ]);

        $this->validate();

        $order = $this->order->fresh();
        $this->assertSame('pending_payment', $order->status_code);

        // Frete e canal preservados
        $this->assertEquals(25, $order->base_shipping_amount);
        $this->assertSame('api', $order->canal);

        $payment = $this->payment->fresh();
        $this->assertSame('PIX-123', json_decode($payment->additional_information, true)['qr_code']);
    }

    public function test_paid_payment_sets_approved(): void
    {
        $this->mockPaymentMethod(['status' => 'paid']);

        $this->validate();

        $this->assertSame('approved', $this->order->fresh()->status_code);
    }

    public function test_failed_payment_sets_canceled(): void
    {
        $this->mockPaymentMethod(['status' => 'failed']);

        $this->validate();

        $this->assertSame('canceled', $this->order->fresh()->status_code);
    }

    public function test_gateway_exception_is_logged_and_sets_canceled(): void
    {
        $manager = Mockery::mock(PaymentFacade::class);
        $manager->shouldReceive('method')->once()->andThrow(new \InvalidArgumentException('Método inválido'));

        $this->app->instance(PaymentFacade::class, $manager);

        $result = $this->validate();

        $this->assertNotNull($result);
        $this->assertSame('canceled', $this->order->fresh()->status_code);
    }

    public function test_payment_description(): void
    {
        $service = new class {
            use ValidatePayments;
        };

        $this->assertSame('Pix', $service->paymentDescription('pix'));
        $this->assertSame('Cartão de Crédito', $service->paymentDescription('credit_card'));
        $this->assertSame('Pagamento', $service->paymentDescription('desconhecido'));
        $this->assertSame('Pagamento', $service->paymentDescription(null));
    }

}
