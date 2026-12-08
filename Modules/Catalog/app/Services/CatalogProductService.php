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
 *****************************************************
 *
 * @copyright    Copyright (c) Fabiano Gato
 * @author       Fabiano Gato <fabianogattoti@gmail.com>
 *
 */

namespace Modules\Catalog\Services;

use App\Models\CatalogProduct;
use App\Models\CatalogProductStatus;
use Idea\Framework\Repository\Brand\CatalogProductBrandRepository;
use Idea\Framework\Repository\Catalog\CatalogProductAttributeRepository;
use Idea\Framework\Repository\Catalog\CatalogProductCategoryRepository;
use Idea\Framework\Repository\Catalog\CatalogProductPricesRepository;
use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Idea\Framework\Repository\Catalog\CatalogProductStoreRepository;
use Idea\Framework\Repository\Eav\EavAttributeSetRepository;
use Idea\Framework\Repository\Eav\EavAttributesRepository;
use Idea\Framework\Repository\Seo\SeoPageRepository;
use Idea\Framework\Repository\System\SysStoreRepository;
use Idea\Framework\Repository\System\SysUrlRewriteRepository;
use Idea\Framework\Services\AbstractService;
use Idea\Framework\Services\ServiceCache;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Modules\Brands\Services\CatalogProductBrandService;
use Modules\Catalog\Jobs\ProcessCatalogProductQueue;
use Modules\Eav\Services\EavAttributeSetService;

class CatalogProductService extends AbstractService
{

    /**
     * Retorna o Id do status
     * @param int $productQuantity
     * @return int
     */
    private static function getProductStatusId(int $productQuantity): int
    {

        if ($productQuantity > 0) {
            $status = CatalogProductStatus::query()->where(
                column: 'status_key',
                operator: '=',
                value: 'in-stock'
            );
        } else {
            $status = CatalogProductStatus::query()->where(
                column: 'status_key',
                operator: '=',
                value: 'out-of-stock'
            );
        }

        if ($status->exists())
            // Retorna o status do produto pela quantidade
            return $status->first()->status_id;

        // retorna o status de Aguardando Processamento por padrão
        return CatalogProductStatus::query()->find(2)->status_id;

    }

    private function getProductCategory($product): array
    {
        if (empty($product->category_name) && empty($product->category_slug_key)) {
            // Retorna a categoria do Grupo de Atributos
            $category = CatalogCategoryProductService::getCategoryByAttributeSetId(
                attributeSetId:$product->attribute_set_id
            );

            return [
                'categorySlug' => $category->slug_key,
                'categoryName' => $category->category,
            ];

        } else {
            return [
                'categorySlug' => $product->category_slug_key,
                'categoryName' => $product->category_name,
            ];

        }
    }

    /**
     * Normaliza os dados do produto
     *
     * @param \App\Models\CatalogProduct $product
     * @return array
     */
    private function formatProductData(CatalogProduct $product): array
    {

        $store = null
            ? null
            : app('currentStore');

        return [
            'product_id' => $product->product_id,
            'attribute_set_id' => $product->attribute_set_id,
            'status_id' => $product->status_id,
            'sku' => $product->sku,
            'ean' => $product->ean,
            'name' => $product->name,
            'video_url' => $product->video_url,
            'slug_key' => $product->slug_key,
            'short_description' => $product->short_description,
            'description' => $product->description,
            'qty' => $product->qty,
            'weight' => $product->weight,
            'volume_weight' => $product->volume_weight,
            'height' => $product->height,
            'width' => $product->width,
            'length' => $product->length,

            'image' => $product->image,
            'thumbnail' => $product->thumbnail,

            'status' => $product->status,
            'status_key' => $product->status_key,

            'is_excluded' => $product->is_excluded,
            'attribute_set_key' => $product->attribute_set_key,
            'attribute_set_name' => $product->attribute_set_name,

            'brand' => [
                'brand_name' => $product->brand_name,
                'brand_key' => $product->brand_key,
            ],

            'category' => $this->getProductCategory($product),

            'price_id' => $product->price_id,
            'price' => Number::currency($product->price, in: 'BRL', locale: 'pt_BR'),
            'final_price' => Number::currency($product->final_price ?? $product->price, in: 'BRL', locale: 'pt_BR'),
            'price_discount' => Number::currency($product->price_discount ?? 0, in: 'BRL', locale: 'pt_BR'),
            'has_pix_discount' => true, // (bool) ($product->has_pix_discount ?? false),

            'currency' => [
                'code' => $store->currency_code ?? 'BRL',
                'symbol' => $store->currency_symbol ?? 'R$',
                'locale' => $store->locale ?? 'pt_BR',
                'decimals' => $store->currency_decimals ?? 2,
                'thousands_separator' => $store->currency_thousands_sep ?? '.',
                'decimal_separator' => $store->currency_decimal_sep ?? ',',
                'symbol_position' => $store->currency_symbol_position ?? 'before',
                'space_between' => $store->currency_space_between ?? true,
            ]
        ];

    }

