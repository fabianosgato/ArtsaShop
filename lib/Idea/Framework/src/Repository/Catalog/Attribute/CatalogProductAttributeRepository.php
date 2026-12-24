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

namespace Idea\Framework\Repository\Catalog\Attribute;

use App\Models\CatalogProductAttribute;
use Idea\Framework\Repository\AbstractRepository;
use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Idea\Framework\Repository\Eav\EavAttributeSetRepository;
use Idea\Framework\Repository\Eav\EavAttributesRepository;
use Idea\Framework\Repository\Eav\EavEntityAttributeOptionRepository;
use Idea\Framework\Repository\Eav\EavEntityAttributeRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CatalogProductAttributeRepository extends AbstractRepository
{

    protected static $model = CatalogProductAttribute::class;

    protected static function getIdByName(array $items, string $name): ?array
    {
        foreach ($items as $item) {
            if ($item['name'] === $name) {
                return $item;
            }
        }
        return null;
    }

    /**
     * Atualiza/Insere os atributos de um produto
     * @param int $productId
     * @param int $attributeSetId
     * @param string $attributeCode
     * @param string $value
     * @return void
     */
    public static function updateAttributes(int $productId, int $attributeSetId, string $attributeCode, string $value): void
    {

        // Retorna os dados do atributo
        $eavAttribute = EavAttributesRepository::getAttributeByCode($attributeCode);

        if ($eavAttribute) {

            // Retorna as opções do atributo cadastrado
            $eavEntityAttributeOption = EavEntityAttributeRepository::getAttributeValues(
                attributeId: $eavAttribute->attribute_id,
                attributeSetId: $attributeSetId
            );

            if ($eavEntityAttributeOption) {

                $serializedValue = [];

                if ($eavEntityAttributeOption['values'] != '') {

                    // Decodifica as opções do atributo
                    $attributeValues = json_decode($eavEntityAttributeOption['values'], true);

                    // Valida se o valor é um array
                    if ($attributeValues != null) {
                        if (count($attributeValues) > 0) {
                            // Retorna o valor do atributo
                            $serializedValue = self::getIdByName($attributeValues, $value);
                        }
                    }

                }

                // Retorna o valor atual do atributo no produto
                $attributeValue = self::loadModel()::query()
                    ->where(
                        column: 'catalog_product_attributes.attribute_id',
                        operator: '=',
                        value: $eavAttribute->attribute_id
                    )
                    ->where(
                        column: 'catalog_product_attributes.product_id',
                        operator: '=',
                        value: $productId
                    );

                if ($attributeValue->exists()) {
                    // Atualiza o valor do atributo já existente
                    self::loadModel()::query()->where(['relacional_id' => $attributeValue->first()->relacional_id])
                        ->update([
                            'attribute_code' => $attributeCode,
                            'value' => $value,
                            'serialized_value' => json_encode($serializedValue)
                        ]);
                } else {
                    // Cria o novo atributo do produto
                    self::create(
                        attributes: [
                            'product_id' => $productId,
                            'attribute_code' => $attributeCode,
                            'value' => $value,
                            'serialized_value' => json_encode($serializedValue),
                            'attribute_set_id' => $attributeSetId,
                            'attribute_id' => $eavAttribute->attribute_id,
                        ]
                    );

                }

            }

        }

    }

    /**
     * Retorna os dados para o formulario de cadastro do produto
     * @param int $productId
     * @param int $attributeId
     * @return string
     */
    public static function getAttributeFormValue(int $productId, int $attributeId): string
    {

        // Inicializa a query
        $query = self::loadModel()::query();

        $query->addSelect([
            'eav_attributes.attribute_code',
            'catalog_product_attributes.relacional_id',
            'catalog_product_attributes.value'
        ]);

        // Join na tabela de EavAttributes
        $query->join(
            table: 'eav_attributes',
            first: 'eav_attributes.attribute_id',
            operator: '=',
            second: 'catalog_product_attributes.attribute_id'
        );

        $query->where(
            column: 'catalog_product_attributes.product_id',
            operator: '=',
            value: $productId
        );

        $query->where(
            column: 'eav_attributes.attribute_id',
            operator: '=',
            value: $attributeId
        );

        if ($query->exists()) {

            $attributeValues = $query->first();

            if ($attributeValues) {
                $attribute = $attributeValues->toArray();

                return "{$attribute['value']}";

            }

        }

        return '';

    }

    /**
     * Retorna o valor de um atributo
     * @param int $productId
     * @param string $attributeCode
     * @return Builder
     */
    public static function getAttributeValue(int $productId, string $attributeCode): Builder
    {

        // Inicializa a Query
        $query = self::loadModel()::query();

        $query->addSelect([
            'eav_attributes.attribute_id',
            'eav_attributes.attribute_code',
            'eav_attributes.attribute_label',
            'catalog_product_attributes.value',
        ]);

        $query->join(
            table: 'eav_attributes',
            first: 'eav_attributes.attribute_id',
            operator: '=',
            second: 'catalog_product_attributes.attribute_id'
        );

        // Seleciona o atributo pelo Produto
        $query->where(
            column: 'catalog_product_attributes.product_id',
            operator: '=',
            value: $productId
        );

        // Seleciona o atributo pelo código
        $query->where(
            column: 'eav_attributes.attribute_code',
            operator: '=',
            value: $attributeCode
        );

        return $query;

    }

    /**
     * Atualiza/Insere múltiplos atributos dum produto em batch (elimina N+1)
     *
     * As validações de produto e attribute set são feitas pelos repositórios
     * responsáveis (CatalogProductsRepository e EavAttributeSetRepository),
     * nunca por consultas diretas ao model. Regra documentada em
     * Docs/refatoracao-repositorios.md.
     *
     * @param int $productId
     * @param int $attributeSetId
     * @param array $attributes
     * @return void
     * @throws \Throwable
     */
    public static function updateAttributesBatch(int $productId, int $attributeSetId, array $attributes): void
    {
        if (empty($attributes)) {
            return;
        }

        // Valida produto pelo repositório responsável (não consultar o model diretamente)
        $product = app(CatalogProductsRepository::class)->getProductById($productId);
        if (!$product) {
            Log::warning('updateAttributesBatch: Product not found', ['product_id' => $productId]);
            return;
        }

        // Valida attribute set pelo repositório responsável (não consultar o model diretamente)
        $attributeSet = app(EavAttributeSetRepository::class)->getAttributeSet($attributeSetId);

        if (empty($attributeSet)) {
            Log::warning('updateAttributesBatch: Attribute set not found', ['attribute_set_id' => $attributeSetId]);
            return;
        }

        try {
            DB::transaction(function () use ($productId, $attributeSetId, $attributes) {
                // 1. Buscar todos os atributos EAV pelos códigos (1 query)
                $attributeCodes = array_column($attributes, 'code');

                $eavAttributes = EavAttributesRepository::getAttributesByCodes(
                    attributeCodes: $attributeCodes
                );

                if ($eavAttributes->isEmpty()) {
                    return;
                }

                $attributeIds = $eavAttributes->pluck('attribute_id')->all();

                // 2. Buscar configurações dos atributos no attribute set (1 query)
                $entityAttributes = EavEntityAttributeRepository::getEntityAttributesBySet(
                    attributeSetId: $attributeSetId,
                    attributeIds: $attributeIds
                );

                // 3. Buscar opções de select/multiselect se houver (1 query)
                $optionsByAttrId = [];
                $selectAttrIds = $entityAttributes
                    ->filter(fn($ea) => in_array($ea->frontend_input, ['select', 'multiselect']))
                    ->pluck('attribute_id')
                    ->all();

                if (!empty($selectAttrIds)) {
                    $options = EavEntityAttributeOptionRepository::getOptionsGroupedByAttribute(
                        attributeSetId: $attributeSetId,
                        attributeIds: $selectAttrIds
                    );

                    foreach ($options as $attrId => $opts) {
                        $optionsByAttrId[$attrId] = $opts->mapWithKeys(fn($o) => [$o->option_name => $o->option_value])->all();
                    }
                }

                // 4. Buscar valores atuais do produto (1 query)
                $existingAttrs = self::loadModel()::query()
                    ->where('product_id', '=', $productId)
                    ->whereIn('attribute_id', $attributeIds)
                    ->get(['relacional_id', 'attribute_id', 'attribute_code', 'value', 'serialized_value'])
                    ->keyBy('attribute_id');

                // 5. Preparar dados para upsert
                $upsertData = [];

                foreach ($attributes as $attr) {
                    $code = $attr['code'] ?? null;
                    $value = $attr['value'] ?? null;

                    if (!$code) {
                        Log::warning('updateAttributesBatch: Missing attribute code', ['attr' => $attr]);
                        continue;
                    }

                    $eavAttr = $eavAttributes->get($code);
                    if (!$eavAttr) {
                        Log::debug('updateAttributesBatch: Attribute not found in system', ['code' => $code]);
                        continue; // Atributo não existe no sistema
                    }

                    $attrId = $eavAttr->attribute_id;
                    $entityAttr = $entityAttributes->get($attrId);
                    if (!$entityAttr) {
                        Log::debug('updateAttributesBatch: Attribute not in attribute set', ['code' => $code, 'attribute_set_id' => $attributeSetId]);
                        continue; // Atributo não pertence a este attribute set
                    }

                    $serializedValue = [];

                    // Processar valor para select/multiselect
                    if (isset($optionsByAttrId[$attrId]) && $value !== null) {
                        $attrOptions = $optionsByAttrId[$attrId];
                        if (is_array($value)) {
                            foreach ($value as $val) {
                                if (isset($attrOptions[$val])) {
                                    $serializedValue[] = $attrOptions[$val];
                                }
                            }
                        } elseif (isset($attrOptions[$value])) {
                            $serializedValue[] = $attrOptions[$value];
                        }
                    }

                    // Serializar o valor caso seja um array
                    $storedValue = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;

                    $existing = $existingAttrs->get($attrId);

                    // Sempre inclua relacional_id (nulo para novos registros, ID existente para atualizações)
                    // Isso garante que todas as linhas tenham colunas idênticas para upsert no MySQL
                    $row = [
                        'relacional_id' => $existing?->relacional_id ?? null,
                        'product_id' => $productId,
                        'attribute_set_id' => $attributeSetId,
                        'attribute_id' => $attrId,
                        'attribute_code' => $code,
                        'value' => $storedValue,
                        'serialized_value' => json_encode($serializedValue, JSON_UNESCAPED_UNICODE),
                    ];

                    $upsertData[] = $row;
                }

                // 6. Bulk upsert (MySQL: INSERT ... ON DUPLICATE KEY UPDATE)
                if (!empty($upsertData)) {
                    DB::table('catalog_product_attributes')->upsert(
                        $upsertData,
                        ['relacional_id'], // PK
                        ['attribute_set_id', 'attribute_id', 'product_id', 'attribute_code', 'value', 'serialized_value']
                    );

                    Log::info('updateAttributesBatch: Attributes upserted', [
                        'product_id' => $productId,
                        'attribute_set_id' => $attributeSetId,
                        'count' => count($upsertData),
                    ]);
                }
            });
        } catch (\Throwable $e) {
            Log::error('updateAttributesBatch: Falha ao realizar upsert de atributos', [
                'product_id' => $productId,
                'attribute_set_id' => $attributeSetId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Exclui os atributos EAV de um produto.
     * @param int $productId
     * @return void
     */
    public static function deleteByProductId(int $productId): void
    {
        self::loadModel()::query()
            ->where('product_id', '=', $productId)
            ->delete();
    }

    /**
     * Retorna os atributos de um produto
     * @param int $productId
     * @return Builder
     */
    public static function getAttributes(int $productId): Builder
    {

        // Inicializa a Query
        $query = self::loadModel()::query();

        $query->addSelect([
            'eav_attributes.attribute_id',
            'eav_attributes.attribute_code',
            'eav_attributes.attribute_label',
            'catalog_product_attributes.value',
        ]);

        $query->join(
            table: 'eav_attributes',
            first: 'eav_attributes.attribute_id',
            operator: '=',
            second: 'catalog_product_attributes.attribute_id'
        );

        $query->where('catalog_product_attributes.product_id', '=', $productId);

        $query->orderBy('eav_attributes.attribute_id');

        return $query;

    }

}
