<?php

namespace Tests\Feature\Reports;

use App\Models\CustomerEntity;
use App\Models\SysStore;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Modules\Reports\Livewire\ReportPage;
use Modules\Reports\Reports\SalesByPeriodReport;
use Modules\Reports\Services\ReportRegistry;
use Tests\TestCase;

class ReportFoundationTest extends TestCase
{

    use DatabaseTransactions;

    private int $storeId;
    private int $statusId;
    private CustomerEntity $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storeId = SysStore::query()->firstOrCreate(
            ['code' => 'default'],
            [
                'code_order' => 'D',
                'host' => 'localhost',
                'store_name' => 'Loja Teste',
                'layout' => '1column',
                'is_default' => true,
            ]
        )->store_id;

        $this->statusId = (int) (DB::table('sales_order_status')->where('status', 'complete')->value('status_id')
            ?? DB::table('sales_order_status')->insertGetId(['status' => 'complete', 'label' => 'Entregue']));

        $this->customer = CustomerEntity::query()->create([
            'customer_name' => 'Cliente Relatórios',
            'customer_email' => 'relatorios-' . uniqid() . '@exemplo.com',
            'customer_passwd' => Hash::make('Senha@123'),
        ]);
    }

    private function makeOrder(string $createdAt, float $total = 100): int
    {
        Schema::disableForeignKeyConstraints();

        try {
            $id = DB::table('sales_orders')->insertGetId([
                'store_id' => $this->storeId,
                'status_id' => $this->statusId,
                'store_code' => 'D',
                'status_type' => 'complete',
                'status_label' => 'Entregue',
                'status_code' => 'complete',
                'payment_method' => 'pix',
                'payment_description' => 'Pix',
                'base_discount_amount' => 0,
                'base_subtotal' => $total,
                'base_grand_total' => $total,
                'base_shipping_amount' => 0,
                'canal' => 'web',
                'remote_ip' => '127.0.0.1',
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            DB::table('sales_order_code')->insert([
                'order_id' => $id,
                'increment_code' => 'D-' . str_pad((string) $id, 11, '0', STR_PAD_LEFT),
            ]);

            DB::table('sales_order_customer')->insert([
                'order_id' => $id,
                'customer_id' => $this->customer->customer_id,
            ]);

            DB::table('sales_order_address')->insert([
                'order_id' => $id,
                'customer_id' => $this->customer->customer_id,
                'address_type' => 'billing',
                'customer_name' => $this->customer->customer_name,
                'customer_phone' => '11999999999',
                'customer_cellphone' => '11999999999',
                'postcode' => '01001000',
                'street' => 'Rua A',
                'number' => '10',
                'neighborhood' => 'Centro',
                'region' => 'SP',
                'city' => 'São Paulo',
            ]);

            DB::table('sales_order_item')->insert([
                'order_id' => $id,
                'product_id' => 1,
                'product_sku' => 'SKU-1',
                'product_name' => 'Produto Teste',
                'qty_ordered' => 2,
                'row_total' => $total,
                'price' => $total / 2,
                'base_price' => $total / 2,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            return $id;
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    public function test_all_registered_reports_return_data(): void
    {
        $this->makeOrder(now()->toDateTimeString(), 150);

        $filters = [
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
        ];

        foreach (app(ReportRegistry::class)->all() as $code => $report) {
            $this->assertNotEmpty($report->data($filters), "Relatório {$code} sem dados");
        }
    }

    public function test_registry_lists_registered_reports(): void
    {
        $registry = app(ReportRegistry::class);

        $this->assertArrayHasKey('sales_by_period', $registry->options());
        $this->assertArrayHasKey('top_products', $registry->options());
        $this->assertSame('Pedidos por Período', $registry->get('sales_by_period')->title());
        $this->assertNull($registry->get('nao-existe'));
    }

    public function test_sales_by_period_respects_date_filter(): void
    {
        $this->makeOrder(now()->subDays(2)->toDateTimeString());
        $this->makeOrder(now()->subDays(60)->toDateTimeString());

        $rows = (new SalesByPeriodReport())->data([
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->toDateString(),
        ]);

        $this->assertCount(1, $rows);
    }

    public function test_top_products_report_returns_rows(): void
    {
        $this->makeOrder(now()->toDateTimeString(), 150);

        $report = app(ReportRegistry::class)->get('top_products');

        $rows = $report->data([
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
        ]);

        $this->assertCount(1, $rows);
        $this->assertSame('SKU-1', $rows[0]['product_sku']);
        $this->assertSame(2, $rows[0]['total_qty']);
    }

    public function test_export_returns_csv(): void
    {
        $this->makeOrder(now()->toDateTimeString());

        $response = $this->actingAs(User::factory()->make())
            ->get(route('reports.export', ['code' => 'sales_by_period']));

        $response->assertOk();

        $content = $response->streamedContent();

        // Cabeçalho + 1 linha
        $this->assertStringContainsString('ID;Pedido;Data;Status;Cliente;Pagamento;Total', $content);
        $this->assertSame(2, substr_count(trim($content), "\n") + 1);
    }

    public function test_export_returns_404_for_unknown_report(): void
    {
        $this->actingAs(User::factory()->make())
            ->get(route('reports.export', ['code' => 'nao-existe']))
            ->assertNotFound();
    }

    public function test_report_page_renders(): void
    {
        Livewire::test(ReportPage::class)
            ->assertOk()
            ->assertSee('Pedidos por Período')
            ->assertSet('reportCode', 'sales_by_period');
    }

}
