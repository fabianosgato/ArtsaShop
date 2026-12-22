<?php
/**
 * Fabiano Gato
 *
 * NOTICE OF LICENSE
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 *
 * É concedida permissão, gratuitamente, a qualquer pessoa que obtenha uma cópia
 * deste software e arquivos de documentação associados
 *
 *****************************************************
 *
 * @copyright    Copyright (c) Fabiano Gato
 * @author       Fabiano Gato <fabianogattoti@gmail.com>
 *
 */
namespace Modules\Customers\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Mail\ForgotPasswordMail;
use Idea\Framework\Repository\Customer\CustomerAddressRepository;
use Idea\Framework\Repository\Customer\CustomerEntityRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Modules\Customers\Http\Requests\EditCustomerAddressRequest;
use Modules\Customers\Http\Requests\EditCustomerRequest;
use Modules\Customers\Http\Requests\ForgotPasswordRequest;
use Modules\Customers\Http\Requests\LoginCustomerRequest;
use Modules\Customers\Http\Requests\RegisterCustomerRequest;
use Modules\Customers\Http\Requests\ResetPasswordRequest;
use Modules\Customers\Services\CheckoutCustomerService;
use Modules\Customers\Services\CustomerAuthService;

class CustomerController extends Controller
{

    public function __construct(
        protected CustomerAuthService     $authService,
        protected CheckoutCustomerService $checkoutCustomerService,
    )
    {
    }

    /**
     * Cria o cliente no banco de dados
     */
    public function createpost(RegisterCustomerRequest $request)
    {

        // Realiza as validações do cadastro do Cliente
        $validated = $request->validated();

        if ($validated) {

            // Registra o cliente e realiza o login
            $this->authService->registerAndLogin($validated);

            // Redireciona o cliente para a página do painel
            return redirect()->intended(route('account.index'));

        }

    }

    /**
     * Valida se o cliente existe pelo e-mail
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkEmail(Request $request): \Illuminate\Http\JsonResponse
    {

        // Valida o e-mail do cliente
        $request->validate([
            'email' => ['required', 'email']
        ]);

        $customer = CustomerEntityRepository::getData()
            ->where('customer_email', $request->email)
            ->first();

        return response()->json([
            'exists' => (bool)$customer
        ]);
    }

    /**
     * Action que realiza o POST para completar o cadastro do cliente
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function completeProfilePost(Request $request)
    {

        // Valida se o usuario preecheu corretamente o campo de CPF/CNPJ
        $request->validate([
            'vat_number' => 'required|cpf_ou_cnpj'
        ]);

        // Retorna os dados do usuario da sessão
        $customer = Auth::guard('customer')->user();

        // Atualiza o campo de CPF/CNPJ
        CustomerEntityRepository::getData()
            ->find($customer->customer_id)
            ->update([
                'vat_number' => $request->vat_number
            ]);

        // Redireciona para a pagina que o cliente estava
        return redirect()->intended(route('account.index'));

    }

    /**
     * Metodo que atualiza as informações do cliente
     * @param \Modules\Customers\Http\Requests\EditCustomerRequest $request
     * @return \Illuminate\Http\RedirectResponse|void
     */
    public function editPost(EditCustomerRequest $request)
    {

        // Valida se o cliente esta realmente autenticado
        if (!Auth::guard('customer')->check()) {
            return redirect()->route('account.login')->withErrors([
                'Você precisa estar logado'
            ]);
        }

        // Dados do Cliente
        $customer = Auth::guard('customer')->user();

        // Realiza as validações do cadastro do Cliente
        $validated = $request->validated();

        // Whitelist dos campos que o cliente pode alterar
        $attributes = [
            'customer_name' => $validated['customer_name'],
            'vat_number' => $validated['vat_number'],
            'date_of_birth' => $validated['date_of_birth'] ?? null,
        ];

        // Troca de senha (opcional)
        if ($request->boolean('change_password')) {

            $request->validate([
                'password' => [
                    'required',
                    'confirmed',
                    PasswordRule::min(8)
                        ->letters()
                        ->mixedCase()
                        ->numbers()
                        ->symbols(),
                ],
            ]);

            $attributes['customer_passwd'] = Hash::make($request->get('password'));
        }

        CustomerEntityRepository::getData()
            ->find($customer->customer_id)
            ->update($attributes);

        return redirect()->route('account.edit')
            ->with('success', 'Seus dados foram atualizados com sucesso');

    }

