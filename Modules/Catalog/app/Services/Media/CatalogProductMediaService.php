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
namespace Modules\Catalog\Services\Media;

use App\Models\CatalogProduct;
use Idea\Framework\Media\Download\MediaDownloader;
use Idea\Framework\Media\Processing\ImageResizer;
use Idea\Framework\Media\Storage\ImageStorage;
use Idea\Framework\Media\Validation\ImageValidator;
use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Idea\Framework\Repository\Catalog\Media\CatalogProductMediaRepository;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CatalogProductMediaService
{

    /**
     * Retorna as imagens do produto caso existam no storage
     * @param \App\Models\CatalogProduct $catalogProduct
     * @return array
     */
    public static function getProductImages(CatalogProduct $catalogProduct): array
    {

        $productImages = [];

        // Retorna as imagens do produto
        $catalogProductImages = CatalogProductMediaRepository::getProductImages(
            productId: $catalogProduct->product_id
        );

        if ($catalogProductImages) {

            foreach ($catalogProductImages as $catalogProductImage) {

                if (Storage::disk('public')->exists($catalogProductImage->media_file)) {

                    $mediaUrl = str_replace(
                        search: '//storage',
                        replace: '/storage',
                        subject: $catalogProductImage->media_url
                    );

                    CatalogProductMediaRepository::updateProductMedia([
                        'media_id' => $catalogProductImage->media_id,
                        'media_url' => $mediaUrl
                    ]);

                    $productImages[] = [
                        'media_file' => $catalogProductImage->media_file,
                        'media_url' => $mediaUrl,
                    ];

                }

            }

        }

        return $productImages;

    }

    /**
     * Processa e atualiza todos os arquivos de imagem de um produto
     * @param \App\Models\CatalogProduct $catalogProduct
     * @return void
     * @throws \Intervention\Image\Exceptions\InvalidArgumentException
     */
    public static function processAllImages(CatalogProduct $catalogProduct): void
    {

        // Retorna as imagens do produto
        $catalogProductImages = CatalogProductMediaRepository::getProductImages(
            productId: $catalogProduct->product_id
        );

        if ($catalogProductImages) {

            foreach ($catalogProductImages as $idx => $catalogProductImage) {

                // Valida se as images existem no diretório
                if (Storage::disk('public')->exists($catalogProductImage->media_file)) {

                    // Retorna os dados da imagem
                    $mediaFile = Storage::disk('public')->path($catalogProductImage->media_file);

                    // Caminho da Imagem
                    $path = pathinfo($mediaFile);

                    // Valida se a imagem existe no diretório
                    if (ImageValidator::isValid($mediaFile)) {

                        // Resize das imagens
                        $resized = ImageResizer::resize($mediaFile);

                        if (count($resized) > 0) {

                            // Salva as imagens no disco
                            $stored = ImageStorage::save(
                                images: $resized,
                                absoluteTargetDir: $path['dirname'],
                                baseName: "{$catalogProduct->sku}_$idx"
                            );

                            // Salva a imagem no repositório — usa chaves do config
                            app(CatalogProductMediaRepository::class)->updateProductMedia([
                                'media_id' => $catalogProductImage->media_id,
                                'product_id' => $catalogProduct->product_id,
                                'media_type' => 'webp',
                                'media_file' => $stored['product_main']->imageRelativePath ?? $stored['product_listing']->imageRelativePath ?? '',
                                'media_url' => $stored['product_main']->imageUrl ?? $stored['product_listing']->imageUrl ?? '',
                                'sort_order' => $idx
                            ]);

                            // Deverá salvar no produto somente a primeira imagem, porque é a principal
                            if ($idx == 0) {

                                // Salva as imagens na tabela de produtos - usa chaves do config
                                CatalogProductsRepository::updateImageProduct(
                                    $catalogProduct->product_id,
                                    [
                                        'image' => $stored['product_page']->imageUrl ?? '',
                                        'thumbnail' => $stored['product_thumbnail']->imageUrl ?? ''
                                    ]
                                );

                            }

                        }

                    }

                }

            }

        }

    }

    /**
     * Metodo que valida as imagens do produto e realiza os resizes.
     * As imagens antigas só são substituídas quando ao menos uma nova é processada.
     * @param array $images Lista de imagens (URL ou caminho no disco público)
     * @param \App\Models\CatalogProduct $catalogProduct
     * @return void
     * @throws \Intervention\Image\Exceptions\InvalidArgumentException
     */
    public function processImages(array $images, CatalogProduct $catalogProduct): void
    {

        if (empty($images)) {
            return;
        }

        // Diretório criado UMA ÚNICA VEZ
        $targetDir = MediaDownloader::createDispersedPath($catalogProduct->sku);

        if (!$targetDir) {
            Log::warning('Não foi possível criar o diretório de imagens do produto', ['sku' => $catalogProduct->sku]);
            return;
        }

        $processed = [];

        foreach ($images as $idx => $image) {

            // Realiza o download da Imagem
            $originalPath = MediaDownloader::getImageDownloadedPath(
                $image,
                $catalogProduct->sku,
                $idx
            );

            // Imagem inválida: descarta apenas esta e continua
            if (!$originalPath || !ImageValidator::isValid($originalPath)) {

                if ($originalPath && file_exists($originalPath)) {
                    @unlink($originalPath);
                }

                Log::warning('Imagem do produto inválida', ['sku' => $catalogProduct->sku, 'image' => $image]);
                continue;
            }

            // Resize das imagens
            $resized = ImageResizer::resize($originalPath);

            if (count($resized) === 0) {
                continue;
            }

            // Salva as imagens no disco
            $stored = ImageStorage::save(
                images: $resized,
                absoluteTargetDir: $targetDir,
                baseName: "{$catalogProduct->sku}_$idx"
            );

            if (empty($stored)) {
                continue;
            }

            $processed[] = $stored;
        }

        // Nenhuma imagem nova processada: preserva as imagens atuais
        if (empty($processed)) {
            return;
        }

        // Substitui as imagens antigas
        CatalogProductMediaRepository::deleteImagesProduct(
            $catalogProduct->product_id
        );

        foreach ($processed as $position => $stored) {

            // Salva a imagem no repositório — usa chaves do config
            app(CatalogProductMediaRepository::class)->create([
                'product_id' => $catalogProduct->product_id,
                'media_type' => 'webp',
                'media_file' => $stored['product_main']->imageRelativePath ?? $stored['product_listing']->imageRelativePath ?? '',
                'media_url' => $stored['product_main']->imageUrl ?? $stored['product_listing']->imageUrl ?? '',
                'sort_order' => $position,
            ]);

            // Deverá salvar no produto somente a primeira imagem, porque é a principal
            if ($position === 0) {

                // Salva as imagens na tabela de produtos - usa chaves do config
                CatalogProductsRepository::updateImageProduct(
                    $catalogProduct->product_id,
                    [
                        'image' => $stored['product_page']->imageUrl ?? '',
                        'thumbnail' => $stored['product_thumbnail']->imageUrl ?? ''
                    ]
                );

            }

        }

    }

}