    /**
     * Retorna "Novos Produtos"
     * @param int $limit
     * @return \Illuminate\Support\Collection
     */
    public function getNewProducts(int $limit = 10): \Illuminate\Support\Collection
    {

        return $this->serviceCache->remember(
            cacheKey: "catalog:product-block:newProducts:limit:$limit",
            tags: [
                'homepage',
                'catalog_products'
            ],
            closure: function () use ($limit) {
                return CatalogProductsRepository::getNewProducts(limit: $limit)
                    ->map(fn ($product) => $this->formatProductData($product));
            }
        );

    }

    /**
     * Retornar produtos do grupo de atributos específico
     * @param int $eavAttributeSetId
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getCategoryProductBlock(int $eavAttributeSetId, int $limit = 4): Collection
    {

        return $this->serviceCache->remember(
            cacheKey: "catalog:product-block:set:$eavAttributeSetId:limit:$limit",
            tags: [
                'homepage',
                'catalog_products'
            ],
            closure: function () use ($eavAttributeSetId, $limit) {
                return CatalogProductsRepository::getProductsBlock(
                    limit: $limit,
                    eavAttributeId: $eavAttributeSetId
                );
            }
        );

    }

    /**
     * Normaliza os dados do produto
     * @param $payload
     * @param $payloadSku
     * @param $eavAttributeSet
     * @param $catalogProductBrand
     * @return array
     */
    private static function productAttributes($payload, $payloadSku, $eavAttributeSet, $catalogProductBrand): array
    {

        return [
            'status_id' => self::getProductStatusId(
                productQuantity: $payloadSku['stock']['qty']
            ),
            'attribute_set_id' => $eavAttributeSet['attribute_set_id'],
            'brand_id' => $catalogProductBrand['brandId'],
            'sku' => $payloadSku['productSku'],
            'name' => $payload['name'],
            'description' => $payload['description'],
            'short_description' => $payload['shortDescription'],
            'slug_key' => Str::slug($payload['name']),
            'qty' => $payloadSku['stock']['qty'],
            'manufacturing_time' => $payload['manufacturing_time'],
            'weight' => $payloadSku['dimensions']['weight'],
            'volume_weight' => $payloadSku['dimensions']['weight'],
            'height' => $payloadSku['dimensions']['height'],
            'width' => $payloadSku['dimensions']['width'],
            'length' => $payloadSku['dimensions']['length'],
            'video_url' => $payload['videoUrl'],
            'ean' => $payloadSku['ean']
        ];

    }

    /**
     * metodo responsavel por salvar os atributos dos produtos (batch)
     * @param array $payload
     * @return void
     * @throws \Throwable
     */
    private static function updateAttributes(array $payload): void
    {
        $attributes = [];

        foreach ($payload as $attribute => $value) {
            if (str_contains($attribute, 'attributes_')) {
                $eavAttributeCode = str_replace("attributes_", "", $attribute);
                $attributes[] = ['code' => $eavAttributeCode, 'value' => $value];
            }
        }

        if (empty($attributes)) {
            return;
        }

        CatalogProductAttributeRepository::updateAttributesBatch(
            productId: $payload['product_id'],
            attributeSetId: $payload['attribute_set_id'],
            attributes: $attributes
        );
    }

