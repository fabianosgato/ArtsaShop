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

namespace Modules\Catalog\Services;

use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Idea\Framework\Services\AbstractService;

class CatalogProductService extends AbstractService
{


    /**
     * Atualiza um grupo de atributos do produto
     * @param int $productId
     * @param int $attributeSetId
     * @return void
     */
    public static function updateAttributeSet(int $productId, int $attributeSetId): void
    {
        app(CatalogProductsRepository::class)->updateAttributeSetProduct(
            productId: $productId,
            attributeSetId: $attributeSetId
        );
    }

}
