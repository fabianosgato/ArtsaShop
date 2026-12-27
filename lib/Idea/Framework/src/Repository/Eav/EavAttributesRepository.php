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

namespace Idea\Framework\Repository\Eav;

use App\Models\EavAttribute;
use Idea\Framework\Repository\AbstractRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class EavAttributesRepository extends AbstractRepository
{

    protected static $model = EavAttribute::class;

    public static function getData(): Builder
    {

        $query = self::loadModel()->query();

        $query->select([
            'eav_attributes.attribute_id',
            'eav_entity_attribute.entity_attribute_id',
            'eav_entity_attribute.attribute_set_id',

            'eav_attributes.attribute_code',
            'eav_attributes.attribute_label',
            'eav_attributes.note',
            'eav_attributes.is_system',
            'eav_attributes.is_global',
            'eav_attributes.is_filterable',

            'eav_entity_attribute.frontend_input',
            'eav_entity_attribute.sort_order',
            'eav_entity_attribute.is_visible',
            'eav_entity_attribute.is_searchable',
            'eav_entity_attribute.is_required',
            'eav_entity_attribute.is_configurable',
            'eav_entity_attribute.default_value',
            'eav_entity_attribute.values'
        ])
        ->join(
            table: 'eav_entity_attribute',
            first: 'eav_entity_attribute.attribute_id',
            operator: '=',
            second: 'eav_attributes.attribute_id'
        );

        return $query;

    }

    /**
     * Insere/Atualiza um atributo no sistema
     * @param array $attributeData
     * @return \App\Models\EavAttribute|null
     */
    public static function saveOrUpdate(array $attributeData): ?EavAttribute
    {

        // Cria ou atualiza pelo attribute_code (dados vindos do form/API)
        return self::loadModel()::query()->updateOrCreate(
            attributes: [
                'attribute_code' => $attributeData['attribute_code'],
            ],
            values: [
                'attribute_label' => $attributeData['attribute_label'],
                'slug_key' => Str::slug($attributeData['attribute_label']),
                'note' => $attributeData['note'] ?? '',
                'is_system' => (bool) ($attributeData['is_system'] ?? false),
                'is_global' => (bool) ($attributeData['is_global'] ?? false),
                'is_filterable' => (bool) ($attributeData['is_filterable'] ?? false),
            ]
        );

    }

    /**
     * Salva a relacao do atributo com o seu respectivo grupo de atributos.
     * @param array $attributeData
     * @return false|\Illuminate\Database\Eloquent\Model
     */
    public static function saveEavEntityAttribute(array $attributeData): \Illuminate\Database\Eloquent\Model|false
    {

        $eavEntityAttribute = EavEntityAttributeRepository::saveOrUpdate([
            'attribute_set_id' => $attributeData['attributeSetId'],
            'attribute_id' => $attributeData['attributeId'],
            'frontend_input' => $attributeData['frontendInput'],
            'sort_order' => $attributeData['sortOrder'],
            'is_visible' => $attributeData['isVisible'],
            'is_searchable' => $attributeData['isSearchable'],
            'is_required' => $attributeData['isRequired'],
            'default_value' => $attributeData['defaultValue'],
            'values' => json_encode($attributeData['values']),
        ]);

        if ($eavEntityAttribute) {

            // Valores enviados pela API: [['id' => valor interno, 'name' => nome], ...]
            if (array_key_exists('values', $attributeData)) {

                $defaultValue = !empty($attributeData['defaultValue'])
                    ? json_decode($attributeData['defaultValue'], true)
                    : null;

                $defaultName = is_array($defaultValue) ? ($defaultValue['name'] ?? null) : null;

                $options = [];

                foreach ($attributeData['values'] ?? [] as $index => $option) {

                    $optionName = $option['name'] ?? '';

                    $options[] = [
                        'attribute_set_id' => $attributeData['attributeSetId'],
                        'attribute_id' => $attributeData['attributeId'],
                        'entity_attribute_id' => $eavEntityAttribute->entity_attribute_id,
                        'option_value' => $option['id'] ?? Str::slug($optionName, '_'),
                        'option_name' => $optionName,
                        'sort_order' => ($index + 1) * 10,
                        'is_default' => $defaultName !== null && $defaultName === $optionName,
                    ];

                }

                // Sincroniza (insere, atualiza e remove as opções excluídas)
                EavEntityAttributeOptionRepository::sync(
                    entityAttributeId: $eavEntityAttribute->entity_attribute_id,
                    options: $options
                );

            }

            return $eavEntityAttribute;

        }

        return false;

    }

    /**
     * Retorna os atributos de sistema (is_system = true), com uma linha
     * representativa por attribute_id (um atributo de sistema pode ter
     * várias linhas em eav_entity_attribute).
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getSystemAttributes(): \Illuminate\Database\Eloquent\Collection
    {
        return self::getData()
            ->where('eav_attributes.is_system', true)
            ->get()
            ->unique('attribute_id')
            ->values();
    }

    /**
     * Retorna um atributo pelo código
     * @param $attributeCode
     * @return \App\Models\EavAttribute|null
     */
    public static function getAttributeByCode($attributeCode)
    {
        return EavAttribute::query()
            ->where('attribute_code', '=', $attributeCode)
            ->first();
    }

    /**
     * Retorna atributos pelos códigos informados, indexados por attribute_code.
     * @param array $attributeCodes
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getAttributesByCodes(array $attributeCodes): \Illuminate\Database\Eloquent\Collection
    {
        return self::getData()
            ->whereIn('attribute_code', $attributeCodes)
            ->get(['attribute_id', 'attribute_code'])
            ->keyBy('attribute_code');
    }

    /**
     * Retorna um array com os atributos de um grupo específico
     * @param $attributeSetId
     * @param bool $isVisible
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public static function getAttributesBySetId($attributeSetId, bool $isVisible = true): Builder
    {

        $eavAttribute = self::getData();

        $eavAttribute->where(
            column: 'eav_entity_attribute.attribute_set_id',
            operator: '=',
            value: $attributeSetId
        );

        if ($isVisible)
            $eavAttribute->where(
                column: 'eav_entity_attribute.is_visible',
                operator: '=',
                value: true
            );

        $eavAttribute->orderBy('eav_entity_attribute.sort_order');

        return $eavAttribute;

    }


}
