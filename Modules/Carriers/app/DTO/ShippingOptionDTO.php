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
namespace Modules\Carriers\DTO;

use Illuminate\Support\Number;
use JsonSerializable;

final readonly class ShippingOptionDTO implements JsonSerializable
{
    public function __construct(
        public int $carrierId,
        public string $carrierName,
        public string $methodCode,
        public float $price,
        public ?string $label = null,
    ) {}

    /**
     * Serializa para JSON (Inertia/AJAX)
     * @return array
     */
    public function jsonSerialize(): array
    {
        return [
            'carrier_id' => $this->carrierId,
            'carrier_name' => $this->carrierName,
            'method_code' => $this->methodCode,
            'label' => $this->label ?? $this->carrierName,
            'price' => $this->price,
            'price_formatted' => Number::currency($this->price, in: 'BRL', locale: 'pt_BR'),
            'is_free' => $this->price <= 0,
        ];
    }
}
