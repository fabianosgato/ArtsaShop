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
namespace Idea\Framework\Seo\Analysis;

use Carbon\Carbon;
use Illuminate\Support\Str;

class SeoAnalyzerService
{

    /**
     * Analisa os dados de SEO e retorna o score + verificações
     * @param array $data ['title','description','url','focus_keyword','content','no_index','has_image']
     * @return array{score:int, checks:array, analyzed_at:string}
     */
    public function analyze(array $data): array
    {

        // Nunca converte arrays/objetos para string
        $text = fn($value): string => is_scalar($value) ? (string) $value : '';

        $title = trim($text($data['title'] ?? ''));
        $description = trim($text($data['description'] ?? ''));
        $url = trim($text($data['url'] ?? ''));
        $focus = trim($text($data['focus_keyword'] ?? ''));
        $content = strip_tags($text($data['content'] ?? ''));
        $noIndex = (bool) ($data['no_index'] ?? false);
        $hasImage = (bool) ($data['has_image'] ?? false);

        $checks = [];
        $earned = 0;
        $possible = 0;

        $add = function (string $label, int $weight, bool $ok, string $status = 'warning', string $message = '') use (&$checks, &$earned, &$possible): void {

            $possible += $weight;

            if ($ok) {
                $earned += $weight;
                $status = 'ok';
                $message = '';
            }

            $checks[] = [
                'label' => $label,
                'status' => $status,
                'message' => $message,
            ];
        };

        // Título
        $add('Título informado', 10, $title !== '', 'error', 'Informe o título SEO.');
        $add('Título até 60 caracteres', 10, mb_strlen($title) <= 60, 'warning', 'Atual: ' . mb_strlen($title) . ' caracteres.');

        // Descrição
        $add('Descrição informada', 10, $description !== '', 'error', 'Informe a descrição SEO.');
        $add('Descrição entre 120 e 160 caracteres', 10, mb_strlen($description) >= 120 && mb_strlen($description) <= 160, 'warning', 'Atual: ' . mb_strlen($description) . ' caracteres.');

        // URL e indexação
        $add('URL canônica definida', 5, $url !== '', 'error', 'Defina a URL canônica.');
        $add('Página indexável', 5, !$noIndex, 'warning', 'A página está como noindex.');

        // Imagem de compartilhamento
        $add('Imagem de compartilhamento', 5, $hasImage, 'warning', 'Cadastre uma imagem OG.');

        // Palavra-chave foco
        if ($focus !== '') {

            $focusLower = mb_strtolower($focus);

            $add('Palavra-chave no título', 10, str_contains(mb_strtolower($title), $focusLower), 'warning', 'Inclua a palavra-chave no título.');
            $add('Palavra-chave na descrição', 10, str_contains(mb_strtolower($description), $focusLower), 'warning', 'Inclua a palavra-chave na descrição.');
            $add('Palavra-chave na URL', 5, str_contains(mb_strtolower($url), Str::slug($focus)), 'warning', 'Inclua a palavra-chave na URL.');

            if ($content !== '') {
                $add('Palavra-chave no conteúdo', 5, str_contains(mb_strtolower($content), $focusLower), 'warning', 'A palavra-chave não aparece no conteúdo.');
            }

        } else {
            $add('Palavra-chave foco definida', 5, false, 'warning', 'Defina uma palavra-chave foco.');
        }

        // Legibilidade do conteúdo
        $readability = $this->analyzeReadability(
            content: $data['content'] ?? null,
            focus: $focus
        );

        return [
            'score' => $possible > 0 ? (int) round(($earned / $possible) * 100) : 0,
            'checks' => $checks,
            'readability_score' => $readability['score'] ?? null,
            'readability_checks' => $readability['checks'] ?? [],
            'analyzed_at' => Carbon::now()->format('Y-m-d H:i:s'),
        ];

    }

    /**
     * Analisa a legibilidade do conteúdo
     * @param string|null $content HTML do conteúdo
     * @param string $focus Palavra-chave foco
     * @return array{score:int, checks:array}
     */
    public function analyzeReadability(mixed $content, string $focus = ''): array
    {

        $html = is_scalar($content) ? (string) $content : '';
        $plain = trim(preg_replace('/\s+/', ' ', strip_tags($html)));
        $words = str_word_count($plain);
        $wordsLower = mb_strtolower($plain);

        // Frases (mínimo 2)
        $sentences = array_values(array_filter(array_map(
            'trim',
            preg_split('/[.!?]+/u', $plain) ?: []
        )));

        $checks = [];
        $earned = 0;
        $possible = 0;

        $add = function (string $label, int $weight, bool $ok, string $message = '') use (&$checks, &$earned, &$possible): void {

            $possible += $weight;

            if ($ok) {
                $earned += $weight;
            }

            $checks[] = [
                'label' => $label,
                'status' => $ok ? 'ok' : 'warning',
                'message' => $ok ? '' : $message,
            ];
        };

        // Texto suficiente
        $add('Conteúdo com pelo menos 150 palavras', 10, $words >= 150, 'Atual: ' . $words . ' palavras.');

        // Média de palavras por frase
        $avgWords = count($sentences) > 0 ? $words / count($sentences) : $words;
        $add('Frases curtas (média de até 20 palavras)', 10, $avgWords <= 20, 'Média atual: ' . round($avgWords, 1) . ' palavras por frase.');

        // Frases muito longas (+20 palavras)
        $longSentences = count(array_filter(
            $sentences,
            fn(string $sentence) => str_word_count($sentence) > 20
        ));

        $longPercent = count($sentences) > 0 ? ($longSentences / count($sentences)) * 100 : 0;
        $add('Poucas frases longas (máx. 25%)', 10, $longPercent <= 25, round($longPercent) . '% das frases têm mais de 20 palavras.');

        // Parágrafos longos
        $paragraphs = array_filter(array_map('trim', preg_split('/\n\s*\n|<\/p>/u', strip_tags($html, '<p>')) ?: []));
        $longParagraph = count(array_filter($paragraphs, fn(string $p) => str_word_count($p) > 120));
        $add('Sem parágrafos muito longos', 5, $longParagraph === 0, 'Existem parágrafos com mais de 120 palavras.');

        // Subtítulos
        $hasHeadings = (bool) preg_match('/<h[2-4][^>]*>/i', $html);
        $add('Conteúdo dividido em subtítulos', 5, $hasHeadings, 'Adicione subtítulos (H2/H3) ao conteúdo.');

        // Densidade da palavra-chave
        if ($focus !== '' && $words > 0) {

            $occurrences = substr_count($wordsLower, mb_strtolower($focus));
            $density = ($occurrences / $words) * 100;

            $add(
                'Densidade da palavra-chave entre 0,5% e 2,5%',
                10,
                $density >= 0.5 && $density <= 2.5,
                'Densidade atual: ' . round($density, 2) . '% (' . $occurrences . ' ocorrência(s)).'
            );
        }

        return [
            'score' => $possible > 0 ? (int) round(($earned / $possible) * 100) : 0,
            'checks' => $checks,
        ];

    }

}
