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
namespace Modules\SalesRules\Services;

use App\Models\SalesDiscountRule;
use Carbon\Carbon;
use Idea\Framework\Repository\Sales\SalesDiscountRuleRepository;
use Idea\Framework\Repository\Sales\SalesOrderRepository;
use Illuminate\Support\Str;

class DiscountRuleService
{

    /**
     * Gera um código único para regras de catálogo (que não possuem cupom)
     * @param string $label
     * @param int|null $ignoreRuleId Regra que está sendo editada (não conta como duplicidade)
     * @return string
     */
    public function generateCatalogCode(string $label, ?int $ignoreRuleId = null): string
    {

        $base = 'CATALOG-' . Str::slug($label);
        $code = $base;
        $suffix = 1;

        while ($this->codeExists($code, $ignoreRuleId)) {
            $suffix++;
            $code = "{$base}-{$suffix}";
        }

        return $code;

    }

    /**
     * Valida se o código já existe
     * @param string $code
     * @param int|null $ignoreRuleId
     * @return bool
     */
    private function codeExists(string $code, ?int $ignoreRuleId = null): bool
    {

        $query = SalesDiscountRuleRepository::getData()
            ->where(
                column: 'code',
                operator: '=',
                value: $code
            );

        if ($ignoreRuleId) {
            $query->where(
                column: 'rule_id',
                operator: '!=',
                value: $ignoreRuleId
            );
        }

        return $query->exists();

    }

    /**
     * Retorna uma regra de promoção válida pelo cupom de desconto.
     * Valida ativa/vigência (na consulta), subtotal mínimo/máximo e limite de usos.
     * @param string $discountCode
     * @param float|null $subtotal Subtotal atual do carrinho (quando informado, valida min/max)
     * @return \App\Models\SalesDiscountRule|null
     */
    public function getRuleByCoupon(string $discountCode, ?float $subtotal = null): ?SalesDiscountRule
    {

        // Busca a regra ativa e dentro da vigência
        $rule = SalesDiscountRuleRepository::getRuleByCode(
            code: $discountCode
        );

        if (!$rule) {
            return null;
        }

        // Valida o subtotal mínimo/máximo do carrinho
        if ($subtotal !== null && !$this->isSubtotalValid($rule, $subtotal)) {
            return null;
        }

        // Valida o limite de usos do cupom
        if (!$this->hasUsageAvailable($rule)) {
            return null;
        }

        return $rule;

    }

    /**
     * Valida se o subtotal informado está entre o mínimo e o máximo da regra
     * @param \App\Models\SalesDiscountRule $rule
     * @param float $subtotal
     * @return bool
     */
    private function isSubtotalValid(SalesDiscountRule $rule, float $subtotal): bool
    {

        if ($rule->min_subtotal !== null && $subtotal < (float) $rule->min_subtotal) {
            return false;
        }

        if ($rule->max_subtotal !== null && $subtotal > (float) $rule->max_subtotal) {
            return false;
        }

        return true;

    }

    /**
     * Valida se a regra ainda possui usos disponíveis
     * @param \App\Models\SalesDiscountRule $rule
     * @return bool
     */
    public function hasUsageAvailable(SalesDiscountRule $rule): bool
    {

        // Zero (0) significa sem limite de usos
        if ((int) $rule->max_usage === 0) {
            return true;
        }

        $usage = SalesOrderRepository::countByCouponCode(
            couponCode: $rule->code
        );

        return $usage < $rule->max_usage;
    }

    /**
     * Retorna as regras de desconto
     * @param string $paymentMethod
     * @param float $subtotal
     * @return mixed
     */
    public function getRulesForPayment(string $paymentMethod, float $subtotal)
    {
        return SalesDiscountRuleRepository::getData()
            ->where(
                column: 'rule_type',
                operator: '=',
                value: 'payment'
            )
            ->where(
                column: 'is_active',
                operator: '=',
                value: 1
            )
            ->where(function ($q) use ($paymentMethod) {
                $q->whereNull('payment_method')
                    ->orWhere('payment_method', $paymentMethod);
            })
            ->where(function ($q) use ($subtotal) {
                $q->whereNull('min_subtotal')
                    ->orWhere('min_subtotal', '<=', $subtotal);
            })
            ->where(function ($q) use ($subtotal) {
                $q->whereNull('max_subtotal')
                    ->orWhere('max_subtotal', '>=', $subtotal);
            })
            ->where(function ($q) {
                $now = Carbon::now();
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            })
            ->orderByDesc('priority')
            ->get();
    }

    public function getDiscountRule(int $ruleId)
    {

        $rule = SalesDiscountRuleRepository::find($ruleId);

        if ($rule) {
            return [
                'rule_id' => $rule->rule_id,
                'label' => $rule->label,
            ];
        }

    }

}
