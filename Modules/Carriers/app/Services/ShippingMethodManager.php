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

use App\Models\SysCarrier;
use Idea\Framework\Repository\System\SysCarrierRepository;
use Illuminate\Database\Eloquent\Collection;
use Modules\Carriers\Contracts\ShippingMethodInterface;
use Modules\Carriers\DTO\ShippingContextDTO;
use Modules\Carriers\DTO\ShippingQuoteResultDTO;
use Modules\Carriers\Exceptions\ShippingUnavailableException;

class ShippingMethodManager
{

    /**
     * @param array<int, ShippingMethodInterface> $methods Estratégias registradas
     */
    public function __construct(
        protected array $methods = []
    )
    {
    }

    /**
     * Resolve a estratégia da transportadora
     * @param \App\Models\SysCarrier $carrier
     * @return \Modules\Carriers\Contracts\ShippingMethodInterface|null
     */
    public function resolve(SysCarrier $carrier): ?ShippingMethodInterface
    {
        foreach ($this->methods as $method) {
            if ($method->supports($carrier)) {
                return $method;
            }
        }

        return null;
    }

    /**
     * Cataloga as opções de entrega das transportadoras ativas
     * @param \Modules\Carriers\DTO\ShippingContextDTO $context
     * @param \Illuminate\Database\Eloquent\Collection|null $carriers
     * @return \Modules\Carriers\DTO\ShippingQuoteResultDTO
     */
    public function quote(ShippingContextDTO $context, ?Collection $carriers = null): ShippingQuoteResultDTO
    {

        $carriers ??= SysCarrierRepository::getActiveCarriers();

        $options = [];
        $errors = [];

        foreach ($carriers as $carrier) {

            $method = $this->resolve($carrier);

            if (!$method) {
                continue;
            }

            try {
                $options[] = $method->quote($carrier, $context);
            } catch (ShippingUnavailableException $e) {
                $errors[] = [
                    'carrier_id' => (int) $carrier->carrier_id,
                    'message' => $e->getMessage(),
                ];
            }

        }

        return new ShippingQuoteResultDTO(
            options: $options,
            errors: $errors
        );

    }

}
