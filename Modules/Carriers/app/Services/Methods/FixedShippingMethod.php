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

class FixedShippingMethod extends AbstractShippingMethod
{

    /**
     * Método de entrega com valor fixo
     * @param \App\Models\SysCarrier $carrier
     * @return bool
     */
    public function supports(SysCarrier $carrier): bool
    {
        return $carrier->method_code === 'fixed';
    }

    /**
     * Valor fixo por pedido ou por item (multiplica pela quantidade)
     * @param \App\Models\SysCarrier $carrier
     * @param \Modules\Carriers\DTO\ShippingContextDTO $context
     * @return \Modules\Carriers\DTO\ShippingOptionDTO
     */
    public function quote(SysCarrier $carrier, ShippingContextDTO $context): ShippingOptionDTO
    {
        $price = (float) ($carrier->fixed_cost ?? 0);

        if ($carrier->charge_type === 'item') {
            $price *= max(1, $context->totalQty);
        }

        return $this->makeOption($carrier, $price);
    }

}
