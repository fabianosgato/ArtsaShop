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

use App\Models\SysGroup;
use Idea\Framework\Repository\AbstractRepository;
use Illuminate\Support\Facades\DB;

class SysGroupRepository extends AbstractRepository
{

    protected static $model = SysGroup::class;

    /**
     * Exclui um grupo de usuários e suas permissões.
     * Bloqueia quando existem usuários vinculados (a FK os excluiria em cascade).
     * @param int $groupId
     * @return bool
     * @throws \RuntimeException
     */
    public static function deleteGroup(int $groupId): bool
    {

        $usersCount = SysUserRepository::getData()
            ->where('sys_users.group_id', '=', $groupId)
            ->count();

        if ($usersCount > 0) {
            throw new \RuntimeException("Não é possível excluir o Grupo: existem {$usersCount} usuário(s) vinculado(s).");
        }

        return DB::transaction(function () use ($groupId) {

            // Remove as permissões do grupo
            SysGroupProfileRepository::getData()
                ->where('group_id', '=', $groupId)
                ->delete();

            return (bool) self::getData()
                ->where('group_id', '=', $groupId)
                ->delete();

        });

    }

    /**
     * Retorna os grupos de usuarios do sistema
     * @return array
     */
    public static function getOptionsValues(): array
    {

        $options = [];

        $groups = self::loadModel()::query()->select([
            'group_id',
            'group_name'
        ])->get()->toArray();

        foreach ($groups as $group) {
            $options[$group['group_id']] = $group['group_name'];
        }

        return $options;

    }

}