    /**
     * Valida os dados do produto
     * @param array $data
     * @return \App\Models\CatalogProduct|null
     * @throws \Throwable
     */
    public static function saveCatalogProduct(array $data): ?CatalogProduct
    {

        if (isset($data['sku'])) {

            // Retorna a Marca do produto
            $catalogProductBrand = CatalogProductBrandRepository::getBrand($data['brand_id']);

            // Retorna o Grupo de Atributos
            $eavAttribute = EavAttributeSetRepository::getAttributeSet($data['attribute_set_id']);

            // Monta um array com os dados para salvar o produto
            $payload = [
                'name' => $data['name'],
                'description' => $data['description'],
                'shortDescription' => $data['short_description'],
                'videoUrl' => $data['video_url'],
                'manufacturing_time' => $data['manufacturing_time'],
                'attributeSet' => [
                    'attributeSetKey' => $eavAttribute['attribute_set_key'],
                    'attributeSetName' => $eavAttribute['attribute_set_name']
                ],
                'brand' => [
                    'brandName' => $catalogProductBrand->brand_name,
                    'brandKey' => $catalogProductBrand->brand_key,
                ],
            ];

            if (!empty($data['store']))
                foreach ($data['store'] as $id => $store) {
                    if ($store) {
                        $payload['stores'][] = SysStoreRepository::getStoreById($id)->host;
                    }
                }

            // Monta o payload do SKU
            $payload['skus'][$data['sku']] = [
                'productSku' => $data['sku'],
                'ean' => $data['ean'],
                'prices' => [
                    'price' => $data['price'],
                    'finalPrice' => $data['final_price'],
                ],
                'stock' => [
                    'qty' => $data['qty'],
                    'manufacturingTime' => $data['manufacturing_time']
                ],
                'dimensions' => [
                    'height' => $data['height'],
                    'length' => $data['length'],
                    'width' => $data['width'],
                    'weight' => $data['weight'],
                ]
            ];

            // Retorna os atributos do produto
            $attributes = EavAttributesRepository::getAttributesBySetId($eavAttribute['attribute_set_id'])->get();

            if ($attributes) {
                foreach ($attributes as $attribute) {
                    $payload['skus'][$data['sku']]['attributes'][] = [
                        'attributeCode' => $attribute['attribute_code'],
                        'attributeValue' => $data["attributes_{$attribute['attribute_code']}"],
                    ];
                }
            }

            // Valida o array de imagens
            if (count($data['images']) == 0) {
                $payload['skus'][$data['sku']]['images'] = [];
            } else {
                foreach ($data['images'] as $image) {
                    $payload['skus'][$data['sku']]['images'][] = $image;
                }
            }

            // Retorna as informações do produto salvas
            return self::saveOrUpdate(
                productSku: $data['sku'],
                payload: $payload
            );

        }

        return null;

    }

    /**
     * Inserir/atualiza um produto
     * @param string $productSku
     * @param array $payload
     * @return \App\Models\CatalogProduct|null
     * @throws \Throwable
     */
    public static function saveOrUpdate(string $productSku, array $payload): ?CatalogProduct
    {

        DB::beginTransaction();

        try {

            // Define se irá processar as imagens do produto
            $processImage = false;

            $attributeSet = EavAttributeSetService::saveAttributeSet($payload['attributeSet'] ?? null);
            if (!$attributeSet) return null;

            $brandName = data_get($payload, 'brand.brandName');
            if (!$brandName) return null;

            $brand = CatalogProductBrandService::saveBrands([
                'brandName' => $brandName,
                'brandKey' => Str::slug($brandName),
            ]);

            if (!$brand) return null;

            $product = CatalogProductsRepository::getBaseProduct($productSku);

            foreach ($payload['skus'] as $skuData) {

                // Valida se existe imagens
                if (count($skuData['images']) > 0)
                    $processImage = true;

                // Cria os atributos de produto
                $attributes = self::productAttributes(
                    $payload,
                    $skuData,
                    $attributeSet,
                    $brand
                );

                if (!$product) {
                    $product = CatalogProductsRepository::create($attributes);
                } else {
                    $product = CatalogProductsRepository::updateProduct($product->product_id, $attributes);
                }

                // Insere/Atualiza os Preços do produto
                CatalogProductPricesRepository::updatePrices(
                    productId: $product->product_id,
                    attributes: [
                        'product_id' => $product->product_id,
                        'price' => $skuData['prices']['price'] ?? 0,
                        'final_price' => $skuData['prices']['finalPrice'] ?? 0
                    ]
                );

                // Insere/Atualiza os atributos do produto
                CatalogProductAttributeService::saveProductAttributeValues(
                    productId: $product->product_id,
                    attributeSetId: $attributeSet['attribute_set_id'],
                    payloadAttributes: $skuData['attributes'] ?? []
                );

                // Salva os dados na SysUrlRewrite
                SysUrlRewriteRepository::saveUrlRewrite([
                    'request_path' => $attributes['slug_key'],
                    'target_path' => 'product/' . $product->product_id,
                    'target_type' => 'product',
                    'is_system' => 1,
                ]);

            }

            // stores
            if (!empty($payload['stores'])) {
                CatalogProductStoreRepository::deleteProductStores($product->product_id);

                foreach ($payload['stores'] as $store) {
                    CatalogProductStoreRepository::saveProductToStore(
                        storeHost: $store,
                        productId: $product->product_id
                    );
                }
            }

            // Vincula o produto à categoria
            CatalogCategoryProductService::saveProductCategories(
                productId: $product->product_id,
                path: $attributeSet['attribute_set_name'],
                productSlug: $product->slug_key
            );

            // Retorna a ultima categoria do produto
            $eavAttributesCategory = CatalogCategoryProductService::getCategoryByAttributeSetId(
                attributeSetId: $attributeSet->attribute_set_id
            );

            if ($eavAttributesCategory) {

                // Salva a ultima categoria do produto
                CatalogProductCategoryRepository::saveOrUpdate(
                    catalogProduct: $product,
                    attributes: [
                        'category_name' => $eavAttributesCategory->category,
                        'slug_key' => $eavAttributesCategory->slug_key
                    ]
                );

                // Cria uma tag do produto baseado na última categoria
                $payload['tags'][] = $eavAttributesCategory->category;

            }

            // Vincula as Tags de Produtos
            foreach ($payload['tags'] ?? [] as $tag) {
                CatalogProductsRepository::syncTags($product->product_id, $tag);
            }

            // Vincula as imagens ao Produto
            if ($processImage)
                CatalogProductMediaService::processImages(
                    dataPost: $payload,
                    catalogProduct: $product
                );

            DB::commit();

            // Vincula as informações de SEO do produto
            if (!empty($payload['seo'])) {
                self::saveSeo($product, $payload);
            }

            CatalogProductMediaService::proccessAllImages(
                catalogProduct: $product
            );

            // fila (fora da transação)
            CatalogProductQueueService::addToQueue(
                productId: $product->product_id,
                productSku: $product->sku,
                productJson: json_encode($payload)
            );

            // Dispatch do Queue
            ProcessCatalogProductQueue::dispatch();

            // Limpa o cache relativo a produtos e categorias
            app(ServiceCache::class)
                ->forgetByKeyList([
                    "product_page_$product->product_id",
                    "product_images_component_$product->product_id"
                ])
                ->forgetByTags([
                    'catalog_category'
                ]);

            return CatalogProductsRepository::getProductById($product->product_id);

        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;

        }

    }

