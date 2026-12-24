<?php

namespace Modules\Catalog\Tasks;

use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Catalog\Services\Media\CatalogProductMediaService;
use Spatie\Async\Task;

class ReindexProductImagesTask extends Task
{
    public function __construct(
        protected int $productId,
        protected int $index,
    )
    {
    }

    public function configure()
    {
        $app = require dirname(__DIR__, 4) . '/bootstrap/app.php';
        $kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
        $kernel->bootstrap();
    }

    /**
     * @throws \Intervention\Image\Exceptions\InvalidArgumentException
     */
    public function run(): string
    {

        DB::disconnect();

        $product = CatalogProductsRepository::getProductById(
            $this->productId
        );

        if (!$product) {
            return "[$this->index] Produto não encontrado.";
        }

        Log::info("[$this->index] Processando: {$product->sku} - {$product->name}");

        app(CatalogProductMediaService::class)->processAllImages(
            catalogProduct: $product
        );

        return "[{$this->productId}] Concluído: {$product->sku}";

    }

}
