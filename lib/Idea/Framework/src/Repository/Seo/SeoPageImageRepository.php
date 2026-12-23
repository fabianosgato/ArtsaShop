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

namespace Idea\Framework\Repository\Seo;

use App\Models\SeoPageImage;
use Idea\Framework\Repository\AbstractRepository;
use Illuminate\Database\Eloquent\Collection;

class SeoPageImageRepository extends AbstractRepository
{

    protected static $model = SeoPageImage::class;

    /**
     * Retorna a imagem da página pelo local
     * @param int $seoPageId
     * @param string $location
     * @return \App\Models\SeoPageImage|null
     */
    public static function findByPage(int $seoPageId, string $location): ?SeoPageImage
    {
        return self::getData()
            ->where('seo_page_id', '=', $seoPageId)
            ->where('location', '=', $location)
            ->first();
    }

    /**
     * Retorna as imagens da página
     * @param int $seoPageId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getByPage(int $seoPageId): Collection
    {
        return self::getData()
            ->where('seo_page_id', '=', $seoPageId)
            ->get();
    }

    /**
     * Salva a imagem da página
     * @param int $seoPageId
     * @param string $location
     * @param string $src
     * @param string|null $title
     * @return \App\Models\SeoPageImage
     */
    public static function saveForPage(
        int $seoPageId,
        string $location,
        string $src,
        ?string $title = null
    ): SeoPageImage
    {
        return self::getData()->updateOrCreate(
            attributes: [
                'seo_page_id' => $seoPageId,
                'location' => $location,
            ],
            values: [
                'src' => $src,
                'title' => $title,
            ]
        );
    }

    /**
     * Exclui a imagem da página
     * @param int $seoPageId
     * @param string $location
     * @return int
     */
    public static function deleteForPage(int $seoPageId, string $location): int
    {
        return self::getData()
            ->where('seo_page_id', '=', $seoPageId)
            ->where('location', '=', $location)
            ->delete();
    }

}
