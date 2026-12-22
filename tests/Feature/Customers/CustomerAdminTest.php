<?php

namespace Tests\Feature\Customers;

use App\Models\CustomerAddressEntity;
use App\Models\CustomerEntity;
use App\Models\SysStore;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Modules\Customers\Livewire\Grids\CustomerGrid;
use Modules\Customers\Livewire\View\CustomerView;
use Modules\Customers\Support\Mask;
use Tests\TestCase;

class CustomerAdminTest extends TestCase
{

    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Loja necessária para o middleware IdentifyStoreByHost
        SysStore::query()->create([
            'code' => 'default',
            'code_order' => 'D',
            'host' => 'localhost',
            'store_name' => 'Loja Teste',
            'layout' => '1column',
            'is_default' => true,
        ]);

        $this->actingAs(User::factory()->make());
    }

    private function makeCustomer(): CustomerEntity
    {
        return CustomerEntity::query()->create([
            'customer_name' => 'Maria da Silva',
            'customer_email' => 'maria.silva@exemplo.com',
            'vat_number' => '11144477735',
            'customer_passwd' => Hash::make('Senha@123'),
        ]);
    }

    private function makeAddress(int $customerId): CustomerAddressEntity
    {
        return CustomerAddressEntity::query()->create([
            'customer_id' => $customerId,
            'address_type' => 'billing',
            'recipient_name' => 'Maria da Silva',
            'postcode' => '01001000',
            'street' => 'Rua A',
            'number' => '10',
            'complement' => '',
            'neighborhood' => 'Centro',
            'city' => 'São Paulo',
            'region' => 'SP',
            'country' => 'BR',
            'phone' => '111111111',
            'cellphone' => '999999999',
            'is_default_billing' => 1,
            'is_default_shipping' => 0,
        ]);
    }

    public function test_mask_hides_personal_data(): void
    {
        $this->assertStringContainsString('@exemplo.com', Mask::email('maria.silva@exemplo.com'));
        $this->assertStringNotContainsString('maria.silva', Mask::email('maria.silva@exemplo.com'));

        $this->assertSame('***.***.***-35', Mask::document('11144477735'));
        $this->assertSame('-', Mask::document(null));
    }

    public function test_grid_renders_and_masks_customer_data(): void
    {
        $customer = $this->makeCustomer();

        Livewire::test(CustomerGrid::class)
            ->assertOk()
            ->assertTableColumnFormattedStateSet('customer_email', Mask::email($customer->customer_email), $customer)
            ->assertTableColumnFormattedStateSet('vat_number', Mask::document($customer->vat_number), $customer);
    }

    public function test_customer_view_renders_personal_data_and_addresses(): void
    {
        $customer = $this->makeCustomer();
        $this->makeAddress($customer->customer_id);

        Livewire::test(CustomerView::class, ['data' => $customer->toArray(), 'params' => []])
            ->assertOk()
            ->assertSee($customer->customer_name)
            ->assertSee($customer->customer_email)
            ->assertSee('Rua A')
            ->assertSee('Nenhum pedido realizado');
    }

    public function test_admin_can_export_customer_data(): void
    {
        $customer = $this->makeCustomer();

        $this->get(route('wsdadm.customers.export', ['id' => $customer->customer_id]))
            ->assertOk()
            ->assertJsonPath('titular.email', $customer->customer_email);
    }

    public function test_admin_can_anonymize_customer(): void
    {
        $customer = $this->makeCustomer();

        $this->post(route('wsdadm.customers.anonymize', ['id' => $customer->customer_id]))
            ->assertRedirect(route('wsdadm.customers'));

        $fresh = $customer->fresh();

        $this->assertSame('Cliente removido', $fresh->customer_name);
        $this->assertNull($fresh->vat_number);
    }

    public function test_actions_redirect_when_customer_is_missing(): void
    {
        $this->get(route('wsdadm.customers.export', ['id' => 999999]))
            ->assertRedirect(route('wsdadm.customers'));

        $this->post(route('wsdadm.customers.anonymize', ['id' => 999999]))
            ->assertRedirect(route('wsdadm.customers'));

        $this->get(route('wsdadm.customers.view', ['id' => 999999]))
            ->assertRedirect(route('wsdadm.customers'));
    }

}
