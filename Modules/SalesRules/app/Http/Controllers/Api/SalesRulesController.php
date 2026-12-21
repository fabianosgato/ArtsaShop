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
namespace Modules\SalesRules\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SalesDiscountRule;
use Idea\Framework\Concerns\ResultApiResponse;
use Idea\Framework\Repository\Sales\SalesDiscountRuleRepository;
use Idea\Framework\Repository\Sales\SalesDiscountRuleTargetRepository;
use Idea\Framework\Services\ServiceCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\SalesRules\Services\DiscountRuleService;
use Modules\SalesRules\Transformers\SalesRulesResource;

class SalesRulesController extends Controller
{

    use ResultApiResponse;

    /**
     * Lista as regras de desconto/cupom do sistema
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request): JsonResponse
    {

        // Retorna os itens por página
        $perPage = (int) $request->get('per_page', 20);

        // Regras paginadas (com alvos)
        $rules = SalesDiscountRuleRepository::getPaginationRules($perPage);

        // Transforma cada item da paginação
        $rules->through(
            fn(SalesDiscountRule $rule) => (new SalesRulesResource($rule))->transformData()
        );

        return response()->json(
            $this->paginatedResponse($rules)
        );

    }

    /**
     * Cria uma nova regra de desconto/cupom
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request): JsonResponse
    {

        $data = $this->validateData($request);

        $ruleData = $this->prepareData($data);

        $rule = SalesDiscountRuleRepository::updateOrCreate(
            id: null,
            values: $ruleData
        );

        // Sincroniza os alvos (somente regras de catálogo)
        SalesDiscountRuleTargetRepository::syncForRule(
            ruleId: (int) $rule->rule_id,
            targets: $rule->rule_type === 'catalog' ? ($data['targets'] ?? []) : []
        );

        $this->forgetCache();

        return response()->json(
            new SalesRulesResource($rule->load('targets')),
            201
        );

    }

    /**
     * Retorna uma regra de desconto/cupom específica
     * @param int $salesrule
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(int $salesrule): JsonResponse
    {

        $rule = SalesDiscountRuleRepository::getRuleById($salesrule);

        if (!$rule) {
            return response()->json(
                $this->error("Regra de desconto não encontrada com o ID {$salesrule}."),
                404
            );
        }

        return response()->json(
            new SalesRulesResource($rule)
        );

    }

    /**
     * Atualiza uma regra de desconto/cupom
     * @param \Illuminate\Http\Request $request
     * @param int $salesrule
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, int $salesrule): JsonResponse
    {

        $rule = SalesDiscountRuleRepository::getRuleById($salesrule);

        if (!$rule) {
            return response()->json(
                $this->error("Regra de desconto não encontrada com o ID {$salesrule}."),
                404
            );
        }

        $data = $this->validateData($request, partial: true, ignoreId: (int) $rule->rule_id);

        // Mantém os dados atuais dos campos não enviados
        $current = $rule->only([
            'rule_type', 'code', 'label', 'is_active', 'apply_to', 'discount_type',
            'discount_value', 'payment_method', 'min_subtotal', 'max_subtotal',
            'max_usage', 'starts_at', 'ends_at', 'priority',
        ]);

        $ruleData = $this->prepareData(array_merge($current, $data), ignoreRuleId: (int) $rule->rule_id);

        $rule = SalesDiscountRuleRepository::updateOrCreate(
            id: (int) $rule->rule_id,
            values: $ruleData
        );

        // Sincroniza os alvos quando enviados ou quando a regra deixou de ser de catálogo
        if (array_key_exists('targets', $data) || $rule->rule_type !== 'catalog') {
            SalesDiscountRuleTargetRepository::syncForRule(
                ruleId: (int) $rule->rule_id,
                targets: $rule->rule_type === 'catalog' ? ($data['targets'] ?? []) : []
            );
        }

        $this->forgetCache();

        return response()->json(
            new SalesRulesResource($rule->load('targets'))
        );

    }

    /**
     * Remove uma regra de desconto/cupom
     * @param int $salesrule
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(int $salesrule): JsonResponse
    {

        $rule = SalesDiscountRuleRepository::getRuleById($salesrule);

        if (!$rule) {
            return response()->json(
                $this->error("Regra de desconto não encontrada com o ID {$salesrule}."),
                404
            );
        }

        SalesDiscountRuleRepository::delete((int) $rule->rule_id);

        $this->forgetCache();

        return response()->json(
            $this->response(['rule_id' => (int) $rule->rule_id])
        );

    }

    /**
     * Valida os dados recebidos pela API
     * @param \Illuminate\Http\Request $request
     * @param bool $partial Atualização parcial (PATCH)
     * @param int|null $ignoreId Regra que está sendo atualizada (ignora na unicidade)
     * @return array
     */
    private function validateData(Request $request, bool $partial = false, ?int $ignoreId = null): array
    {

        return $request->validate([
            'rule_type' => 'sometimes|in:coupon,payment,catalog',
            'code' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('sales_discount_rule', 'code')->ignore($ignoreId, 'rule_id'),
            ],
            'label' => ($partial ? 'sometimes|' : '') . 'required|string|max:255',
            'is_active' => 'sometimes|boolean',
            'discount_type' => ($partial ? 'sometimes|' : '') . 'required|in:percent,fixed',
            'discount_value' => ($partial ? 'sometimes|' : '') . 'required|numeric|min:0',
            'payment_method' => 'nullable|string|max:145',
            'min_subtotal' => 'nullable|numeric|min:0',
            'max_subtotal' => 'nullable|numeric|min:0',
            'max_usage' => 'sometimes|integer|min:0',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'priority' => 'sometimes|integer|min:0',
            'targets' => 'sometimes|array',
            'targets.*.target_type' => 'required_with:targets|in:category,attribute_set',
            'targets.*.entity_id' => 'required_with:targets|integer|min:1',
            'targets.*.include_children' => 'sometimes|boolean',
        ]);

    }

    /**
     * Prepara os dados para persistência (contexto e código derivados)
     * @param array $data
     * @param int|null $ignoreRuleId Regra que está sendo editada (não conta como duplicidade)
     * @return array
     * @throws \Illuminate\Validation\ValidationException
     */
    private function prepareData(array $data, ?int $ignoreRuleId = null): array
    {

        // Alvos são persistidos na tabela de alvos
        unset($data['targets']);

        $data['rule_type'] ??= 'coupon';

        // Contexto derivado do tipo da regra
        $data['apply_to'] = ($data['rule_type'] === 'catalog') ? 'product' : 'cart';

        // Regras de catálogo não têm cupom: gera um código interno único quando vazio
        if ($data['rule_type'] === 'catalog' && empty($data['code'])) {
            $data['code'] = app(DiscountRuleService::class)->generateCatalogCode(
                label: $data['label'] ?? 'regra',
                ignoreRuleId: $ignoreRuleId
            );
        }

        // Demais regras exigem o código do cupom
        if ($data['rule_type'] !== 'catalog' && empty($data['code'])) {
            throw ValidationException::withMessages([
                'code' => 'O código do cupom é obrigatório.',
            ]);
        }

        return $data;

    }

    /**
     * Invalida o cache das regras de desconto
     * @return void
     */
    private function forgetCache(): void
    {
        app(ServiceCache::class)->forgetByTags(['sales_rules']);
    }

}
