<?php

namespace Tests\Feature\Customers;

use App\Models\CustomerEntity;
use App\Models\SysGroup;
use App\Models\SysStore;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerFixesTest extends TestCase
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
    }

    private function makeCustomer(array $attributes = []): CustomerEntity
    {
        return CustomerEntity::query()->create(array_merge([
            'customer_name' => 'Cliente Teste',
            'customer_email' => 'cliente-' . uniqid() . '@exemplo.com',
            'customer_passwd' => Hash::make('Senha@123'),
        ], $attributes));
    }

    private function makeProduct(): int
    {
        Schema::disableForeignKeyConstraints();

        try {
            return DB::table('catalog_product')->insertGetId([
                'sku' => 'SKU-WISH-' . uniqid(),
                'name' => 'Produto Wishlist',
                'description' => '',
                'short_description' => '',
                'slug_key' => 'produto-wishlist',
                'qty' => 1,
                'weight' => 0,
                'volume_weight' => 0,
                'height' => 0,
                'width' => 0,
                'length' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    private function makeAdmin(): User
    {
        $group = SysGroup::query()->create(['group_name' => 'Admin Teste', 'status' => 1]);

        return User::query()->create([
            'name' => 'Admin',
            'email' => 'admin-' . uniqid() . '@exemplo.com',
            'password' => Hash::make('senha'),
            'group_id' => $group->group_id,
            'status' => true,
        ]);
    }

    public function test_customer_email_is_unique_on_database(): void
    {
        $this->makeCustomer(['customer_email' => 'unico@exemplo.com']);

        $this->expectException(QueryException::class);

        $this->makeCustomer(['customer_email' => 'unico@exemplo.com']);
    }

    public function test_date_of_birth_is_stored_as_date(): void
    {
        $customer = $this->makeCustomer(['date_of_birth' => '1990-05-10']);

        $this->assertSame(
            '1990-05-10',
            DB::table('customer_entity')->where('customer_id', $customer->customer_id)->value('date_of_birth')
        );
    }

    public function test_wishlist_requires_authentication(): void
    {
        $this->post(route('account.wishlist.add'), ['product_id' => 1])
            ->assertRedirect(route('account.login'));
    }

    public function test_wishlist_add_and_remove_with_validation(): void
    {
        $customer = $this->makeCustomer();
        $productId = $this->makeProduct();

        $this->actingAs($customer, 'customer')
            ->post(route('account.wishlist.add'), ['product_id' => $productId])
            ->assertRedirect();

        $this->assertDatabaseHas('customer_wishlist_entity', [
            'customer_id' => $customer->customer_id,
            'product_id' => $productId,
        ]);

        // Produto inválido
        $this->actingAs($customer, 'customer')
            ->post(route('account.wishlist.add'), ['product_id' => 999999])
            ->assertSessionHasErrors('product_id');

        // Remoção via AJAX
        $this->actingAs($customer, 'customer')
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->postJson(route('account.wishlist.remove'), ['product_id' => $productId])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('customer_wishlist_entity', [
            'customer_id' => $customer->customer_id,
            'product_id' => $productId,
        ]);
    }

    public function test_social_provider_whitelist(): void
    {
        $this->get('/customer/acount/auth/github')->assertNotFound();
    }

    public function test_export_and_anonymize_are_audited(): void
    {
        $admin = $this->makeAdmin();
        $customer = $this->makeCustomer();

        $this->actingAs($admin)
            ->get(route('wsdadm.customers.export', ['id' => $customer->customer_id]))
            ->assertOk();

        $this->assertDatabaseHas('customer_access_log', [
            'user_id' => $admin->user_id,
            'customer_id' => $customer->customer_id,
            'action' => 'export',
        ]);

        $this->actingAs($admin)
            ->post(route('wsdadm.customers.anonymize', ['id' => $customer->customer_id]))
            ->assertRedirect(route('wsdadm.customers'));

        $this->assertDatabaseHas('customer_access_log', [
            'user_id' => $admin->user_id,
            'customer_id' => $customer->customer_id,
            'action' => 'anonymize',
        ]);
    }

}
