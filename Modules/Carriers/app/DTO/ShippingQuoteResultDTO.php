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

use JsonSerializable;

final readonly class ShippingQuoteResultDTO implements JsonSerializable
{
    /**
     * @param array<int, ShippingOptionDTO> $options Opções de entrega disponíveis
     * @param array<int, array{carrier_id:int, message:string}> $errors Métodos indisponíveis
     */
    public function __construct(
        public array $options = [],
        public array $errors = [],
    ) {}

    /**
     * Serializa para JSON (Inertia/AJAX)
     * @return array
     */
    public function jsonSerialize(): array
    {
        return [
            'options' => $this->options,
            'errors' => $this->errors,
        ];
    }
}
