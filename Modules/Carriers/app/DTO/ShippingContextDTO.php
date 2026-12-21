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

final readonly class ShippingContextDTO
{
    public function __construct(
        public float $subtotal = 0,
        public int $totalQty = 0,
        public ?string $postcode = null,
        public float $weight = 0,
        public float $volumeWeight = 0,
    ) {}
}
