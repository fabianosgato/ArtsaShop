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

namespace Idea\Framework\Repository\Catalog\Status;

use App\Models\CatalogProductStatus;
use Idea\Framework\Repository\AbstractRepository;
use Idea\Framework\Repository\Catalog\Product\CatalogProductReadRepository;

class CatalogProductStatusRepository extends AbstractRepository
{

    protected static $model = CatalogProductStatus::class;

    /**
     * Atualiza os dados do módulo
     * @param int|null $id
     * @param array $values
     * @return \App\Models\CatalogProductStatus|null
     */
    public static function updateOrCreate(?int $id, array $values = []): ?CatalogProductStatus
    {

        $catalogProductStatus = self::getData()->updateOrCreate(
            attributes: [
                'status_id' => $id
            ],
            values: $values
        );

        return $catalogProductStatus instanceof CatalogProductStatus ? $catalogProductStatus : null;

    }

    /**
     * Exclui um status de produto.
     * Bloqueia quando existem produtos vinculados (a FK os excluiria em cascade).
     * @param int $statusId
     * @return bool
     * @throws \RuntimeException
     */
    public static function deleteStatus(int $statusId): bool
    {

        $productsCount = app(CatalogProductReadRepository::class)
            ->countByStatusId($statusId);

        if ($productsCount > 0) {
            throw new \RuntimeException("Não é possível excluir o Status: existem $productsCount produto(s) vinculado(s).");
        }

        return (bool) self::getData()
            ->where('status_id', '=', $statusId)
            ->delete();

    }
}
