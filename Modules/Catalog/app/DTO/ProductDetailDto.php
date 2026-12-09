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

final readonly class ProductDetailDto
{
    public function __construct(
        protected int $productId,
        protected string $sku,
        protected string $name,
        protected string $shortDescription,
        protected string $description,
        protected string $slug,
        protected string $attributeSetName,
        protected string $categoryName,
        protected string $categorySlug,
        protected string $brandName,
        protected string $brandSlug,
        protected string $stockStatus,
        protected string $stockStatusKey,
        protected string $ean,
        protected array $images = [],  // Novo campo para imagens
    ){}

    public static function fromArray(array $data): self
    {
        // Extrai as imagens se existirem no array (vêm da relation 'images_data')
        $images = $data['images_data'] ?? [];

        return new self(
            productId: $data['product_id'],
            sku: $data['sku'],
            name: $data['name'],
            shortDescription: $data['short_description'],
            description: $data['description'],
            slug: $data['slug_key'],
            attributeSetName: $data['attribute_set_name'],
            categoryName: $data['category_name'],
            categorySlug: $data['category_slug_key'],
            brandName: $data['brand_name'],
            brandSlug: $data['brand_key'],
            stockStatus: $data['status'],
            stockStatusKey: $data['status_key'],
            ean: $data['ean'],
            images: $images,  // Passa as imagens para o DTO
        );
    }

    // Getter para as imagens
    public function getImages(): array
    {
        return $this->images;
    }

    // Helper para pegar a imagem principal
    public function getMainImage(): ?array
    {
        return $this->images['default'] ?? null;
    }

    // Helper para pegar todas as imagens em array flat
    public function getAllImages(): array
    {
        $all = [];
        foreach ($this->images as $key => $image) {
            $all[$key] = $image;
        }
        return $all;
    }
}