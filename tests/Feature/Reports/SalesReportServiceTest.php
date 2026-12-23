<?php

namespace Tests\Feature\Reports;

use App\Models\SysStore;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Reports\Services\SalesReportService;
use Tests\TestCase;

class SalesReportServiceTest extends TestCase
{

    use DatabaseTransactions;

    private int $storeId;
    private array $statusIds = [];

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

        foreach (['pending', 'approved', 'complete', 'canceled'] as $status) {
            $this->statusIds[$status] = (int) (DB::table('sales_order_status')->where('status', $status)->value('status_id')
                ?? DB::table('sales_order_status')->insertGetId([
                    'status' => $status,
                    'label' => ucfirst($status),
                ]));
        }
    }

    private function makeOrder(string $status, float $total, ?Carbon $createdAt = null): int
    {
        $createdAt ??= now();

        Schema::disableForeignKeyConstraints();

        try {
            $id = DB::table('sales_orders')->insertGetId([
                'store_id' => $this->storeId,
                'status_id' => $this->statusIds[$status],
                'store_code' => 'D',
                'status_type' => $status,
                'status_label' => ucfirst($status),
                'status_code' => $status,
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

            return $id;
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    public function test_revenue_counts_only_complete_orders(): void
    {
        $this->makeOrder('pending', 50);
        $this->makeOrder('approved', 100);
        $this->makeOrder('complete', 200);
        $this->makeOrder('canceled', 300);

        $service = app(SalesReportService::class);

        $start = now()->copy()->subDay()->startOfDay();
        $end = now()->copy()->addDay()->endOfDay();

        // Faturamento = somente pedidos complete
        $this->assertSame(200.0, $service->getRevenue($start, $end));

        // Contagem = approved + complete (status de venda)
        $this->assertSame(2, $service->getOrdersCount($start, $end));

        // Distribuição inclui todos os status
        $this->assertCount(4, $service->getStatusDistribution($start, $end));
    }

    public function test_dashboard_returns_expected_keys(): void
    {
        $this->makeOrder('complete', 100);

        $data = app(SalesReportService::class)->dashboard();

        foreach (['kpis', 'status_distribution', 'recent_orders', 'top_products', 'low_stock_products', 'out_of_stock_count', 'customers', 'payment_methods', 'sales_by_day', 'period'] as $key) {
            $this->assertArrayHasKey($key, $data);
        }

        $this->assertSame(100.0, (float) $data['kpis']['revenue_today']);
    }

    public function test_sales_by_day_fills_empty_days(): void
    {
        $this->makeOrder('complete', 10, now()->startOfDay());

        $data = app(SalesReportService::class)->getSalesByDay(
            now()->copy()->subDays(2)->startOfDay(),
            now()->copy()->endOfDay()
        );

        $this->assertCount(3, $data);
        $this->assertSame(10.0, (float) collect($data)->sum('revenue'));
    }

}
