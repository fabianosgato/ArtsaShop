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
namespace Modules\Payments\Gateways\Ipag\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class InstallmentsService
{

    /**
     * Retorna as opções de parcelamento do IPag para o valor informado
     * @param int $amountCents Valor total em centavos
     * @return array
     */
    public function getInstallments(int $amountCents): array
    {

        // Chaves (API_ID, API_KEY) armazenadas em config ou .env
        $apiId = config('services.ipag.api_id');
        $apiKey = config('services.ipag.api_key');

        $cacheKey = "ipag_installments_{$amountCents}";

        // Tenta recuperar do cache por 5 minutos
        $installments = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($amountCents, $apiId, $apiKey) {

            try {
                // Chamada GET com Basic Auth, timeout e tentativas
                $response = Http::withBasicAuth($apiId, $apiKey)
                    ->retry(3, 1000)   // até 3 tentativas, 1s de delay
                    ->timeout(5)      // timeout de 5s
                    ->get('https://api.ipag.com.br/service/v2/checkout/installments', [
                        'amount' => $amountCents
                    ]);
            } catch (\Throwable $e) {
                Log::error("IPag installments error: {$e->getMessage()}");
                return [];
            }

            if (!$response->successful()) {
                Log::error("IPag installments response not OK: HTTP " . $response->status());
                return [];
            }

            $data = $response->json();

            $list = [];

            foreach ($data ?? [] as $item) {
                $list[] = [
                    'value' => (int) $item['installment'],  // número de parcelas
                    'label' => $item['description'],        // descrição das parcelas
                    'amount' => (int) $item['amount'],      // valor por parcela (centavos)
                    'interest' => (int) $item['interest'],  // juros (centavos ou reais conforme a API)
                ];
            }

            return $list;
        });

        // Se a API não retornar nada, fornece parcelamento padrão 1x sem juros
        if (empty($installments)) {
            return [[
                'value' => 1,
                'label' => '1x de R$ ' . number_format($amountCents / 100, 2, ',', '.'),
                'amount' => $amountCents,
                'total' => $amountCents,
                'interest' => 0,
            ]];
        }

        return $installments;

    }

}
