<?php

namespace Tests\Feature\Sales;

use App\Models\CustomerEntity;
use App\Models\SalesOrder;
use App\Models\SysStore;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Modules\Sales\Emails\SalesOrderCreatedMail;
use Modules\Sales\Events\OrderCreated;
use Tests\TestCase;

class OrderCreatedEmailTest extends TestCase
{

    use DatabaseTransactions;

    private int $storeId;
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
            'customer_name' => 'Cliente E-mail',
            'customer_email' => 'email-' . uniqid() . '@exemplo.com',
            'customer_passwd' => Hash::make('Senha@123'),
        ]);
    }

    private function makeOrder(bool $withCustomer = true): SalesOrder
    {
        Schema::disableForeignKeyConstraints();

        try {
            $statusId = DB::table('sales_order_status')->insertGetId([
                'status' => 'processing',
                'label' => 'Processando',
            ]);

            $orderId = DB::table('sales_orders')->insertGetId([
                'store_id' => $this->storeId,
                'status_id' => $statusId,
                'store_code' => 'D',
                'status_type' => 'processing',
                'status_label' => 'Processando',
                'status_code' => 'processing',
                'payment_method' => 'pix',
                'payment_description' => 'Pix',
                'base_discount_amount' => 0,
                'base_subtotal' => 100,
                'base_grand_total' => 100,
                'canal' => 'web',
                'remote_ip' => '127.0.0.1',
                'base_shipping_amount' => 0,
            ]);

            DB::table('sales_order_code')->insert([
                'order_id' => $orderId,
                'increment_code' => 'D-' . str_pad((string) $orderId, 11, '0', STR_PAD_LEFT),
            ]);

            if ($withCustomer) {
                DB::table('sales_order_customer')->insert([
                    'order_id' => $orderId,
                    'customer_id' => $this->customer->customer_id,
                ]);
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        return SalesOrder::query()->find($orderId);
    }

    public function test_order_created_event_sends_email_once_to_customer(): void
    {
        Mail::fake();

        $order = $this->makeOrder();

        event(new OrderCreated($order));

        // Exatamente 1 envio (listener não pode estar registrado em duplicidade)
        Mail::assertSent(SalesOrderCreatedMail::class, 1);
        Mail::assertSent(
            SalesOrderCreatedMail::class,
            fn(SalesOrderCreatedMail $mail) => $mail->hasTo($this->customer->customer_email)
        );
    }

    public function test_order_without_customer_does_not_break(): void
    {
        Mail::fake();

        $order = $this->makeOrder(withCustomer: false);

        event(new OrderCreated($order));

        Mail::assertNothingSent();
    }

}
