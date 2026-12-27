<?php

namespace Tests\Integration\Repositories\Catalog;

use Idea\Framework\Repository\Catalog\Category\CatalogCategoryProductRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogCategoryProductRepositoryTest extends TestCase
{
    use RefreshDatabase;

    protected function createRequiredReferenceData(): void
    {
        DB::table('eav_attributes_set')->insertOrIgnore([
            'attribute_set_id' => 1,
            'attribute_set_key' => 'default',
            'attribute_set_name' => 'Default',
            'product_qty' => 0,
            'product_qty_stock' => 0,
            'product_qty_disable' => 0,
            'product_qty_excluded' => 0,
            'is_default' => false,
            'is_category' => false,
            'status' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('catalog_product_brands')->insertOrIgnore([
            'brand_id' => 1,
            'brand_key' => 'test-brand',
            'brand_name' => 'Test Brand',
            'page_title' => 'Test Brand',
            'content' => '',
            'is_salable' => true,
            'brand_url' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('catalog_product_status')->insertOrIgnore([
            'status_id' => 1,
            'status' => 'Active',
            'status_key' => 'active',
        ]);
    }

    protected function createTestCategory(array $overrides = []): array
    {
        $data = array_merge([
            'parent_id' => 0,
            'category' => 'Test Category ' . uniqid(),
            'slug_key' => 'test-category-' . uniqid(),
            'level' => 1,
            'category_path' => 'test-category-' . uniqid(),
            'has_products' => true,
        ], $overrides);

        $id = DB::table('catalog_category_entity')->insertGetId($data);

        return [
            'entity_id' => $id,
        ];
    }

    protected function createTestProduct(array $overrides = []): array
    {
        $this->createRequiredReferenceData();

        $data = array_merge([
            'attribute_set_id' => 1,
            'brand_id' => 1,
            'status_id' => 1,
            'product_type' => 'simple',
            'sku' => 'TEST-PRODUCT-' . uniqid(),
            'name' => 'Test Product',
            'description' => 'Test description',
            'short_description' => 'Short desc',
            'slug_key' => 'test-product-' . uniqid(),
            'qty' => 10,
            'weight' => 1.0,
            'volume_weight' => 0.1,
            'height' => 10.0,
            'width' => 10.0,
            'length' => 10.0,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);

        $id = DB::table('catalog_product')->insertGetId($data);

        return [
            'product_id' => $id,
        ];
    }

    /** @test */
    public function test_save_category_product_persists_new_relationship(): void
    {
        $category = $this->createTestCategory();
        $product = $this->createTestProduct();
        $repository = app(CatalogCategoryProductRepository::class);

        $repository->saveCategoryProduct(
            categoryId: $category['entity_id'],
            productId: $product['product_id'],
            position: 0
        );

        $this->assertDatabaseHas('catalog_category_product', [
            'category_id' => $category['entity_id'],
            'product_id' => $product['product_id'],
            'position' => 0,
        ]);
    }

    /** @test */
    public function test_save_category_product_does_not_duplicate_existing_relationship(): void
    {
        $category = $this->createTestCategory();
        $product = $this->createTestProduct();
        $repository = app(CatalogCategoryProductRepository::class);

        $repository->saveCategoryProduct(
            categoryId: $category['entity_id'],
            productId: $product['product_id'],
            position: 0
        );

        $countBefore = DB::table('catalog_category_product')
            ->where('category_id', $category['entity_id'])
            ->where('product_id', $product['product_id'])
            ->count();

        $repository->saveCategoryProduct(
            categoryId: $category['entity_id'],
            productId: $product['product_id'],
            position: 5
        );

        $countAfter = DB::table('catalog_category_product')
            ->where('category_id', $category['entity_id'])
            ->where('product_id', $product['product_id'])
            ->count();

        $this->assertEquals(1, $countBefore);
        $this->assertEquals(1, $countAfter);
    }

    /** @test */
    public function test_save_category_product_multiple_categories_for_same_product(): void
    {
        $categories = [];
        for ($i = 0; $i < 3; $i++) {
            $categories[] = $this->createTestCategory();
        }
        $product = $this->createTestProduct();
        $repository = app(CatalogCategoryProductRepository::class);

        foreach ($categories as $category) {
            $repository->saveCategoryProduct(
                categoryId: $category['entity_id'],
                productId: $product['product_id'],
                position: 0
            );
        }

        $this->assertDatabaseCount('catalog_category_product', 3);

        foreach ($categories as $category) {
            $this->assertDatabaseHas('catalog_category_product', [
                'category_id' => $category['entity_id'],
                'product_id' => $product['product_id'],
                'position' => 0,
            ]);
        }
    }

    /** @test */
    public function test_save_category_product_different_positions_are_preserved(): void
    {
        $category = $this->createTestCategory();
        $product1 = $this->createTestProduct(['sku' => 'TEST-PRODUCT-POS-001']);
        $product2 = $this->createTestProduct(['sku' => 'TEST-PRODUCT-POS-002']);
        $repository = app(CatalogCategoryProductRepository::class);

        $repository->saveCategoryProduct(
            categoryId: $category['entity_id'],
            productId: $product1['product_id'],
            position: 1
        );

        $repository->saveCategoryProduct(
            categoryId: $category['entity_id'],
            productId: $product2['product_id'],
            position: 2
        );

        $this->assertDatabaseHas('catalog_category_product', [
            'category_id' => $category['entity_id'],
            'product_id' => $product1['product_id'],
            'position' => 1,
        ]);

        $this->assertDatabaseHas('catalog_category_product', [
            'category_id' => $category['entity_id'],
            'product_id' => $product2['product_id'],
            'position' => 2,
        ]);
    }

    /** @test */
    public function test_save_category_product_with_category_id_from_user_example(): void
    {
        $categoryIds = [489, 490, 506];
        $productId = 71798;

        $this->createRequiredReferenceData();

        foreach ($categoryIds as $categoryId) {
            DB::table('catalog_category_entity')->insert([
                'entity_id' => $categoryId,
                'parent_id' => 0,
                'category' => 'Category ' . $categoryId,
                'slug_key' => 'category-' . $categoryId,
                'level' => 1,
                'category_path' => 'category-' . $categoryId,
                'has_products' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('catalog_product')->insert([
            'product_id' => $productId,
            'attribute_set_id' => 1,
            'brand_id' => 1,
            'status_id' => 1,
            'product_type' => 'simple',
            'sku' => 'USER-EXAMPLE-PRODUCT',
            'name' => 'User Example Product',
            'description' => 'Test',
            'short_description' => 'Test',
            'slug_key' => 'user-example-product',
            'qty' => 10,
            'weight' => 1.0,
            'volume_weight' => 0.1,
            'height' => 10.0,
            'width' => 10.0,
            'length' => 10.0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $repository = app(CatalogCategoryProductRepository::class);

        foreach ($categoryIds as $categoryId) {
            $repository->saveCategoryProduct(
                categoryId: $categoryId,
                productId: $productId,
                position: 0
            );
        }

        foreach ($categoryIds as $categoryId) {
            $this->assertDatabaseHas('catalog_category_product', [
                'category_id' => $categoryId,
                'product_id' => $productId,
                'position' => 0,
            ]);
        }

        $this->assertDatabaseCount('catalog_category_product', 3);
    }
}
