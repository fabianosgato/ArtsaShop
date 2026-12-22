<?php

namespace Tests\Feature\Customers;

use App\Mail\ForgotPasswordMail;
use App\Models\CustomerAddressEntity;
use App\Models\CustomerEntity;
use App\Models\SysStore;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerSecurityPrivacyTest extends TestCase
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

    private function makeAddress(int $customerId, array $attributes = []): CustomerAddressEntity
    {
        return CustomerAddressEntity::query()->create(array_merge([
            'customer_id' => $customerId,
            'address_type' => 'billing',
            'recipient_name' => 'Destinatário',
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
            'is_default_billing' => 0,
            'is_default_shipping' => 0,
        ], $attributes));
    }

    private function addressPayload(int $addressId, array $overrides = []): array
    {
        return array_merge([
            'address_id' => $addressId,
            'cellphone' => '999999999',
            'postcode' => '01001000',
            'region' => 'SP',
            'number' => '10',
            'city' => 'São Paulo',
            'neighborhood' => 'Centro',
            'street' => 'Rua A',
            'complement' => '',
            'phone' => '111111111',
        ], $overrides);
    }

    public function test_cannot_edit_another_customer_address(): void
    {
        $customerA = $this->makeCustomer();
        $customerB = $this->makeCustomer();
        $addressB = $this->makeAddress($customerB->customer_id, ['city' => 'Rio de Janeiro']);

        $this->actingAs($customerA, 'customer')
            ->post(route('account.addressedit.post'), $this->addressPayload($addressB->address_id, ['city' => 'Invadido']))
            ->assertNotFound();

        $this->assertSame('Rio de Janeiro', $addressB->fresh()->city);
    }

    public function test_address_edit_ignores_injected_customer_id(): void
    {
        $customerA = $this->makeCustomer();
        $customerB = $this->makeCustomer();
        $addressA = $this->makeAddress($customerA->customer_id);

        $this->actingAs($customerA, 'customer')
            ->post(route('account.addressedit.post'), $this->addressPayload($addressA->address_id, [
                'customer_id' => $customerB->customer_id,
                'city' => 'Campinas',
            ]))
            ->assertRedirect();

        $address = $addressA->fresh();

        $this->assertSame($customerA->customer_id, $address->customer_id);
        $this->assertSame('Campinas', $address->city);
    }

    public function test_profile_update_hashes_password_and_ignores_customer_id(): void
    {
        $customer = $this->makeCustomer();
        $other = $this->makeCustomer();

        $this->actingAs($customer, 'customer')
            ->post(route('account.editpost'), [
                'customer_id' => $other->customer_id,
                'customer_name' => 'Nome Editado',
                'vat_number' => '11144477735',
                'change_password' => 1,
                'password' => 'NovaSenha@123',
                'password_confirmation' => 'NovaSenha@123',
            ])
            ->assertRedirect(route('account.edit'));

        $fresh = $customer->fresh();

        $this->assertSame($customer->customer_id, $fresh->customer_id);
        $this->assertTrue(Hash::check('NovaSenha@123', $fresh->customer_passwd));
    }

    public function test_forgot_password_does_not_reveal_registered_emails(): void
    {
        Mail::fake();

        $customer = $this->makeCustomer();

        $this->post(route('account.forgotpassword.post'), ['email_address' => $customer->customer_email])
            ->assertSessionHas('success');

        $this->post(route('account.forgotpassword.post'), ['email_address' => 'nao-existe@exemplo.com'])
            ->assertSessionHas('success');

        Mail::assertSent(ForgotPasswordMail::class, 1);
    }

    public function test_reset_token_is_bound_to_email(): void
    {
        $customerA = $this->makeCustomer();
        $customerB = $this->makeCustomer();

        DB::table('sys_password_reset_tokens')->insert([
            'email' => $customerA->customer_email,
            'token' => Hash::make('token-teste'),
            'created_at' => now(),
        ]);

        $oldB = $customerB->customer_passwd;

        $this->post(route('account.resetPassword.post'), [
            'token' => 'token-teste',
            'email' => $customerB->customer_email,
            'password' => 'SenhaNova@123',
            'password_confirmation' => 'SenhaNova@123',
        ])->assertSessionHasErrors();

        $this->assertSame($oldB, $customerB->fresh()->customer_passwd);
    }

    public function test_reset_password_changes_owner_and_removes_token(): void
    {
        $customer = $this->makeCustomer();

        DB::table('sys_password_reset_tokens')->insert([
            'email' => $customer->customer_email,
            'token' => Hash::make('token-ok'),
            'created_at' => now(),
        ]);

        $this->post(route('account.resetPassword.post'), [
            'token' => 'token-ok',
            'email' => $customer->customer_email,
            'password' => 'SenhaNova@123',
            'password_confirmation' => 'SenhaNova@123',
        ])->assertRedirect(route('account.login'));

        $this->assertTrue(Hash::check('SenhaNova@123', $customer->fresh()->customer_passwd));
        $this->assertDatabaseMissing('sys_password_reset_tokens', ['email' => $customer->customer_email]);
    }

    public function test_expired_reset_tokens_are_pruned(): void
    {
        DB::table('sys_password_reset_tokens')->insert([
            'email' => 'antigo@exemplo.com',
            'token' => Hash::make('x'),
            'created_at' => now()->subHours(2),
        ]);

        $this->post(route('account.resetPassword.post'), [
            'token' => 'x',
            'email' => 'antigo@exemplo.com',
            'password' => 'SenhaNova@123',
            'password_confirmation' => 'SenhaNova@123',
        ]);

        $this->assertDatabaseMissing('sys_password_reset_tokens', ['email' => 'antigo@exemplo.com']);
    }

    public function test_registration_requires_terms_and_records_consent(): void
    {
        $payload = [
            'customer_name' => 'Cliente Novo',
            'customer_email' => 'novo@exemplo.com',
            'vat_number' => '11144477735',
            'date_of_birth' => '1990-01-01',
            'password' => 'Senha@123',
            'password_confirmation' => 'Senha@123',
        ];

        $this->post(route('account.createpost'), $payload)
            ->assertSessionHasErrors('terms');

        $this->post(route('account.createpost'), array_merge($payload, ['terms' => 1]))
            ->assertRedirect();

        $customer = CustomerEntity::query()->where('customer_email', 'novo@exemplo.com')->first();

        $this->assertNotNull($customer);
        $this->assertNotNull($customer->terms_accepted_at);
        $this->assertNotNull($customer->privacy_accepted_at);
    }

    public function test_customer_can_export_own_data(): void
    {
        $customer = $this->makeCustomer();
        $this->makeAddress($customer->customer_id);

        $response = $this->actingAs($customer, 'customer')
            ->get(route('account.dataExport'));

        $response->assertOk()
            ->assertJsonPath('titular.email', $customer->customer_email)
            ->assertJsonCount(1, 'enderecos');

        // A senha nunca é exportada
        $this->assertStringNotContainsString('customer_passwd', $response->getContent());
    }

    public function test_customer_can_anonymize_own_data_keeping_orders(): void
    {
        $customer = $this->makeCustomer();
        $address = $this->makeAddress($customer->customer_id);

        // Pedido vinculado ao cliente
        Schema::disableForeignKeyConstraints();

        try {
            $orderId = DB::table('sales_orders')->insertGetId([
                'store_id' => 1,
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

            DB::table('sales_order_customer')->insert([
                'order_id' => $orderId,
                'customer_id' => $customer->customer_id,
            ]);
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $originalEmail = $customer->customer_email;

        $this->actingAs($customer, 'customer')
            ->post(route('account.dataDeletion'), [
                'confirm_deletion' => 1,
                'password' => 'Senha@123',
            ])
            ->assertRedirect(route('index.home'));

        $fresh = $customer->fresh();

        $this->assertSame('Cliente removido', $fresh->customer_name);
        $this->assertNull($fresh->vat_number);
        $this->assertNotSame($originalEmail, $fresh->customer_email);

        $this->assertDatabaseMissing('customer_address_entity', ['address_id' => $address->address_id]);

        // Pedido preservado (obrigação legal)
        $this->assertDatabaseHas('sales_order_customer', [
            'order_id' => $orderId,
            'customer_id' => $customer->customer_id,
        ]);
    }

    public function test_anonymization_requires_correct_password(): void
    {
        $customer = $this->makeCustomer();

        $this->actingAs($customer, 'customer')
            ->post(route('account.dataDeletion'), [
                'confirm_deletion' => 1,
                'password' => 'senha-errada',
            ])
            ->assertSessionHasErrors('password');

        $this->assertSame($customer->customer_name, $customer->fresh()->customer_name);
    }

}