    /**
     * Metodo responsavel por salvar as informações de SEO do produto
     * @param \App\Models\CatalogProduct $catalogProduct
     * @param $payload
     * @return void
     */
    public static function saveSeo(CatalogProduct $catalogProduct, $payload): void
    {

        // Salva as informações do SEO do produto
        $seoPage = SeoPageRepository::saveOrUpdateByObject(
            object: 'product',
            objectId: $catalogProduct->product_id,
            seoPageData: [
                'object' => 'product',
                'object_id' => $catalogProduct->product_id,
                'path' => trim("$catalogProduct->slug_key-$catalogProduct->product_id"),
                'title' => $payload['seo']['title'] ?? $catalogProduct->name,
                'title_source' => $payload['seo']['titleSource'] ?? 'manual',
                'description' => $payload['seo']['description'] ?? '',
                'description_source' => $payload['seo']['descriptionSource'] ?? 'manual',
                'change_frequency' => $payload['seo']['changeFrequency'] ?? 'weekly',
                'priority' => $payload['seo']['priority'] ?? 0.5,
                'schema' => $payload['seo']['schema'] ?? '',
                'focus_keyword' => $payload['seo']['focusKeyword'] ?? '',
                'tags' => $payload['seo']['tags'] ?? '',
                'robot_index' => $payload['seo']['robotIndex'] ?? 'index',
                'robot_follow' => $payload['seo']['robotFollow'] ?? 'follow',
                'canonical_url' => url(trim($catalogProduct->slug_key)),
            ]
        );

        if ($seoPage) {

            // Imagem do Produto
            $payload['seo']['metaTags'][] = [
                'name' => 'og:image',
                'value' => $catalogProduct['image']
            ];

            foreach ($payload['seo']['metaTags'] as $idx => $metaTag) {
                if ($metaTag['name'] == 'og:image:alt') {
                    $payload['seo']['metaTags'][$idx]['value'] = $catalogProduct['name'];
                }

                if ($metaTag['name'] == 'og:image:width') {
                    $payload['seo']['metaTags'][$idx]['value'] = 300;
                }

                if ($metaTag['name'] == 'og:image:height') {
                    $payload['seo']['metaTags'][$idx]['value'] = 300;
                }

                if (($metaTag['name'] == 'og:video') && (!empty($catalogProduct->video_url))) {
                    $payload['seo']['metaTags'][$idx]['value'] = $catalogProduct->video_url;
                }

            }

            // Insere/Atualiza as informações das MetaTags
            app(SeoPageRepository::class)
                ->syncMetaTagsByProperty($seoPage->seo_page_id, $payload['seo']['metaTags']);

        }

    }

    /**
     * Atualiza um grupo de atributos do produto
     * @param int $productId
     * @param int $attributeSetId
     * @return void
     */
    public static function updateAttributeSet(int $productId, int $attributeSetId): void
    {
        CatalogProductsRepository::updateAttributeSetProduct(
            productId:$productId,
            attributeSetId:$attributeSetId
        );
    }

    /**
     * Excluir um Produto do Sistema.
     * @param int $productId
     * @return void
     * @throws \Throwable
     */
    public static function deleteProduct(int $productId): void
    {

        // Exclui o produto definitivamente
        CatalogProductsRepository::deleteProduct($productId);

    }

}
