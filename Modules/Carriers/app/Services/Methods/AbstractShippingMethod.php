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
use Modules\Carriers\Contracts\ShippingMethodInterface;
use Modules\Carriers\DTO\ShippingOptionDTO;
use Modules\Carriers\Exceptions\ShippingUnavailableException;

abstract class AbstractShippingMethod implements ShippingMethodInterface
{

    /**
     * Monta a opção de entrega da transportadora
     * @param \App\Models\SysCarrier $carrier
     * @param float $price
     * @param string|null $label
     * @return \Modules\Carriers\DTO\ShippingOptionDTO
     */
    protected function makeOption(SysCarrier $carrier, float $price, ?string $label = null): ShippingOptionDTO
    {
        return new ShippingOptionDTO(
            carrierId: (int) $carrier->carrier_id,
            carrierName: $carrier->title ?: $carrier->carrier_name,
            methodCode: $carrier->method_code,
            price: round($price, 2),
            label: $label,
        );
    }

    /**
     * Lança a indisponibilidade usando a mensagem configurada na transportadora
     * @param \App\Models\SysCarrier $carrier
     * @param string $defaultMessage
     * @return never
     * @throws \Modules\Carriers\Exceptions\ShippingUnavailableException
     */
    protected function unavailable(SysCarrier $carrier, string $defaultMessage): never
    {
        throw new ShippingUnavailableException(
            $carrier->error_message ?: $defaultMessage
        );
    }

}
