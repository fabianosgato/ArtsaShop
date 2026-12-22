<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeoReindexCommand extends Command
{
    /**
     * Nome e assinatura do comando
     * @var string
     */
    protected $signature = 'seo:reindex
        {--url= : Nova URL base (default: app.url)}
        {--name= : Novo nome do site (default: app.name)}
        {--from=* : Hosts antigos a substituir (default: detecta pelos canonical_url)}
        {--dry-run : Apenas relata o que seria alterado}
        {--force : Executa sem pedir confirmação}';

    /**
     * Descrição do comando
     * @var string
     */
    protected $description = 'Revalida e atualiza os dados de SEO (canonical, URLs e nome do site)';

    /**
     * Fontes de URLs do SEO: tabela => coluna
     * @var array<string, string>
     */
    private const URL_SOURCES = [
        'seo_pages' => 'canonical_url',
        'seo_page_meta_tags' => 'content',
        'seo_link_tags' => 'href',
        'seo_page_images' => 'src',
    ];

    /**
     * Executa o comando
     * @return int
     */
    public function handle(): int
    {
        $baseUrl = rtrim($this->option('url') ?: config('app.url'), '/');
        $siteName = $this->option('name') ?: config('app.name');
        $dryRun = (bool) $this->option('dry-run');

        $this->info("URL base: {$baseUrl}");
        $this->info("Nome do site: {$siteName}");

        // Relatório dos hosts encontrados
        $this->reportHosts();

        // Hosts a substituir (--from ou detectados pelos canonical_url)
        $fromHosts = $this->fromHosts($baseUrl);

        $this->newLine();
        $this->line(
            $fromHosts
                ? 'Hosts a substituir: <fg=yellow>' . implode(', ', $fromHosts) . '</>'
                : 'Nenhum host antigo a substituir.'
        );

        // Contagens do que será alterado
        $canonicalCount = $this->canonicalQuery($baseUrl)->count();

        $siteNameTagIds = $this->siteNameTagIds();
        $siteNameCount = DB::table('seo_page_meta_tags')
            ->whereIn('seo_meta_tag_id', $siteNameTagIds)
            ->where('content', '<>', $siteName)
            ->count();

        $hostCounts = [];
        foreach ($fromHosts as $host) {
            foreach (self::URL_SOURCES as $table => $column) {
                $total = DB::table($table)->where($column, 'like', "%://{$host}%")->count();
                if ($total > 0) {
                    $hostCounts["{$table}.{$column}"] = ($hostCounts["{$table}.{$column}"] ?? 0) + $total;
                }
            }
        }

        $this->newLine();
        $this->line("canonical_url a atualizar: {$canonicalCount}");
        $this->line("og:site_name/author a atualizar: {$siteNameCount}");
        foreach ($hostCounts as $source => $total) {
            $this->line("URLs com host antigo em {$source}: {$total}");
        }

        if ($dryRun) {
            $this->newLine();
            $this->info('[DRY-RUN] Nenhum dado foi alterado.');
            return self::SUCCESS;
        }

        if (!$this->option('force') && !$this->confirm('Deseja aplicar as atualizações de SEO?')) {
            $this->warn('Operação cancelada.');
            return self::SUCCESS;
        }

        // 1. Substitui os hosts antigos nas URLs
        foreach ($fromHosts as $host) {
            foreach (self::URL_SOURCES as $table => $column) {
                DB::statement(
                    "UPDATE {$table} SET {$column} = REPLACE(REPLACE({$column}, ?, ?), ?, ?) WHERE {$column} LIKE ?",
                    ["https://{$host}", $baseUrl, "http://{$host}", $baseUrl, "%://{$host}%"]
                );
            }
        }

        // 2. Regenera os canonical a partir do path
        DB::statement(
            "UPDATE seo_pages
             SET canonical_url = CONCAT(?, '/', TRIM(LEADING '/' FROM path))
             WHERE canonical_url IS NULL OR canonical_url <> CONCAT(?, '/', TRIM(LEADING '/' FROM path))",
            [$baseUrl, $baseUrl]
        );

        // 3. Nome do site nas meta tags
        if (!empty($siteNameTagIds)) {
            DB::table('seo_page_meta_tags')
                ->whereIn('seo_meta_tag_id', $siteNameTagIds)
                ->where('content', '<>', $siteName)
                ->update(['content' => $siteName]);
        }

        $this->newLine();
        $this->info('Dados de SEO atualizados com sucesso.');

        return self::SUCCESS;
    }

    /**
     * Query dos canonicals que diferem do path atual
     * @param string $baseUrl
     * @return \Illuminate\Database\Query\Builder
     */
    private function canonicalQuery(string $baseUrl): \Illuminate\Database\Query\Builder
    {
        return DB::table('seo_pages')->whereRaw(
            "canonical_url IS NULL OR canonical_url <> CONCAT(?, '/', TRIM(LEADING '/' FROM path))",
            [$baseUrl]
        );
    }

    /**
     * Retorna os hosts que serão substituídos
     * @param string $baseUrl
     * @return array<int, string>
     */
    private function fromHosts(string $baseUrl): array
    {
        $hosts = [];

        foreach ((array) $this->option('from') as $value) {
            foreach (explode(',', (string) $value) as $host) {
                $hosts[] = trim($host);
            }
        }

        if (empty(array_filter($hosts))) {
            // Detecta pelos canonical_url (domínios do próprio site)
            $hosts = DB::table('seo_pages')
                ->where('canonical_url', 'like', '%://%')
                ->pluck('canonical_url')
                ->map(fn(string $url) => parse_url($url, PHP_URL_HOST))
                ->filter()
                ->unique()
                ->values()
                ->all();
        }

        $targetHost = parse_url($baseUrl, PHP_URL_HOST);

        return array_values(array_unique(array_filter(
            array_map(fn($host) => preg_replace('~^www\.~', '', (string) $host), $hosts),
            fn($host) => $host !== '' && $host !== $targetHost
        )));
    }

    /**
     * Lista os hosts encontrados em cada fonte de URL
     * @return void
     */
    private function reportHosts(): void
    {
        $this->newLine();
        $this->line('<fg=yellow>Hosts encontrados:</>');

        foreach (self::URL_SOURCES as $table => $column) {
            $rows = DB::select(
                "SELECT SUBSTRING_INDEX(SUBSTRING_INDEX({$column}, '://', -1), '/', 1) AS host, COUNT(*) AS total
                 FROM {$table}
                 WHERE {$column} LIKE '%://%'
                 GROUP BY host
                 ORDER BY total DESC"
            );

            if (empty($rows)) {
                continue;
            }

            $summary = collect($rows)
                ->take(8)
                ->map(fn($row) => "{$row->host} ({$row->total})")
                ->implode(', ');

            $extra = count($rows) > 8 ? ' ... +' . (count($rows) - 8) : '';

            $this->line("  {$table}.{$column}: {$summary}{$extra}");
        }
    }

    /**
     * IDs das meta tags que carregam o nome do site
     * @return array
     */
    private function siteNameTagIds(): array
    {
        return DB::table('seo_meta_tags')
            ->where(function ($query) {
                $query->where('property', '=', 'og:site_name')
                    ->orWhere('name', '=', 'author');
            })
            ->pluck('seo_meta_tag_id')
            ->all();
    }
}
