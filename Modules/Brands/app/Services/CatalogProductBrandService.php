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
namespace Modules\Brands\Services;

use Idea\Framework\Repository\Catalog\Brand\CatalogProductBrandRepository;
use Idea\Framework\Repository\System\SysUrlRewriteRepository;
use Idea\Framework\Services\SeoPageService;
use Illuminate\Support\Facades\DB;

class CatalogProductBrandService
{

    public static function serviceValidator(array $brandData): array
    {

        return [
            'brand_name' => $brandData['brandName'] ?? null,
            'brand_key' => $brandData['brandKey'] ?? null,
            'brand_url' => $brandData['brandUrl'] ?? null
        ];

    }

    /**
     * Insere/Atualiza uma Marca no sistema.
     * @param $brandData
     * @return array
     */
    public static function saveBrands($brandData): array
    {

        return DB::transaction(function () use ($brandData) {

            $catalogBrand = CatalogProductBrandRepository::getBrandByKey(
                brandKey: $brandData['brandKey']
            );

            if ($catalogBrand) {

                // Atualiza os dados da marca existente (mantém a key atual)
                $catalogBrand = CatalogProductBrandRepository::updateOrCreate(
                    id: (int) $catalogBrand->brand_id,
                    values: [
                        'brand_name' => $brandData['brandName'],
                        'brand_url' => $brandData['brandUrl'] ?? null,
                    ]
                );

            } else {

                // Cria a marca no sistema
                $catalogBrand = CatalogProductBrandRepository::firstOrCreate(
                    attributes: [
                        'brand_key' => $brandData['brandKey'],
                    ],
                    values: self::serviceValidator($brandData)
                );
            }

            // Insere/Atualiza os dados de SEO da marca
            SeoPageService::saveSeoData(
                objectId: $catalogBrand->brand_id,
                object: 'brand',
                seoPageData:  [
                    'object' => 'brand',
                    'object_id' => $catalogBrand->brand_id,
                    'path' => trim($catalogBrand->brand_key),
                    'title' => $catalogBrand->brand_name,
                    'title_source' => 'manual',
                    'description' => '',
                    'description_source' => 'manual',
                    'change_frequency' => 'weekly',
                    'priority' => 0.5,
                    'schema' => '',
                    'focus_keyword' => '',
                    'tags' => '',
                    'robot_index' => 'index',
                    'robot_follow' => 'follow',
                    'canonical_url' => url(trim($catalogBrand->brand_key)),
                ]
            );

            // Salva os dados na SysUrlRewrite
            SysUrlRewriteRepository::saveUrlRewrite([
                'request_path' => $catalogBrand->brand_key,
                'target_path'  => 'brand/' . $catalogBrand->brand_id,
                'target_type'  => 'brand',
                'is_system'    => 1,
            ]);

            return [
                'brandId' => $catalogBrand->brand_id,
                'brandName' => $catalogBrand->brand_name,
                'brandKey' => $catalogBrand->brand_key
            ];

        });

    }

}
