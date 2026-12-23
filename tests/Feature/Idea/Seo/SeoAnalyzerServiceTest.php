<?php

namespace Tests\Feature\Idea\Seo;

use Idea\Framework\Seo\Analysis\SeoAnalyzerService;
use Tests\TestCase;

class SeoAnalyzerServiceTest extends TestCase
{

    private function analyzer(): SeoAnalyzerService
    {
        return app(SeoAnalyzerService::class);
    }

    public function test_perfect_data_scores_100(): void
    {
        $result = $this->analyzer()->analyze([
            'title' => 'Camiseta Azul de Algodão',
            'description' => str_pad('Camiseta azul confortável. ', 130, 'x'),
            'url' => 'https://loja.com/camiseta-azul',
            'focus_keyword' => 'camiseta azul',
            'content' => 'A camiseta azul é ideal para o dia a dia.',
            'no_index' => false,
            'has_image' => true,
        ]);

        $this->assertSame(100, $result['score']);
        $this->assertNotEmpty($result['checks']);
        $this->assertNotEmpty($result['analyzed_at']);
    }

    public function test_empty_data_has_low_score_and_errors(): void
    {
        $result = $this->analyzer()->analyze([]);

        $this->assertLessThan(50, $result['score']);

        $statuses = array_column($result['checks'], 'status');

        $this->assertContains('error', $statuses);
    }

    public function test_missing_keyword_in_title_is_a_warning(): void
    {
        $result = $this->analyzer()->analyze([
            'title' => 'Título sem a chave',
            'description' => str_pad('Descrição válida. ', 130, 'x'),
            'url' => 'https://loja.com/produto',
            'focus_keyword' => 'camiseta azul',
            'no_index' => false,
            'has_image' => true,
        ]);

        $check = collect($result['checks'])->firstWhere('label', 'Palavra-chave no título');

        $this->assertSame('warning', $check['status']);
    }

    public function test_noindex_and_missing_image_reduce_score(): void
    {
        $base = [
            'title' => 'Camiseta azul',
            'description' => str_pad('camiseta azul. ', 130, 'x'),
            'url' => 'https://loja.com/camiseta-azul',
            'focus_keyword' => 'camiseta azul',
        ];

        $good = $this->analyzer()->analyze($base + ['no_index' => false, 'has_image' => true]);
        $bad = $this->analyzer()->analyze($base + ['no_index' => true, 'has_image' => false]);

        $this->assertGreaterThan($bad['score'], $good['score']);
    }


    public function test_short_sentences_have_good_readability(): void
    {
        $content = '<h2>Subtítulo</h2>' . str_repeat('<p>Esta é uma frase curta sobre o produto.</p>', 40);

        $result = $this->analyzer()->analyzeReadability($content);

        // 1 parágrafo único longo desconta, mas média de frases e subtítulos passam
        $this->assertGreaterThanOrEqual(80, $result['score']);
    }

    public function test_long_sentences_reduce_readability(): void
    {
        $longSentence = implode(' ', array_fill(0, 60, 'palavra'));

        $result = $this->analyzer()->analyzeReadability('<p>' . $longSentence . '.</p>');

        $check = collect($result['checks'])->firstWhere('label', 'Frases curtas (média de até 20 palavras)');

        $this->assertSame('warning', $check['status']);
    }

}
