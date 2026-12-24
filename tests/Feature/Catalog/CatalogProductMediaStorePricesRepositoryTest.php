<?php

namespace Tests\Feature\Catalog;

use Idea\Framework\Repository\Catalog\Media\CatalogProductMediaRepository;
use Idea\Framework\Repository\Catalog\Prices\CatalogProductPricesRepository;
use Idea\Framework\Repository\Catalog\Store\CatalogProductStoreRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\CatalogSearch\DTO\PriceRangeDTO;
use Tests\TestCase;

class CatalogProductMediaStorePricesRepositoryTest extends TestCase
{

    use DatabaseTransactions;

    private function makeStore(string $code, string $host): int
    {
        return DB::table('sys_store')->insertGetId([
            'code' => $code,
            'code_order' => strtoupper($code),
            'host' => $host,
            'store_name' => 'Loja ' . $code,
            'layout' => '1column',
            'is_default' => false,
        ]);
    }

    private function makeProduct(string $sku = 'SKU-MSP'): int
    {
        Schema::disableForeignKeyConstraints();

        try {
            return DB::table('catalog_product')->insertGetId([
                'sku' => $sku,
                'name' => 'Produto MSP',
                'description' => '',
                'short_description' => '',
                'slug_key' => strtolower($sku),
                'qty' => 1,
                'weight' => 0,
                'volume_weight' => 0,
                'height' => 0,
                'width' => 0,
                'length' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    private function makePrice(int $productId, float $price = 10.0, ?float $finalPrice = null): int
    {
        return DB::table('catalog_product_prices')->insertGetId([
            'product_id' => $productId,
            'price' => $price,
            'final_price' => $finalPrice,
        ]);
    }

    public function test_media_repository_crud(): void
    {
        $productId = $this->makeProduct('SKU-MEDIA');

        // Inicialmente sem imagens
        $this->assertNull(CatalogProductMediaRepository::getProductImages($productId));

        // Insere uma imagem
        $mediaId = DB::table('catalog_product_media')->insertGetId([
            'product_id' => $productId,
            'media_type' => 'image/jpeg',
            'media_file' => 'media/teste.jpg',
            'media_url' => 'http://localhost/storage/media/teste.jpg',
            'sort_order' => 0,
        ]);

        $images = CatalogProductMediaRepository::getProductImages($productId);
        $this->assertCount(1, $images);

        $array = CatalogProductMediaRepository::getProductImagesArray($productId);
        $this->assertCount(1, $array);

        // Atualiza a mídia
        $updated = CatalogProductMediaRepository::updateProductMedia([
            'media_id' => $mediaId,
            'product_id' => $productId,
            'media_url' => 'http://localhost/storage/media/teste-updated.jpg',
        ]);
        $this->assertNotNull($updated);

        $this->assertDatabaseHas('catalog_product_media', [
            'media_id' => $mediaId,
            'media_url' => 'http://localhost/storage/media/teste-updated.jpg',
        ]);

        // Exclui as imagens
        CatalogProductMediaRepository::deleteImagesProduct($productId);
        $this->assertDatabaseCount('catalog_product_media', 0);
    }

    public function test_store_repository_crud(): void
    {
        $productId = $this->makeProduct('SKU-STORE');
        $storeId = $this->makeStore('loja-x', 'loja-x.test');

        // Salva produto na loja
        CatalogProductStoreRepository::saveProductToStore('loja-x.test', $productId);

        $stores = CatalogProductStoreRepository::getProductStores($productId);
        $this->assertNotNull($stores);
        $this->assertCount(1, $stores);
        $this->assertSame($storeId, $stores->first()->store_id);

        // Exclui relações produto-loja
        CatalogProductStoreRepository::deleteByProductId($productId);
        $this->assertNull(CatalogProductStoreRepository::getProductStores($productId));
    }

    public function test_prices_repository_get_price_range(): void
    {
        $productId = $this->makeProduct('SKU-PRICE');
        $this->makePrice($productId, 10.0, null);

        // Vincula produto a uma categoria para o JOIN funcionar
        DB::table('catalog_category_entity')->insert([
            'entity_id' => 1,
            'parent_id' => 0,
            'category' => 'Categoria Preço',
            'slug_key' => 'categoria-preco',
            'category_path' => 'categoria-preco',
            'level' => 0,
        ]);
        DB::table('catalog_category_product')->insert([
            'category_id' => 1,
            'product_id' => $productId,
            'position' => 0,
        ]);

        $range = CatalogProductPricesRepository::getPriceRange(null);

        $this->assertInstanceOf(PriceRangeDTO::class, $range);
        $this->assertSame(10.0, (float) $range->minPrice);
        $this->assertSame(10.0, (float) $range->maxPrice);
    }

    public function test_prices_repository_get_price_range_by_category(): void
    {
        $productId = $this->makeProduct('SKU-PRICE-CAT');
        $this->makePrice($productId, 15.0, null);

        DB::table('catalog_category_entity')->insert([
            'entity_id' => 1,
            'parent_id' => 0,
            'category' => 'Categoria Preço',
            'slug_key' => 'categoria-preco',
            'category_path' => 'categoria-preco',
            'level' => 0,
        ]);
        DB::table('catalog_category_product')->insert([
            'category_id' => 1,
            'product_id' => $productId,
            'position' => 0,
        ]);

        $range = CatalogProductPricesRepository::getPriceRange(1);

        $this->assertInstanceOf(PriceRangeDTO::class, $range);
        $this->assertSame(15.0, (float) $range->minPrice);
        $this->assertSame(15.0, (float) $range->maxPrice);
    }

}
