<?php

namespace Tests\Unit\Catalog;

use Modules\Catalog\DTO\ProductDetailDto;
use PHPUnit\Framework\TestCase;

class ProductDetailDtoTest extends TestCase
{

    private function makeData(array $overrides = []): array
    {
        return array_merge([
            'product_id' => 1,
            'attribute_set_id' => 2,
            'brand_id' => 3,
            'status_id' => 4,
            'sku' => 'SKU-1',
            'name' => 'Produto',
            'short_description' => 'Curta',
            'description' => 'Longa',
            'slug_key' => 'produto',
            'attribute_set_key' => 'set',
            'attribute_set_name' => 'Set',
            'category_name' => 'Categoria',
            'category_slug_key' => 'categoria',
            'brand_name' => 'Marca',
            'brand_key' => 'marca',
            'status' => 'Em estoque',
            'status_key' => 'in-stock',
            'ean' => null,
            'qty' => 5,
            'weight' => '1.0000',
            'volume_weight' => '1.0000',
            'height' => '10.0000',
            'width' => '10.0000',
            'length' => '10.0000',
            'video_url' => null,
            'image' => null,
            'thumbnail' => null,
            'updated_at' => '2026-01-01 00:00:00',
            'price_id' => 1,
            'price' => 100.0,
            'final_price' => 90.0,
        ], $overrides);
    }

    public function test_accepts_nullable_fields_from_database(): void
    {
        $dto = ProductDetailDto::fromArray($this->makeData());

        $this->assertNull($dto->getEan());
        $this->assertNull($dto->getVideoUrl());
        $this->assertNull($dto->getImage());
        $this->assertNull($dto->getThumbnail());
    }

    public function test_serializes_nullable_fields(): void
    {
        $data = ProductDetailDto::fromArray($this->makeData())->jsonSerialize();

        $this->assertNull($data['ean']);
        $this->assertNull($data['videoUrl']);
        $this->assertNull($data['image']);
        $this->assertNull($data['thumbnail']);
    }

}
