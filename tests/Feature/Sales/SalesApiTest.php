<?php

namespace Tests\Feature\Sales;

use App\Models\CustomerEntity;
use App\Models\SysStore;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Modules\Sales\Emails\SalesOrderTrackingMail;
use Tests\TestCase;

class SalesApiTest extends TestCase
{

    use DatabaseTransactions;

    private int $storeId;
    private int $statusId;
    private int $orderId;
    private string $incrementCode;
    private CustomerEntity $customer;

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

        $this->storeId = $store->store_id;

        $this->customer = CustomerEntity::query()->create([
            'customer_name' => 'Cliente API',
            'customer_email' => 'api-' . uniqid() . '@exemplo.com',
            'customer_passwd' => Hash::make('Senha@123'),
        ]);

        Schema::disableForeignKeyConstraints();

        try {
            // Status do pedido (ids diferentes para cada código)
            foreach (['processing', 'approved', 'transit', 'complete', 'refunded'] as $status) {
                if (!DB::table('sales_order_status')->where('status', $status)->exists()) {
                    DB::table('sales_order_status')->insert([
                        'status' => $status,
                        'label' => ucfirst($status),
                    ]);
                }
            }

            $this->statusId = (int) DB::table('sales_order_status')->where('status', 'processing')->value('status_id');

            $this->orderId = DB::table('sales_orders')->insertGetId([
                'store_id' => $this->storeId,
                'status_id' => $this->statusId,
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
                'canal' => 'web',
                'remote_ip' => '127.0.0.1',
            ]);

            $this->incrementCode = 'D-' . str_pad((string) $this->orderId, 11, '0', STR_PAD_LEFT);

            DB::table('sales_order_code')->insert([
                'order_id' => $this->orderId,
                'increment_code' => $this->incrementCode,
            ]);

            DB::table('sales_order_customer')->insert([
                'order_id' => $this->orderId,
                'customer_id' => $this->customer->customer_id,
            ]);
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        Sanctum::actingAs(User::factory()->make());
    }

    private function makeQuote(array $overrides = []): int
    {
        return DB::table('sales_order_quote')->insertGetId(array_merge([
            'session_id' => 'sessao-' . uniqid(),
            'customer_email' => 'quote@exemplo.com',
            'customer_name' => 'Cliente Quote',
            'total_qty' => 2,
            'is_active' => true,
            'payment_method' => 'pix',
            'shipping_cost' => 15,
            'subtotal' => 100,
            'discount_amount' => 5,
            'grand_total' => 110,
        ], $overrides));
    }

    public function test_details_returns_order(): void
    {
        $this->getJson('/api/v1/sales/order/details?orderId=' . $this->incrementCode)
            ->assertOk()
            ->assertJsonPath('request_info.success', true)
            ->assertJsonPath('data.orderId', $this->orderId)
            ->assertJsonPath('data.totals.grand_total', 125);
    }

    public function test_details_returns_404_when_order_is_missing(): void
    {
        $this->getJson('/api/v1/sales/order/details?orderId=NAO-EXISTE')
            ->assertNotFound()
            ->assertJsonPath('request_info.success', false);
    }

    public function test_details_validates_order_id(): void
    {
        $this->getJson('/api/v1/sales/order/details')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['orderId']);
    }

    public function test_update_tracking_does_not_overwrite_shipping_cost(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/sales/order/update', [
            'orderId' => $this->incrementCode,
            'tracking' => [
                'tracking_number' => 'BR123',
                'carrier_name' => 'Correios',
                'carrier_url' => 'https://correios.com.br',
                'statusOrder' => 17,
            ],
        ])->assertOk();

        // Frete e canal preservados
        $this->assertDatabaseHas('sales_orders', [
            'order_id' => $this->orderId,
            'base_shipping_amount' => 25,
            'canal' => 'web',
        ]);

        // Status atualizado para devolvido
        $this->assertSame(
            'refunded',
            DB::table('sales_orders')->where('order_id', $this->orderId)->value('status_code')
        );

        // Rastreio salvo
        $this->assertDatabaseHas('sales_orders_tracking', [
            'order_id' => $this->orderId,
            'tracking_code' => 'BR123',
            'carrier' => 'Correios',
        ]);
    }

    public function test_update_sends_tracking_mail_when_order_was_approved(): void
    {
        Mail::fake();

        DB::table('sales_orders')->where('order_id', $this->orderId)->update(['status_type' => 'approved']);

        $this->postJson('/api/v1/sales/order/update', [
            'orderId' => $this->incrementCode,
            'tracking' => [
                'tracking_number' => 'BR999',
                'carrier_name' => 'Correios',
                'statusOrder' => 20,
            ],
        ])->assertOk();

        Mail::assertSent(
            SalesOrderTrackingMail::class,
            fn(SalesOrderTrackingMail $mail) => $mail->hasTo($this->customer->customer_email)
        );
    }

    public function test_quote_index_returns_active_quotes(): void
    {
        $quoteId = $this->makeQuote();

        $this->getJson('/api/v1/sales/quote')
            ->assertOk()
            ->assertJsonPath('request_info.success', true)
            ->assertJsonFragment(['quoteId' => $quoteId]);
    }

    public function test_quote_update_updates_payment_method(): void
    {
        $quoteId = $this->makeQuote();

        $this->postJson('/api/v1/sales/quote/update', [
            'quote_id' => $quoteId,
            'payment_method' => 'credit_card',
        ])
            ->assertOk()
            ->assertJsonPath('data.paymentMethod', 'credit_card');

        $this->assertDatabaseHas('sales_order_quote', [
            'quote_id' => $quoteId,
            'payment_method' => 'credit_card',
        ]);
    }

    public function test_quote_update_validates_quote(): void
    {
        $this->postJson('/api/v1/sales/quote/update', [
            'quote_id' => 999999,
            'payment_method' => 'pix',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quote_id']);
    }

}
