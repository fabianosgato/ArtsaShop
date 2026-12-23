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
namespace Idea\Framework;

use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;
use Symfony\Component\VarDumper\Dumper\HtmlDumper;

/**
 * Debug sem parar a execução (trace/log/dump).
 */
class IdeaDebug
{

    /**
     * SAPI atual
     * @var string|null
     */
    protected static ?string $_sapi = null;

    /**
     * Retorna a SAPI atual (cli, fpm-fcgi...)
     * @return string
     */
    public static function getSapi(): string
    {
        if (self::$_sapi === null) {
            self::$_sapi = PHP_SAPI;
        }

        return self::$_sapi;
    }

    /**
     * Define a SAPI de saída
     * @param string $sapi
     * @return void
     */
    public static function setSapi(string $sapi): void
    {
        self::$_sapi = $sapi;
    }

    /**
     * Debug sem parar a execução (mesma saída do dd()).
     * Em produção (web, sem debug) não exibe nada, a menos que seja forçado.
     *
     * @param mixed $var
     * @param string|null $label
     * @param bool $echo
     * @param bool $force Exibe mesmo sem modo debug
     * @return string
     */
    public static function dump(mixed $var, ?string $label = null, bool $echo = true, bool $force = false): string
    {

        // Nunca vaza debug em produção (web sem APP_DEBUG)
        if (!$force && self::shouldSilence()) {
            return '';
        }

        $header = self::makeHeader($label);

        // Formatação própria do dd() quando disponível
        if (class_exists(VarCloner::class)) {

            $output = self::render($header) . PHP_EOL . self::render($var);

        } else {

            ob_start();
            var_dump($var);
            $dump = (string) ob_get_clean();

            $dump = preg_replace("/\]\=\>\n(\s+)/m", "] => ", $dump);

            if (self::getSapi() === 'cli') {
                $output = PHP_EOL . $header . PHP_EOL . $dump . PHP_EOL;
            } else {
                $output = '<pre>' . htmlspecialchars($header . PHP_EOL . $dump, ENT_QUOTES | ENT_SUBSTITUTE) . '</pre>';
            }
        }

        if ($echo) {
            echo $output;
        }

        return $output;
    }

    /**
     * Exibe o caminho das últimas chamadas (sem parar a execução)
     *
     * @param int $limit
     * @param bool $echo
     * @return string
     */
    public static function trace(int $limit = 10, bool $echo = true): string
    {

        $frames = collect(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS))
            ->skip(1)
            ->take($limit)
            ->map(fn(array $frame) => sprintf(
                '%s:%s %s%s%s()',
                isset($frame['file']) ? str_replace(base_path() . DIRECTORY_SEPARATOR, '', $frame['file']) : '[internal]',
                $frame['line'] ?? '-',
                $frame['class'] ?? '',
                $frame['type'] ?? '',
                $frame['function'] ?? ''
            ))
            ->values()
            ->all();

        return self::dump($frames, label: 'trace', echo: $echo);
    }

    /**
     * Grava o valor no log do sistema
     *
     * @param mixed $var
     * @param string|null $label
     * @return void
     */
    public static function log(mixed $var, ?string $label = null): void
    {

        if (!function_exists('logger')) {
            return;
        }

        logger()->debug(
            ($label ?? 'IdeaDebug') . ': ' . json_encode($var, JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_UNESCAPED_UNICODE)
        );
    }

    /**
     * Renderiza o valor com o dumper do Symfony (sem imprimir direto)
     *
     * @param mixed $var
     * @return string
     */
    private static function render(mixed $var): string
    {

        $stream = fopen('php://temp', 'r+');

        $dumper = self::getSapi() === 'cli'
            ? new CliDumper($stream)
            : new HtmlDumper($stream);

        $dumper->dump((new VarCloner())->cloneVar($var));

        rewind($stream);
        $output = (string) stream_get_contents($stream);
        fclose($stream);

        return $output;
    }

    /**
     * Monta o cabeçalho com label e localização do chamador
     *
     * @param string|null $label
     * @return string
     */
    private static function makeHeader(?string $label): string
    {

        $caller = collect(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 4))
            ->first(fn(array $frame) => isset($frame['file']) && $frame['file'] !== __FILE__);

        return sprintf(
            '%s [%s:%s]',
            $label !== null && trim($label) !== '' ? trim($label) : 'debug',
            isset($caller['file']) ? str_replace(base_path() . DIRECTORY_SEPARATOR, '', $caller['file']) : '-',
            $caller['line'] ?? '-'
        );
    }

    /**
     * Valida se o debug deve ser silenciado (produção web sem APP_DEBUG)
     *
     * @return bool
     */
    private static function shouldSilence(): bool
    {

        // CLI (artisan/tinker/testes) sempre exibe
        if (self::getSapi() === 'cli') {
            return false;
        }

        return app()->bound('config') && !config('app.debug');
    }

}
