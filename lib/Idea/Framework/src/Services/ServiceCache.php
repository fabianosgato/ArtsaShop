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

namespace Idea\Framework\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

class ServiceCache
{

    /**
     * Valida se o driver de cache atual suporta tags
     * @return bool
     */
    public function supportsTags(): bool
    {
        return in_array(
            config('cache.default'),
            ['redis', 'memcached', 'array', 'dynamodb'],
            true
        );
    }

    /**
     * Valida se as tags estão listadas no sistema
     * @param $tags
     * @return array
     */
    private function checkTags($tags): array
    {
        // Só valida tags se o driver suportar tags
        if ($this->supportsTags()) {
            $invalidTags = array_diff(
                $tags,
                array_keys(config('idea.cache.types'))
            );

            if (!empty($invalidTags)) {
                throw new InvalidArgumentException(
                    "Tag `$invalidTags[0]` informada não consta na configuração"
                );
            }
        }

        return $tags;
    }

    /**
     * Retorna o tempo de expiração padrão do sistema
     * @return int
     */
    public function defaultExpireIn(): int
    {
        // Lê direto do config (evita recursão com SysConfigRepository -> ServiceCache)
        return intval(config('idea.cache.config.expire_in') ?? 3600);
    }

    /**
     * Retorna o tempo de expiração de um cache
     * @param array $tags
     * @return int
     */
    public function getCacheExpireIn(array $tags): int
    {
        // Retorna a configuração padrão
        $expireIn = $this->defaultExpireIn();

        // Retorna os tipos de cache
        $cacheTypes = config('idea.cache.types');

        foreach ($cacheTypes as $key => $cacheType) {

            // Ignora configurações que não participam deste cache
            if (!in_array($key, $tags)) {
                continue;
            }

            // Quando o valor de expire_in for zero, o cache é eterno
            if ($cacheType['expire_in'] == 0) {
                return 0;
            }

            // Utiliza o maior TTL entre as tags
            if ($expireIn < $cacheType['expire_in']) {
                $expireIn = $cacheType['expire_in'];
            }
        }

        return $expireIn;
    }

    /**
     * Cria caches no sistema
     * @param string $cacheKey
     * @param array $tags
     * @param \Closure $closure
     * @return mixed
     */
    public function remember(
        string  $cacheKey,
        array   $tags,
        Closure $closure
    ): mixed
    {
        // Valida as tags configuradas no sistema
        $tags = $this->checkTags($tags);

        // TTL definido pelas tags informadas (ou padrão)
        $ttl = !empty($tags) ? $this->getCacheExpireIn($tags) : $this->defaultExpireIn();

        // COM tags (e driver compatível) -> usa Cache::tags()
        if (!empty($tags) && $this->supportsTags()) {

            if ($ttl == 0) {
                return Cache::tags($tags)->rememberForever($cacheKey, $closure);
            }

            return Cache::tags($tags)->remember($cacheKey, $ttl, $closure);
        }

        // SEM tags (ou driver sem suporte a tags) -> usa Cache::remember()
        if ($ttl == 0) {
            return Cache::rememberForever($cacheKey, $closure);
        }

        return Cache::remember($cacheKey, $ttl, $closure);
    }

    /**
     * Limpa o cache de tags
     * @param array $tags
     * @return \Idea\Framework\Services\ServiceCache
     */
    public function forgetByTags(array $tags): static
    {

        // Valida as tags configuradas no sistema
        $tags = $this->checkTags($tags);

        // Driver sem suporte a tags: não há como limpar por grupo
        if (!$this->supportsTags()) {
            return $this;
        }

        // Realiza o flush do cache
        Cache::tags($tags)->flush();

        return $this;

    }

    /**
     * Limpa o cache de uma Key
     * @param string $key
     * @return \Idea\Framework\Services\ServiceCache
     */
    public function forgetByKey(string $key): static
    {
        // Realiza o flush do cache
        Cache::forget($key);

        return $this;
    }

    /**
     * Limpa o cache uma lista de keys
     * @param array $keys
     * @return \Idea\Framework\Services\ServiceCache
     */
    public function forgetByKeyList(array $keys): static
    {
        foreach ($keys as $key) {
            // Realiza o flush do cache
            Cache::forget($key);

        }

        return $this;

    }

}