    /**
     * Salva as informações de endereço do cliente
     * @param \Modules\Customers\Http\Requests\EditCustomerAddressRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function addressEditPost(EditCustomerAddressRequest $request)
    {

        // Valida se o cliente esta realmente autenticado
        if (!Auth::guard('customer')->check()) {
            return redirect()->route('account.login')->withErrors([
                'Você precisa estar logado'
            ]);
        }

        $customer = Auth::guard('customer')->user();

        // Dados validados (whitelist)
        $attributes = $request->validated();

        // O endereço precisa pertencer ao cliente logado
        $address = CustomerAddressRepository::getAddressForCustomerId(
            customerId: $customer->customer_id,
            addressId: (int) ($attributes['address_id'] ?? 0)
        );

        if (!$address) {
            abort(404);
        }

        // Se o endereço for padrao de cobrança, desativa os outros para cobrança
        if (!empty($attributes['is_default_billing'])) {
            CustomerAddressRepository::disableAllBillingShipping($customer->customer_id);
        }

        // Se o endereço for padrao de entrega, desativa os outros para entrega
        if (!empty($attributes['is_default_shipping'])) {
            CustomerAddressRepository::disableAllBillingShipping($customer->customer_id, 'shipping');
        }

        // Atualiza os dados do endereço (escopado pelo cliente)
        CustomerAddressRepository::updateAddress(
            attributes: $attributes,
            customerId: (int) $customer->customer_id
        );

        return redirect()->route('account.addressedit', ['id' => $address->address_id])
            ->with('success', 'Endereço atualizado com sucesso!');

    }

    /**
     * Salva as informações de endereço do cliente
     * @param \Modules\Customers\Http\Requests\EditCustomerAddressRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function addressCreatePost(EditCustomerAddressRequest $request): \Illuminate\Http\RedirectResponse
    {

        // Valida se o cliente esta realmente autenticado
        if (Auth::guard('customer')->check()) {

            // Retorna os dados do cliente
            $customer = Auth::guard('customer')->user();

            // Realiza as validações do cadastro do Cliente
            $request->validated();

            // Retorna os atributos validados (whitelist)
            $attributes = $request->validated();

            unset($attributes['address_id']);

            // Se o endereço for padrao de cobrança, desativa os outros para cobrança
            if (isset($attributes['is_default_billing'])) {
                CustomerAddressRepository::disableAllBillingShipping($customer->customer_id);
                $types[] = 'billing';
            } else {
                $attributes['is_default_billing'] = 0;
            }

            // Se o endereço for padrao de entrega, desativa os outros para entrega
            if (isset($attributes['is_default_shipping'])) {
                CustomerAddressRepository::disableAllBillingShipping($customer->customer_id, 'shipping');
                $types[] = 'shipping';
            } else {
                $attributes['is_default_shipping'] = 0;
            }

            // Define o tipo de endereço sempre como billing
            $attributes['address_type'] = 'billing';

            CustomerAddressRepository::createAddress(
                customerId: $customer->customer_id,
                customerName: $customer->customer_name,
                attributes: $attributes
            );

            // Redireciona para a página de endereços
            return redirect()->route('account.address')
                ->with('success', 'Endereços criados com sucesso!');

        }

        // Redireciona para a página de login
        return redirect()->route('account.login')->withErrors([
            'Você precisa estar logado'
        ]);

    }

    /**
     * Realiza o login do cliente
     */
    public function loginPost(LoginCustomerRequest $request)
    {

        // Retorna os dados validados
        $credentials = $request->validated();

        if (!$this->authService->login(
            email: $credentials['customer_email'],
            password: $credentials['password']
        )) {
            return back()
                ->withErrors([
                    'customer_email' => 'E-mail ou senha inválidos.',
                ])
                ->withInput($request->only('customer_email'));
        }

        // ESSENCIAL
        $request->session()->regenerate();

        // Redireciona para a pagina dependendo da onde ele esteja
        return redirect()->intended(route('account.index'));

    }

    /**
     * Store a newly created resource in storage.
     */
    public function forgotpasswordPost(ForgotPasswordRequest $request)
    {

        // Retorna os dados validados
        $validated = $request->validated();

        $customer = CustomerEntityRepository::getData()
            ->where(
                column: 'customer_email',
                operator: '=',
                value: $validated['email_address']
            )
            ->first();

        // Envia somente se existir, mas responde sempre igual (não revela a base)
        if ($customer) {

            // Cria o Token para o reenvio de senha
            $token = Password::broker('customers')->createToken($customer);

            // Cria o LINK para ser enviado para o cliente por e-mail
            $link = route('account.resetPassword', [
                'token' => $token,
                'email' => $customer->customer_email,
            ]);

            // Envia para o e-mail do site
            Mail::to($customer->customer_email)->send(
                new ForgotPasswordMail(
                    data: $customer,
                    link: $link
                )
            );

        }

        return redirect()
            ->back()
            ->with('success', 'Se o e-mail existir em nossa base, enviaremos as instruções para redefinir a senha.');

    }

    public function resetPasswordPost(ResetPasswordRequest $request)
    {

        // Retorna os dados validados
        $validated = $request->validated();

        // Valida o token do e-mail informado
        $record = $this->validateResetToken(
            token: (string) $request->get('token'),
            email: $validated['email']
        );

        if (!$record) {
            return back()
                ->withErrors(['token' => 'Token inválido ou expirado'])
                ->withInput();
        }

        $customer = CustomerEntityRepository::getData()
            ->where(
                column: 'customer_email',
                operator: '=',
                value: $record->email
            )->first();

        if (!$customer) {
            return back()
                ->withErrors(['email' => 'Cliente não encontrado.'])
                ->withInput();
        }

        // Salva a nova senha do cliente
        $customer->customer_passwd = Hash::make($validated['password']);
        $customer->save();

        // Remove o token do cliente
        DB::table('sys_password_reset_tokens')
            ->where('email', '=', $record->email)
            ->delete();

        // Encerra a sessão atual
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('account.login')
            ->with('success', 'Senha alterada com sucesso.');

    }

    /**
     * Action de logout do cliente
     */
    public function logout(): \Illuminate\Http\RedirectResponse
    {
        Auth::guard('customer')->logout();
        session()->invalidate();
        session()->regenerateToken();
        return redirect()->route('index.home');
    }

    private function validateResetToken(string $token, string $email)
    {

        // Remove tokens expirados (retenção máxima de 1 hora)
        DB::table('sys_password_reset_tokens')
            ->where('created_at', '<', now()->subHour())
            ->delete();

        // Busca o token do e-mail informado
        $record = DB::table('sys_password_reset_tokens')
            ->where('email', '=', $email)
            ->first();

        if (!$record) {
            return null;
        }

        // Valida o hash do token
        if (!Hash::check($token, $record->token)) {
            return null;
        }

        return $record;

    }

}
