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
namespace Modules\Carriers\Services;

use Modules\Carriers\DTO\ShippingContextDTO;
use Modules\Carriers\DTO\ShippingQuoteResultDTO;

class ShippingCalculatorService
{

    public function __construct(
        protected ShippingMethodManager $shippingMethodManager
    )
    {
    }

    /**
     * Cataloga as opções de entrega disponíveis para o carrinho
     * @param \Modules\Carriers\DTO\ShippingContextDTO $context
     * @return \Modules\Carriers\DTO\ShippingQuoteResultDTO
     */
    public function getOptions(ShippingContextDTO $context): ShippingQuoteResultDTO
    {
        return $this->shippingMethodManager->quote($context);
    }

}
