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

namespace Idea\Framework\Repository\Sales;

use App\Models\SalesDiscountRuleTarget;
use Idea\Framework\Repository\AbstractRepository;
use Illuminate\Database\Eloquent\Collection;

class SalesDiscountRuleTargetRepository extends AbstractRepository
{

    protected static $model = SalesDiscountRuleTarget::class;

    /**
     * Sincroniza os alvos de uma regra (substitui os alvos existentes)
     * @param int $ruleId
     * @param array $targets
     * @return void
     */
    public static function syncForRule(int $ruleId, array $targets): void
    {

        // Remove os alvos antigos da regra
        self::loadModel()::query()
            ->where(
                column: 'rule_id',
                operator: '=',
                value: $ruleId
            )
            ->delete();

        // Insere os novos alvos
        foreach ($targets as $target) {

            if (empty($target['target_type']) || empty($target['entity_id'])) {
                continue;
            }

            self::loadModel()::query()->create([
                'rule_id' => $ruleId,
                'target_type' => $target['target_type'],
                'entity_id' => (int) $target['entity_id'],
                'include_children' => (bool) ($target['include_children'] ?? true),
            ]);

        }

    }

    /**
     * Retorna os alvos das regras informadas
     * @param array $ruleIds
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getTargetsByRuleIds(array $ruleIds): Collection
    {
        return self::getData()
            ->whereIn('rule_id', $ruleIds)
            ->get();
    }

}
