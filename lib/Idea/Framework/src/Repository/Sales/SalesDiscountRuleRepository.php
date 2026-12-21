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

use App\Models\SalesDiscountRule;
use Carbon\Carbon;
use Idea\Framework\Repository\AbstractRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class SalesDiscountRuleRepository extends AbstractRepository
{

    protected static $model = SalesDiscountRule::class;

    /**
     * Retorna a regra ativa de cupom, dentro da vigência, pelo código do cupom
     * @param string $code
     * @return \App\Models\SalesDiscountRule|null
     */
    public static function getRuleByCode(string $code): ?SalesDiscountRule
    {

        $now = Carbon::now();

        return self::loadModel()::query()
            ->where(
                column: 'code',
                operator: '=',
                value: $code
            )
            ->where(
                column: 'rule_type',
                operator: '=',
                value: 'coupon'
            )
            ->where(
                column: 'is_active',
                operator: '=',
                value: true
            )
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            })
            ->first();

    }

    public static function getRuleById($ruleId): ?SalesDiscountRule
    {
        return self::loadModel()::query()
            ->with('targets')
            ->find($ruleId);
    }

    /**
     * Retorna as regras de desconto paginadas (com alvos)
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public static function getPaginationRules(int $perPage = 20): LengthAwarePaginator
    {
        return self::getData()
            ->with('targets')
            ->orderByDesc('rule_id')
            ->paginate($perPage);
    }

    /**
     * Retorna as regras de catálogo ativas e dentro da vigência, com seus alvos
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getCatalogRules(): Collection
    {

        $now = Carbon::now();

        return self::loadModel()::query()
            ->with('targets')
            ->where(
                column: 'rule_type',
                operator: '=',
                value: 'catalog'
            )
            ->where(
                column: 'is_active',
                operator: '=',
                value: true
            )
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            })
            ->orderByDesc('priority')
            ->get();

    }

}
