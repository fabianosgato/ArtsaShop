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
 ******************************************************
 *
 * @copyright    Copyright (c) Fabiano Gato
 * @author       Fabiano Gato <fabianogattoti@gmail.com>
 */
namespace Modules\Catalog\DTO;

use JsonSerializable;

final readonly class ProductDetailDto implements JsonSerializable
{
    public function __construct(
        protected int $productId,
        protected int $attributeSetId,
        protected int $brandId,
        protected int $statusId,
        protected string $sku,
        protected string $name,
        protected string $shortDescription,
        protected string $description,
        protected string $slug,
        protected string $attributeSetKey,
        protected string $attributeSetName,
        protected string $categoryName,
        protected string $categorySlug,
        protected string $brandName,
        protected string $brandSlug,
        protected string $stockStatus,
        protected string $stockStatusKey,
        protected ?string $ean,
        protected int $qty,
        protected string $weight,
        protected string $volumeWeight,
        protected string $height,
        protected string $width,
        protected string $length,
        protected ?string $videoUrl,
        protected ?string $image,
        protected ?string $thumbnail,
        protected string $updatedAt,
        protected int $priceId,
        protected float $price,
        protected float $finalPrice,
        protected array $images = [],
        protected array $catalogDiscount = [],
    ) {}

    public static function fromArray(array $data): self
    {
        // Extrai as imagens se existirem no array (vêm da relation 'images_data')
        $images = $data['images_data'] ?? [];

        return new self(
            productId: $data['product_id'],
            attributeSetId: $data['attribute_set_id'],
            brandId: $data['brand_id'],
            statusId: $data['status_id'],
            sku: $data['sku'],
            name: $data['name'],
            shortDescription: $data['short_description'],
            description: $data['description'],
            slug: $data['slug_key'],
            attributeSetKey: $data['attribute_set_key'],
            attributeSetName: $data['attribute_set_name'],
            categoryName: $data['category_name'],
            categorySlug: $data['category_slug_key'],
            brandName: $data['brand_name'],
            brandSlug: $data['brand_key'],
            stockStatus: $data['status'],
            stockStatusKey: $data['status_key'],
            ean: $data['ean'] ?? null,
            qty: $data['qty'],
            weight: $data['weight'],
            volumeWeight: $data['volume_weight'],
            height: $data['height'],
            width: $data['width'],
            length: $data['length'],
            videoUrl: $data['video_url'] ?? null,
            image: $data['image'] ?? null,
            thumbnail: $data['thumbnail'] ?? null,
            updatedAt: $data['updated_at'],

            priceId: $data['price_id'],
            price: floatval($data['price']),
            finalPrice: floatval($data['final_price']),

            images: $images,
            catalogDiscount: $data['catalog_discount'] ?? [],
        );
    }

    // ===== GETTERS =====

    public function getProductId(): int { return $this->productId; }
    public function getAttributeSetId(): int { return $this->attributeSetId; }
    public function getBrandId(): int { return $this->brandId; }
    public function getStatusId(): int { return $this->statusId; }
    public function getSku(): string { return $this->sku; }
    public function getName(): string { return $this->name; }
    public function getShortDescription(): string { return $this->shortDescription; }
    public function getDescription(): string { return $this->description; }
    public function getSlug(): string { return $this->slug; }
    public function getAttributeSetKey(): string { return $this->attributeSetKey; }
    public function getAttributeSetName(): string { return $this->attributeSetName; }
    public function getCategoryName(): string { return $this->categoryName; }
    public function getCategorySlug(): string { return $this->categorySlug; }
    public function getBrandName(): string { return $this->brandName; }
    public function getBrandSlug(): string { return $this->brandSlug; }
    public function getStockStatus(): string { return $this->stockStatus; }
    public function getStockStatusKey(): string { return $this->stockStatusKey; }
    public function getEan(): ?string { return $this->ean; }
    public function getQty(): int { return $this->qty; }
    public function getWeight(): string { return $this->weight; }
    public function getVolumeWeight(): string { return $this->volumeWeight; }
    public function getHeight(): string { return $this->height; }
    public function getWidth(): string { return $this->width; }
    public function getLength(): string { return $this->length; }
    public function getVideoUrl(): ?string { return $this->videoUrl; }
    public function getImage(): ?string { return $this->image; }
    public function getThumbnail(): ?string { return $this->thumbnail; }
    public function getUpdatedAt(): string { return $this->updatedAt; }

    public function getImages(): array { return $this->images; }

    public function getCatalogDiscount(): array { return $this->catalogDiscount; }

    public function getMainImage(): ?array { return $this->images['default'] ?? null; }

    public function getAllImages(): array
    {
        $all = [];
        foreach ($this->images as $key => $image) {
            $all[$key] = $image;
        }
        return $all;
    }

    // Helper para pegar URLs de um tamanho específico (ex: product_page, product_thumbnail)
    public function getImageUrls(string $size = 'product_page'): array
    {
        $urls = [];
        foreach ($this->images as $image) {
            if (isset($image[$size])) {
                $urls[] = $image[$size];
            }
        }
        return $urls;
    }

    // ===== HELPERS DE ESTOQUE/STATUS =====

    public function isInStock(): bool { return $this->stockStatusKey === 'in-stock'; }
    public function hasStock(): bool { return $this->qty > 0; }

    // ===== HELPERS DE DIMENSÕES =====

    public function getDimensions(): array
    {
        return [
            'height' => (float)$this->height,
            'width' => (float)$this->width,
            'length' => (float)$this->length,
            'weight' => (float)$this->weight,
            'volume_weight' => (float)$this->volumeWeight,
        ];
    }

    // ===== PARA SEO =====

    public function getAllImageUrls(string $size = 'product_page'): array
    {
        return $this->getImageUrls($size);
    }

    public function getMainImageUrl(string $size = 'product_page'): ?string
    {
        $main = $this->getMainImage();
        return $main[$size] ?? null;
    }

    // ===== JSON SERIALIZATION =====

    /**
     * Serializa para JSON (Inertia/Vue)
     * Retorna camelCase para compatibilidade com JavaScript
     */
    public function jsonSerialize(): array
    {
        return [
            'productId' => $this->productId,
            'attributeSetId' => $this->attributeSetId,
            'brandId' => $this->brandId,
            'statusId' => $this->statusId,
            'sku' => $this->sku,
            'name' => $this->name,
            'shortDescription' => $this->shortDescription,
            'description' => $this->description,
            'slug' => $this->slug,
            'attributeSetKey' => $this->attributeSetKey,
            'attributeSetName' => $this->attributeSetName,
            'categoryName' => $this->categoryName,
            'categorySlug' => $this->categorySlug,
            'brandName' => $this->brandName,
            'brandSlug' => $this->brandSlug,
            'stockStatus' => $this->stockStatus,
            'stockStatusKey' => $this->stockStatusKey,
            'ean' => $this->ean,
            'qty' => $this->qty,
            'weight' => $this->weight,
            'volumeWeight' => $this->volumeWeight,
            'height' => $this->height,
            'width' => $this->width,
            'length' => $this->length,
            'videoUrl' => $this->videoUrl,
            'image' => $this->image,
            'thumbnail' => $this->thumbnail,
            'updatedAt' => $this->updatedAt,
            'images' => $this->images,
            // Preços (o final já considera desconto de catálogo)
            'price' => $this->price,
            'finalPrice' => $this->finalPrice,
            'catalogDiscount' => $this->catalogDiscount,
            // Computed helpers
            'inStock' => $this->isInStock(),
            'hasStock' => $this->hasStock(),
            'dimensions' => $this->getDimensions(),
            'mainImage' => $this->getMainImage(),
            'allImages' => $this->getAllImages(),
        ];
    }
}
