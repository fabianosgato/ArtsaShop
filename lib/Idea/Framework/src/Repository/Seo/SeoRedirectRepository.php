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

use Illuminate\Support\Facades\DB;

class SeoRedirectRepository
{

    /**
     * Normaliza o caminho (sem barras nas pontas)
     * @param string $path
     * @return string
     */
    public static function normalizePath(string $path): string
    {
        return trim(parse_url($path, PHP_URL_PATH) ?: $path, '/');
    }

    /**
     * Retorna o redirect ativo do caminho
     * @param string $path
     * @return object|null
     */
    public static function findActiveByPath(string $path): ?object
    {
        return DB::table('seo_redirects')
            ->where('from_path', '=', self::normalizePath($path))
            ->where('is_active', '=', true)
            ->first(['redirect_id', 'from_path', 'to_path', 'status_code']);
    }

    /**
     * Registra uma URL 404 (incrementa os acessos)
     * @param string $path
     * @return void
     */
    public static function logNotFound(string $path): void
    {
        $path = self::normalizePath($path);

        if ($path === '') {
            return;
        }

        $updated = DB::table('seo_404_log')
            ->where('path', '=', $path)
            ->update([
                'hits' => DB::raw('hits + 1'),
                'last_seen_at' => now(),
            ]);

        if (!$updated) {
            DB::table('seo_404_log')->insert([
                'path' => $path,
                'hits' => 1,
                'last_seen_at' => now(),
            ]);
        }
    }

}
