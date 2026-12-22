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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Customers\Services\CustomerPrivacyService;

class CustomerPrivacyController extends Controller
{

    public function __construct(
        protected CustomerPrivacyService $privacyService
    )
    {
    }

    /**
     * Exporta os dados do titular (LGPD - acesso/portabilidade)
     * @return \Illuminate\Http\JsonResponse
     */
    public function export(): JsonResponse
    {

        $customer = Auth::guard('customer')->user();

        return response()->json(
            $this->privacyService->exportData($customer),
            200,
            [
                'Content-Disposition' => "attachment; filename=\"meus-dados-{$customer->customer_id}.json\"",
            ],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
        );

    }

    /**
     * Anonimiza os dados do titular (LGPD - eliminação)
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function anonymize(Request $request): RedirectResponse
    {

        $customer = Auth::guard('customer')->user();

        $request->validate([
            'confirm_deletion' => ['accepted'],
            'password' => ['required', 'current_password:customer'],
        ], [
            'confirm_deletion.accepted' => 'É necessário confirmar a exclusão dos seus dados.',
            'password.current_password' => 'Senha incorreta.',
        ]);

        $this->privacyService->anonymize($customer);

        // Encerra a sessão
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('index.home')
            ->with('success', 'Sua conta foi removida.');

    }

}
