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

use App\Models\EavEntityAttributeOption;
use Idea\Framework\Repository\AbstractRepository;

class EavEntityAttributeOptionRepository extends AbstractRepository
{

    protected static $model = EavEntityAttributeOption::class;

    /**
     * Insere/Atualiza as opções de um Atributo
     * Chave única lógica: entity_attribute_id + option_value
     * @param array $attributeOptionsData
     * @return \App\Models\EavEntityAttributeOption
     */
    public static function saveOrUpdate(array $attributeOptionsData): EavEntityAttributeOption
    {
        // Campos obrigatórios para identificar unicamente a opção
        $entityAttributeId = $attributeOptionsData['entity_attribute_id'] ?? null;
        $optionValue = $attributeOptionsData['option_value'] ?? null;

        if (!$entityAttributeId || !$optionValue) {
            throw new \InvalidArgumentException('entity_attribute_id e option_value são obrigatórios para saveOrUpdate');
        }

        return self::getData()->updateOrCreate(
            attributes: [
                'entity_attribute_id' => $entityAttributeId,
                'option_value' => $optionValue,
            ],
            values: $attributeOptionsData
        );
    }

    public static function sync(
        int   $entityAttributeId,
        array $options
    ): void
    {

        // IDs enviados pelo formulário
        $formIds = collect($options)
            ->pluck('eav_attribute_option_id')
            ->filter()
            ->values();

        // Remove as opções excluídas
        self::getData()
            ->where('entity_attribute_id', '=', $entityAttributeId)
            ->when(
                $formIds->isNotEmpty(),
                fn($query) => $query->whereNotIn(
                    'eav_attribute_option_id',
                    $formIds
                ),
                fn($query) => $query
            )
            ->delete();

        // Atualiza / Insere
        foreach ($options as $option) {
            self::saveOrUpdate($option);
        }

    }

    /**
     * Retorna as opções de um campo SELECT OU MULTI-SELECT em um Array para o Cadastro do Produto
     * @param $entityAttributeId
     * @param $attributeId
     * @return array
     */
    public static function getOptionsArray($entityAttributeId, $attributeId): array
    {

        // Inicializa o array de opcoes
        $optionsData = [];

        $query = self::getData()
            ->where(
                column: 'entity_attribute_id',
                operator: '=',
                value: $entityAttributeId
            )
            ->where(
                column: 'attribute_id',
                operator: '=',
                value: $attributeId
            );

        $attributeValues = $query->get()->toArray();

        foreach ($attributeValues as $attributeValue) {
            $optionsData[$attributeValue['option_value']] = $attributeValue['option_name'];
        }

        return $optionsData;

    }

    /**
     * Retorna as opções de um atributo do tipo "select" ou "select-options"
     * @param $entityAttributeId
     * @param $attributeId
     * @return array
     */
    public static function getAtributeOptions($entityAttributeId, $attributeId): array
    {

        return self::getData()
            ->where(
                column: 'entity_attribute_id',
                operator: '=',
                value: $entityAttributeId
            )
            ->where(
                column: 'attribute_id',
                operator: '=',
                value: $attributeId
            )
            ->orderBy('sort_order')
            ->get([
                'eav_attribute_option_id',
                'option_name',
                'option_value',
                'sort_order',
                'is_default',
            ])
            ->toArray();

    }

    /**
     * Retorna as opções de atributos de um attribute set, agrupadas por attribute_id.
     * @param int $attributeSetId
     * @param array $attributeIds
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getOptionsGroupedByAttribute(int $attributeSetId, array $attributeIds): \Illuminate\Database\Eloquent\Collection
    {
        return self::getData()
            ->whereIn('attribute_id', $attributeIds)
            ->where('attribute_set_id', '=', $attributeSetId)
            ->get(['attribute_id', 'option_name', 'option_value'])
            ->groupBy('attribute_id');
    }

    /**
     * Retorna os dados da opção pelo valor passado
     * @param int $entityAttributeId
     * @param int $attributeId
     * @param string $value
     * @return array
     */
    public static function getAtributeOptionValue(
        int $entityAttributeId,
        int $attributeId,
        string $value
    ): array
    {

        $option = self::getData()
            ->where(
                column: 'entity_attribute_id',
                operator: '=',
                value: $entityAttributeId
            )
            ->where(
                column: 'attribute_id',
                operator: '=',
                value: $attributeId
            )
            ->where(
                column: 'option_value',
                operator: '=',
                value: $value
            )
            ->first([
                'eav_attribute_option_id',
                'option_name',
                'option_value',
                'sort_order',
                'is_default',
            ]);

        return $option ? $option->toArray() : [];

    }

    /**
     * Exclui as opções de um atributo se houver
     * @param int $entityAttributeId
     * @param int $attributeId
     * @return void
     */
    public static function deleteAttributeOptions(
        int $attributeSetId,
        int $attributeId,
        int $entityAttributeId,
    ): void
    {

        $attributeOptions = self::getData()
            ->where(
                column: 'attribute_set_id',
                operator: '=',
                value: $attributeSetId
            )
            ->where(
                column: 'attribute_id',
                operator: '=',
                value: $attributeId
            )
            ->where(
                column: 'entity_attribute_id',
                operator: '=',
                value: $entityAttributeId
            );

        if ($attributeOptions->exists())
            $attributeOptions->delete();

    }

}
