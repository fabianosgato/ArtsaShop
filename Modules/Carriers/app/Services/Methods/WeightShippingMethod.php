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
namespace Modules\Carriers\Services\Methods;

use App\Models\SysCarrier;
use Modules\Carriers\DTO\ShippingContextDTO;
use Modules\Carriers\DTO\ShippingOptionDTO;

class WeightShippingMethod extends AbstractShippingMethod
{

    /**
     * Método de entrega calculado por peso (Correios)
     * @param \App\Models\SysCarrier $carrier
     * @return bool
     */
    public function supports(SysCarrier $carrier): bool
    {
        return $carrier->method_code === 'weight';
    }

    /**
     * Cálculo provisório por peso: peso (real ou o maior entre real e cubado)
     * multiplicado pelo custo por kg e pelo multiplicador da transportadora.
     * As regras finais dos Correios (faixas/serviços) entram na etapa dos Correios.
     * @param \App\Models\SysCarrier $carrier
     * @param \Modules\Carriers\DTO\ShippingContextDTO $context
     * @return \Modules\Carriers\DTO\ShippingOptionDTO
     */
    public function quote(SysCarrier $carrier, ShippingContextDTO $context): ShippingOptionDTO
    {

        // Peso considerado: peso real ou o maior entre real e cubado
        $weight = $carrier->pricing_type === 'GREATER_WEIGHT'
            ? max($context->weight, $context->volumeWeight)
            : $context->weight;

        if ($weight <= 0) {
            $this->unavailable($carrier, 'Peso do pedido não informado para o cálculo do frete.');
        }

        $multiplier = max(1, (int) $carrier->multiplier);

        $price = $weight * (float) ($carrier->weight_cost_kg ?? 0) * $multiplier;

        // Limita ao custo máximo quando configurado
        $highestCost = (float) ($carrier->highest_cost_kg ?? 0);

        if ($highestCost > 0) {
            $price = min($price, $highestCost);
        }

        return $this->makeOption($carrier, $price);

    }

}
