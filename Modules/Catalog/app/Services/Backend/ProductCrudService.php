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

namespace Modules\Catalog\Services\Backend;

use App\Models\CatalogProduct;
use Idea\Framework\Repository\Catalog\Brand\CatalogProductBrandRepository;
use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Idea\Framework\Repository\Catalog\Category\CatalogProductCategoryRepository;
use Idea\Framework\Repository\Catalog\Prices\CatalogProductPricesRepository;
use Idea\Framework\Repository\Catalog\Store\CatalogProductStoreRepository;
use Idea\Framework\Repository\Catalog\Tags\CatalogProductTagRepository;
use Idea\Framework\Repository\Eav\EavAttributeSetRepository;
use Idea\Framework\Repository\Eav\EavAttributesRepository;
use Idea\Framework\Repository\System\SysStoreRepository;
use Idea\Framework\Repository\System\SysUrlRewriteRepository;
use Idea\Framework\Services\ServiceCache;
use Idea\Framework\Utils;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Brands\Services\CatalogProductBrandService;
use Modules\Catalog\Concerns\ProductApi;
use Modules\Catalog\Jobs\ProcessCatalogProductQueue;
use Modules\Catalog\Services\CatalogCategoryProductService;
use Modules\Catalog\Services\CatalogProductService;
use Modules\Catalog\Services\Media\CatalogProductMediaService;
use Modules\Catalog\Services\Queue\CatalogProductQueueService;
use Modules\Eav\Services\EavAttributeSetService;
use Throwable;

class ProductCrudService extends CatalogProductService
{

    use ProductApi;

    public function __construct(
        protected CatalogProductQueueService     $catalogProductQueueService,
        protected CatalogProductMediaService     $catalogProductMediaService,
        protected CatalogProductAttributeService $catalogProductAttributeService,
        protected ServiceCache                   $serviceCache,

        protected CatalogProductsRepository      $catalogProductsRepository

    )
    {
        parent::__construct($serviceCache);
    }

