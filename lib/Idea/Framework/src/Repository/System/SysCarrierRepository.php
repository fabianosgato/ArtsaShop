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
declare(strict_types=1);

namespace Idea\Framework\Repository\System;

use App\Models\SysCarrier;
use Idea\Framework\Repository\AbstractRepository;
use Illuminate\Database\Eloquent\Collection;

class SysCarrierRepository extends AbstractRepository
{

    protected static $model = SysCarrier::class;

    /**
     * Retorna as transportadoras ativas do sistema
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getActiveCarriers(): Collection
    {
        return self::getData()
            ->where(
                column: 'status',
                operator: '=',
                value: true
            )
            ->orderBy('sort_order')
            ->orderBy('carrier_id')
            ->get();
    }

    public static function updateOrCreate(?int $id, array $values = []): SysCarrier
    {

        return self::getData()->updateOrCreate(
            attributes: [
                'carrier_id' => $id
            ],
            values: $values
        );

    }

}
