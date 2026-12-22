<?php

namespace Tests\Feature\Sales;

use App\Models\CustomerEntity;
use App\Models\SysStore;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrderDetailsAccessTest extends TestCase
{

    use DatabaseTransactions;

    private CustomerEntity $customerA;
    private CustomerEntity $customerB;
    private int $storeId;
    private int $orderB;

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

        // Garante que o host do request de teste (localhost) resolva a loja
        $store->update(['host' => 'localhost']);

        $this->storeId = $store->store_id;

        $this->customerA = CustomerEntity::query()->create([
            'customer_name' => 'Cliente A',
            'customer_email' => 'cliente-a-' . uniqid() . '@exemplo.com',
            'customer_passwd' => Hash::make('Senha@123'),
        ]);

        $this->customerB = CustomerEntity::query()->create([
            'customer_name' => 'Cliente B',
            'customer_email' => 'cliente-b-' . uniqid() . '@exemplo.com',
            'customer_passwd' => Hash::make('Senha@123'),
        ]);

        // Pedido do cliente B
        Schema::disableForeignKeyConstraints();

        try {
            $statusId = DB::table('sales_order_status')->insertGetId([
                'status' => 'processing',
                'label' => 'Processando',
            ]);

            $this->orderB = DB::table('sales_orders')->insertGetId([
                'store_id' => $this->storeId,
                'status_id' => $statusId,
                'store_code' => 'D',
                'status_type' => 'processing',
                'status_label' => 'Processando',
                'status_code' => 'processing',
                'payment_method' => 'pix',
                'payment_description' => 'Pix',
                'base_discount_amount' => 0,
                'base_subtotal' => 10,
                'base_grand_total' => 10,
                'canal' => 'web',
                'remote_ip' => '127.0.0.1',
                'base_shipping_amount' => 0,
            ]);

            DB::table('sales_order_code')->insert([
                'order_id' => $this->orderB,
                'increment_code' => 'D-' . str_pad((string) $this->orderB, 11, '0', STR_PAD_LEFT),
            ]);

            DB::table('sales_order_customer')->insert([
                'order_id' => $this->orderB,
                'customer_id' => $this->customerB->customer_id,
            ]);
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $this->actingAs($this->customerA, 'customer')
            ->get(route('sales.order.index', ['id' => $this->orderB]))
            ->assertNotFound();
    }

    public function test_customer_can_view_own_order(): void
    {
        $this->actingAs($this->customerB, 'customer')
            ->get(route('sales.order.index', ['id' => $this->orderB]))
            ->assertOk();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('sales.order.index', ['id' => $this->orderB]))
            ->assertRedirect(route('account.login'));
    }

}
