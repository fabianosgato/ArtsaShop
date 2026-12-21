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
use Illuminate\Support\Number;
use Modules\Carriers\DTO\ShippingContextDTO;
use Modules\Carriers\DTO\ShippingOptionDTO;

class FreeShippingMethod extends AbstractShippingMethod
{

    /**
     * Método de entrega grátis
     * @param \App\Models\SysCarrier $carrier
     * @return bool
     */
    public function supports(SysCarrier $carrier): bool
    {
        return $carrier->method_code === 'free';
    }

    /**
     * Entrega grátis, respeitando o valor mínimo do pedido (quando configurado)
     * @param \App\Models\SysCarrier $carrier
     * @param \Modules\Carriers\DTO\ShippingContextDTO $context
     * @return \Modules\Carriers\DTO\ShippingOptionDTO
     */
    public function quote(SysCarrier $carrier, ShippingContextDTO $context): ShippingOptionDTO
    {

        if ($carrier->min_subtotal !== null && $context->subtotal < (float) $carrier->min_subtotal) {
            $this->unavailable(
                $carrier,
                'A entrega grátis está disponível a partir de ' . Number::currency((float) $carrier->min_subtotal, in: 'BRL', locale: 'pt_BR')
            );
        }

        return $this->makeOption(
            carrier: $carrier,
            price: 0.0,
            label: "{$carrier->title} (Grátis)"
        );

    }

}
