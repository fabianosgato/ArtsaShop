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
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Modules\Customers\Services\CustomerAuthService;

class SocialAuthController extends Controller
{

    /**
     * Providers habilitados no login social
     */
    private const PROVIDERS = ['google'];

    /**
     * Redireciona para o provider social
     * @param string $provider
     * @return \Symfony\Component\HttpFoundation\RedirectResponse|\Illuminate\Http\RedirectResponse
     */
    public function redirect(string $provider)
    {

        if (!in_array($provider, self::PROVIDERS, true)) {
            abort(404);
        }

        // Verifica se o cliente veio do checkout
        if (request()->get('checkout')) {
            session()->put('checkout.social_login', true);
        }

        return Socialite::driver($provider)->redirect();

    }

    /**
     * Callback do provider social
     * @param string $provider
     * @param \Modules\Customers\Services\CustomerAuthService $authService
     * @return \Illuminate\Http\RedirectResponse
     */
    public function callback(string $provider, CustomerAuthService $authService)
    {

        if (!in_array($provider, self::PROVIDERS, true)) {
            abort(404);
        }

        try {
            // Valida o state do OAuth (proteção CSRF)
            $socialUser = Socialite::driver($provider)->user();

        } catch (\Throwable $e) {

            return redirect()->route('account.login')
                ->withErrors(['Não foi possível concluir o login social. Tente novamente.']);

        }

        $email = $socialUser->getEmail();

        // O cliente precisa de um e-mail válido para ser identificado
        if (empty($email)) {
            return redirect()->route('account.login')
                ->withErrors(['Não foi possível obter o e-mail da sua conta social.']);
        }

        // Valida e cria os dados do cliente vindo do Google/Facebook
        $customer = $authService->findOrCreateSocialUser([
            'email' => $email,
            'name' => $socialUser->getName() ?? 'Cliente',
            'provider' => $provider,
            'provider_id' => $socialUser->getId(),
        ]);

        // Realiza o login do cliente
        Auth::guard('customer')->login($customer);

        // Verifica se o cliente veio do checkout
        $fromCheckout = session()->pull('checkout.social_login');

        if ($fromCheckout) {
            // Redireciona o cliente para o passo de completar o endereço no checkout
            return redirect()->route('checkout.onepage.addresses');
        }

        // Verifica se o cliente possui CPF/CNPJ
        if (empty($customer->vat_number)) {
            // Redireciona o cliente para completar o cadastro
            return redirect()->route('account.completeProfile');
        }

        // Redireciona o cliente para o painel
        return redirect()->intended(route('account.index'));

    }

}
