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

namespace Idea\Framework\Repository\Cms;

use App\Models\CmsBanner;
use Idea\Framework\Repository\AbstractRepository;
use Idea\Framework\Services\ServiceCache;
use Illuminate\Support\Facades\Storage;

class CmsBannerRepository extends AbstractRepository
{

    protected static $model = CmsBanner::class;

    /**
     * Exclui um banner, o arquivo de imagem e o cache
     * @param int $bannerId
     * @return bool
     */
    public static function deleteBanner(int $bannerId): bool
    {

        $cmsBanner = self::find($bannerId);

        if (!$cmsBanner) {
            return false;
        }

        // Remove a imagem do disco
        if (!empty($cmsBanner->image)) {
            Storage::disk('public')->delete($cmsBanner->image);
        }

        $deleted = (bool) $cmsBanner->delete();

        // Limpa o cache dos banners
        app(ServiceCache::class)->forgetByTags(['homepage']);

        return $deleted;
    }

}
