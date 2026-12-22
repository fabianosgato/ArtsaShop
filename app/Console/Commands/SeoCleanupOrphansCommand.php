<?php

namespace App\Console\Commands;

use App\Models\SeoPage;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SeoCleanupOrphansCommand extends Command
{
    /**
     * Nome e assinatura do comando
     * @var string
     */
    protected $signature = 'seo:cleanup-orphans
        {--dry-run : Apenas lista os registros órfãos}
        {--force : Executa sem pedir confirmação}';

    /**
     * Descrição do comando
     * @var string
     */
    protected $description = 'Revalida os registros de SEO e exclui os órfãos (object_id sem entidade correspondente)';

    /**
     * Entidades validadas por tipo de objeto do SEO
     * @var array<string, array{table: string, key: string}>
     */
    private const ENTITIES = [
        'category' => ['table' => 'catalog_category_entity', 'key' => 'entity_id'],
        'product' => ['table' => 'catalog_product', 'key' => 'product_id'],
        'brand' => ['table' => 'catalog_product_brands', 'key' => 'brand_id'],
        'cms' => ['table' => 'cms_page', 'key' => 'page_id'],
        'store' => ['table' => 'sys_store', 'key' => 'store_id'],
    ];

    /**
     * Executa o comando
     * @return int
     */
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (!$dryRun && !$this->option('force') && !$this->confirm('Deseja excluir os registros de SEO órfãos?')) {
            $this->warn('Operação cancelada.');
            return self::SUCCESS;
        }

        $totalOrphans = 0;

        foreach (self::ENTITIES as $object => $entity) {

            $orphans = $this->orphanIds($object, $entity['table'], $entity['key']);

            $totalOrphans += $orphans->count();

            $this->report($object, $orphans);

            // Exclui em lotes (as tabelas filhas são limpas por FK CASCADE)
            if (!$dryRun) {
                $orphans->chunk(500)->each(
                    fn(Collection $ids) => SeoPage::query()
                        ->whereIn('seo_page_id', $ids)
                        ->delete()
                );
            }

        }

        // Tipos que não representam uma entidade do banco (ex.: páginas estáticas)
        $notValidated = SeoPage::query()
            ->whereNotIn('object', array_keys(self::ENTITIES))
            ->selectRaw('object, count(*) as total')
            ->groupBy('object')
            ->get();

        foreach ($notValidated as $row) {
            $this->line("  <fg=gray>{$row->object}: {$row->total} (não validado)</>");
        }

        $this->newLine();
        $this->info(
            ($dryRun ? '[DRY-RUN] ' : '') . "Total de registros órfãos: {$totalOrphans}"
        );

        return self::SUCCESS;
    }

    /**
     * Retorna os IDs dos registros de SEO sem a entidade correspondente
     * @param string $object
     * @param string $table
     * @param string $key
     * @return \Illuminate\Support\Collection
     */
    private function orphanIds(string $object, string $table, string $key): Collection
    {
        return SeoPage::query()
            ->where('object', '=', $object)
            ->whereNotIn(
                'object_id',
                // CAST para comparar string x string (evita match numérico)
                DB::table($table)->selectRaw("CAST({$key} AS CHAR)")
            )
            ->pluck('seo_page_id');
    }

    /**
     * Exibe o resultado de um tipo de objeto
     * @param string $object
     * @param \Illuminate\Support\Collection $orphans
     * @return void
     */
    private function report(string $object, Collection $orphans): void
    {
        if ($orphans->isEmpty()) {
            return;
        }

        $this->newLine();
        $this->line("<fg=yellow>{$object}</>: {$orphans->count()} órfão(s)");

        $sample = SeoPage::query()
            ->whereIn('seo_page_id', $orphans->take(5))
            ->get(['seo_page_id', 'object_id', 'path']);

        $this->table(
            ['seo_page_id', 'object_id', 'path'],
            $sample->map(fn(SeoPage $page) => [
                'seo_page_id' => $page->seo_page_id,
                'object_id' => $page->object_id,
                'path' => $page->path,
            ])->toArray()
        );

        if ($orphans->count() > 5) {
            $this->line('  ... e mais ' . ($orphans->count() - 5));
        }
    }
}