    /**
     * Calcula o peso cubado: (altura × largura × comprimento) / fator
     * @param float $height
     * @param float $width
     * @param float $length
     * @param int|null $factor
     * @return float
     */
    public static function calculateVolumeWeight(float $height, float $width, float $length, ?int $factor = null): float
    {

        // Fator configurável no admin (catalog/general/cubed_weight)
        $factor ??= intval(getConfigData('catalog/general/cubed_weight'));

        // Fallback quando a configuração não existe ou é inválida
        if ($factor <= 0) {
            $factor = 5000;
        }

        return Utils::roundUp(
            ($height * $width * $length) / $factor,
            4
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
    private function productPayload($payload, $payloadSku, $eavAttributeSet, $catalogProductBrand): array
    {

        return [
            'status_id' => $this->productStatusId(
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
            'volume_weight' => self::calculateVolumeWeight(
                height: (float) $payloadSku['dimensions']['height'],
                width: (float) $payloadSku['dimensions']['width'],
                length: (float) $payloadSku['dimensions']['length'],
            ),
            'height' => $payloadSku['dimensions']['height'],
            'width' => $payloadSku['dimensions']['width'],
            'length' => $payloadSku['dimensions']['length'],
            'video_url' => $payload['videoUrl'],
            'ean' => $payloadSku['ean']
        ];

    }

    /**
     * Valida os dados do produto
     * @param array $data
     * @return \App\Models\CatalogProduct|null
     * @throws \Throwable
     */
    public function saveCatalogProduct(array $data): ?CatalogProduct
    {

        if (isset($data['sku'])) {

            // Retorna a Marca do produto
            $catalogProductBrand = CatalogProductBrandRepository::getBrand($data['brand_id']);

            // Retorna o Grupo de Atributos
            $eavAttribute = EavAttributeSetRepository::getAttributeSet(
                (int) ($data['attribute_set_id'] ?? 0)
            );

            // Interrompe quando o Grupo de Atributos não existe
            if (empty($eavAttribute)) {
                return null;
            }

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

            // Tags selecionadas no form (IDs): sempre presentes no payload do admin,
            // permitindo distinguir 'não enviado' de 'todas removidas' (array vazio)
            $payload['tags'] = array_map('intval', (array) ($data['tags'] ?? []));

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
     * Insere/atualiza um produto
     * @param string $productSku
     * @param array $payload
     * @return \App\Models\CatalogProduct|null
     * @throws \Throwable
     */
    public function saveOrUpdate(string $productSku, array $payload): ?CatalogProduct
    {

        DB::beginTransaction();

        try {

            // Define se irá processar as imagens do produto
            $processImage = false;

            $attributeSet = EavAttributeSetService::saveAttributeSet($payload['attributeSet'] ?? null);
            if (!$attributeSet) {
                DB::rollBack();
                return null;
            }

            $brandName = data_get($payload, 'brand.brandName');
            if (!$brandName) {
                DB::rollBack();
                return null;
            }

            $brand = CatalogProductBrandService::saveBrands([
                'brandName' => $brandName,
                'brandKey' => Str::slug($brandName),
            ]);

            if (!$brand) {
                DB::rollBack();
                return null;
            }

            $product = $this->catalogProductsRepository->getBaseProduct($productSku);

            foreach ($payload['skus'] as $skuData) {

                // Valida se existe imagens
                if (count($skuData['images']) > 0)
                    $processImage = true;

                // Cria os atributos de produto
                $attributes = self::productPayload(
                    $payload,
                    $skuData,
                    $attributeSet,
                    $brand
                );

                if (!$product) {
                    $product = $this->catalogProductsRepository->create($attributes);
                } else {
                    $product = $this->catalogProductsRepository->updateProduct($product->product_id, $attributes);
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
                $this->catalogProductAttributeService->saveProductAttributeValues(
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

                // Tag do produto baseada na última categoria
                $categoryTag = CatalogProductTagRepository::firstOrCreateByName(
                    $eavAttributesCategory->category
                );

            }

            // Tags explícitas do payload (form do admin ou API)
            if (array_key_exists('tags', $payload)) {

                // Sincroniza o conjunto completo (insere e remove)
                CatalogProductsRepository::syncProductTags(
                    productId: $product->product_id,
                    tagIds: array_merge(
                        (array) $payload['tags'],
                        isset($categoryTag) ? [$categoryTag->tag_id] : []
                    )
                );

            } elseif (isset($categoryTag)) {

                // Sem tags explícitas: apenas garante a tag da categoria
                CatalogProductsRepository::syncTags(
                    $product->product_id,
                    $categoryTag->tag_name
                );

            }

            // Vincula as imagens ao Produto
            if ($processImage)
                $this->catalogProductMediaService->processImages(
                    images: $skuData['images'] ?? [],
                    catalogProduct: $product
                );

            DB::commit();

            // Vincula as informações de SEO do produto
            if (!empty($payload['seo'])) {
                app(ProductSeoService::class)->saveSeo($product, $payload);
            }

            $this->catalogProductMediaService->processAllImages(
                catalogProduct: $product
            );

            // fila (fora da transação)
            $this->catalogProductQueueService->addToQueue(
                productId: $product->product_id,
                productSku: $product->sku,
                productJson: json_encode($payload)
            );

            // Dispatch do Queue
            ProcessCatalogProductQueue::dispatch();

            // Limpa o cache relativo a produtos e categorias
            $this->serviceCache
                ->forgetByKeyList([
                    "product_page_$product->product_id",
                    "product_images_component_$product->product_id"
                ])
                ->forgetByTags([
                    'catalog_category'
                ]);

            return CatalogProductsRepository::getProductById($product->product_id);

        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;

        }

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
        app(CatalogProductsRepository::class)->deleteProduct($productId);

        // Limpa os caches do produto e das listagens
        app(ServiceCache::class)
            ->forgetByKeyList([
                "product_page_$productId",
                "product_images_component_$productId",
            ])
            ->forgetByTags([
                'catalog_products',
                'catalog_category',
            ]);

    }

}
