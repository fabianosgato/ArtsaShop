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

use App\Models\CmsPage;
use Idea\Framework\Repository\AbstractRepository;
use Idea\Framework\Repository\Seo\SeoPageRepository;
use Idea\Framework\Repository\System\SysUrlRewriteRepository;
use Illuminate\Support\Facades\DB;

class CmsPageRepository extends AbstractRepository
{

    protected static $model = CmsPage::class;

    public static function getPage($pageId): ?CmsPage
    {
        // Apenas páginas ativas no site
        return self::getData()
            ->where('is_active', '=', true)
            ->find($pageId);
    }

    /**
     * Exclui definitivamente uma página CMS e suas relações.
     * @param int $pageId
     * @return void
     */
    public static function deletePage(int $pageId): void
    {
        DB::beginTransaction();

        try {
            // 1. URL Rewrites (target_type=cms, target_path=cms/{id})
            app(SysUrlRewriteRepository::class)->deleteByTarget(
                targetType: 'cms',
                targetPath: 'cms/' . $pageId
            );

            // 2. SEO Pages (object=cms, object_id=pageId)
            // As tabelas filhas (meta_tags, images, link_tags) sao limpas via FK CASCADE
            app(SeoPageRepository::class)->deleteByObject(
                object: 'cms',
                objectId: (string) $pageId
            );

            // 3. Por fim, exclui a página CMS
            self::getData()
                ->where('page_id', '=', $pageId)
                ->delete();

            DB::commit();

        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

}