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
 *
 */
namespace Idea\Framework\Seo\Schemas;

use Idea\Framework\Seo\Data\SeoPageData;

class ProductSchema extends AbstractSchema
{
    public function __construct(
        protected SeoPageData $data
    ) {}

    public function toArray(): array
    {
        // Usa múltiplas imagens do produto (productImages) ou fallback para productImage
        $productImages = $this->data->getProductImages();

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $this->data->productName ?? $this->data->title,
            'description' => $this->data->description ?? $this->data->productDescription,
            'image' => $productImages,  // AGORA USA MÚLTIPLAS IMAGENS
            'sku' => $this->data->productSku,
            'brand' => [
                '@type' => 'Brand',
                'name' => $this->data->brand ?? config('app.name'),
            ],
            'offers' => [
                '@type' => 'Offer',
                'url' => $this->data->canonicalUrl,
                'priceCurrency' => $this->data->currency ?? 'BRL',
                'price' => $this->data->price,
                'availability' => $this->data->inStock
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'seller' => [
                    '@type' => 'Organization',
                    'name' => $this->data->ogSiteName ?? config('app.name'),
                ],
                'shippingDetails' => [
                    '@type' => 'OfferShippingDetails',

                    'shippingRate' => [
                        '@type' => 'MonetaryAmount',
                        'value' => '0',
                        'currency' => $this->data->currency ?? 'BRL',
                    ],

                    'shippingDestination' => [
                        '@type' => 'DefinedRegion',
                        'addressCountry' => 'BR',
                    ],

                    'deliveryTime' => [
                        '@type' => 'ShippingDeliveryTime',

                        'handlingTime' => [
                            '@type' => 'QuantitativeValue',
                            'minValue' => 1,
                            'maxValue' => 1,
                            'unitCode' => 'DAY',
                        ],

                        'transitTime' => [
                            '@type' => 'QuantitativeValue',
                            'minValue' => 10,
                            'maxValue' => 20,
                            'unitCode' => 'DAY',
                        ],
                    ],
                ],
                'hasMerchantReturnPolicy' => [
                    '@type' => 'MerchantReturnPolicy',
                    'applicableCountry' => 'BR',
                    'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                    'merchantReturnDays' => 7,
                    'returnMethod' => 'https://schema.org/ReturnByMail',
                    'returnFees' => 'https://schema.org/FreeReturn',
                ],
            ],
        ];

        if (!empty($this->data->ogVideo)) {
            // Extrai o ID do vídeo de qualquer formato comum do YouTube
            parse_str(parse_url($this->data->ogVideo, PHP_URL_QUERY), $params);
            $videoID = $params['v'] ?? basename(parse_url($this->data->ogVideo, PHP_URL_PATH));

            // URLs finais para o seu JSON-LD
            $embedUrl = "https://www.youtube.com/watch?v=" . $videoID;

            $schema['subjectOf'] = [
                '@type' => 'VideoObject',
                'name' => $this->data->productName ?? $this->data->title,
                'description' => $this->data->description,
                'thumbnailUrl' => "https://i.ytimg.com/vi/{$videoID}/default.jpg",
                'embedUrl' => 'https://www.youtube.com/embed/'.$videoID
            ];
        }

        // Avaliações (opcional)
        if ($this->data->ratingValue && $this->data->reviewCount) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => $this->data->ratingValue,
                'reviewCount' => $this->data->reviewCount,
            ];
        }

        return array_filter($schema, fn ($v) => !is_null($v));
    }
}