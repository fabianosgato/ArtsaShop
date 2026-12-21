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
namespace Modules\Carriers\Contracts;

use App\Models\SysCarrier;
use Modules\Carriers\DTO\ShippingContextDTO;
use Modules\Carriers\DTO\ShippingOptionDTO;

interface ShippingMethodInterface
{

    /**
     * Valida se a estratégia atende ao método da transportadora
     * @param \App\Models\SysCarrier $carrier
     * @return bool
     */
    public function supports(SysCarrier $carrier): bool;

    /**
     * Calcula a opção de entrega da transportadora.
     * Deve lançar ShippingUnavailableException quando não estiver disponível.
     * @param \App\Models\SysCarrier $carrier
     * @param \Modules\Carriers\DTO\ShippingContextDTO $context
     * @return \Modules\Carriers\DTO\ShippingOptionDTO
     * @throws \Modules\Carriers\Exceptions\ShippingUnavailableException
     */
    public function quote(SysCarrier $carrier, ShippingContextDTO $context): ShippingOptionDTO;

}
