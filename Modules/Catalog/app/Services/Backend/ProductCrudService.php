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
use Idea\Framework\Repository\Catalog\Product\CatalogProductReadRepository;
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
    private function productAttributes($payload, $eavAttributeSet, $catalogProductBrand): array
    {

        $attributes = [
            'status_id' => $this->productStatusId(
                productQuantity: $payload['qty']
            ),
            'attribute_set_id' => $eavAttributeSet['attribute_set_id'],
            'brand_id' => $catalogProductBrand['brandId'],
            'product_type' => $payload['productType'],
            'sku' => $payload['productSku'],
            'name' => $payload['name'],
            'description' => $payload['description'],
            'short_description' => $payload['shortDescription'],
            'slug_key' => Str::slug($payload['name']),
            'qty' => $payload['qty'],
            'manufacturing_time' => $payload['manufacturingTime'] ?? 0,
            'weight' => $payload['dimensions']['weight'],
            'volume_weight' => self::calculateVolumeWeight(
                height: (float) $payload['dimensions']['height'],
                width: (float) $payload['dimensions']['width'],
                length: (float) $payload['dimensions']['length'],
            ),
            'height' => $payload['dimensions']['height'],
            'width' => $payload['dimensions']['width'],
            'length' => $payload['dimensions']['length'],
            'video_url' => $payload['videoUrl'],
            'ean' => $payload['ean']
        ];

        // Adiciona parent_id quando o produto é filho (configurável)
        if (isset($payload['parent_id'])) {
            $attributes['parent_id'] = $payload['parent_id'];
        }

        return $attributes;

    }

    /**
     * Valida os dados do produto
     * @param array $data
     * @return array
     */
    public function buildProductPayload(array $data): array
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
                return [];
            }

            // Monta um array com os dados para salvar o produto
            $payload = [
                'name' => $data['name'],
                'productType' => $data['product_type'],
                'productSku' => $data['sku'],
                'ean' => $data['product_type'] == 'simple' ? $data['ean'] : null,
                'description' => $data['description'],
                'shortDescription' => $data['short_description'],
                'videoUrl' => $data['video_url'],
                'manufacturingTime' => $data['manufacturing_time'],
                'qty' => $data['qty'],
                'dimensions' => [
                    'height' => $data['height'],
                    'length' => $data['length'],
                    'width' => $data['width'],
                    'weight' => $data['weight'],
                ],
                'prices' => [
                    'price' => $data['price'],
                    'finalPrice' => $data['final_price'],
                ],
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

            // Retorna os atributos do produto
            $attributes = EavAttributesRepository::getAttributesBySetId($eavAttribute['attribute_set_id'])->get();

            if ($attributes) {
                foreach ($attributes as $attribute) {
                    if (!$attribute['is_configurable']) {
                        if (!empty($data["attributes_{$attribute['attribute_code']}"])) {
                            $payload['attributes'][] = [
                                'attributeCode' => $attribute['attribute_code'],
                                'attributeValue' => $data["attributes_{$attribute['attribute_code']}"],
                            ];
                        }
                    }
                }
            }

            if (isset($data['images'])) {

                // Valida o array de imagens
                if (count($data['images']) == 0) {
                    $payload['images'] = [];
                } else {
                    foreach ($data['images'] as $image) {
                        $payload['images'][] = $image;
                    }
                }
            } else {
                $payload['images'] = [];
            }

            // Tags selecionadas no form (IDs): sempre presentes no payload do admin,
            // permitindo distinguir 'não enviado' de 'todas removidas' (array vazio)
            $payload['tags'] = array_map('intval', (array) ($data['tags'] ?? []));

            // Retorna as informações do produto salvas
            return $payload;

        }

        return [];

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

        if (empty($payload)) {
            throw new \InvalidArgumentException("Dados do payload vazios.");
        }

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

            // Retorna o produto base pelo SKU
            $product = $this->catalogProductsRepository->getBaseProduct($productSku);

            // Valida se existe imagens
            if (count($payload['images']) > 0)
                $processImage = true;

            // Cria os atributos de produto para inserir/atualizar
            $productAttributes = self::productAttributes(
                $payload,
                $attributeSet,
                $brand
            );

            // Usa updateOrCreate com SKU para evitar problemas de global scope de store
            $product = CatalogProduct::query()
                ->withoutGlobalScope('store')
                ->updateOrCreate(
                    attributes: ['sku' => $productAttributes['sku']],
                    values: $productAttributes
                );

            // Insere/Atualiza os Preços do produto
            app(CatalogProductPricesRepository::class)::updatePrices(
                productId: $product->product_id,
                attributes: [
                    'product_id' => $product->product_id,
                    'price' => $payload['prices']['price'] ?? 0,
                    'final_price' => $payload['prices']['finalPrice'] ?? 0
                ]
            );

            // Insere/Atualiza os atributos do produto
            $this->catalogProductAttributeService->saveProductAttributeValues(
                productId: $product->product_id,
                attributeSetId: $attributeSet['attribute_set_id'],
                payloadAttributes: $payload['attributes'] ?? []
            );

            // Salva os dados na SysUrlRewrite
            app(SysUrlRewriteRepository::class)->saveUrlRewrite([
                'request_path' => $productAttributes['slug_key'],
                'target_path' => 'product/' . $product->product_id,
                'target_type' => 'product',
                'is_system' => 1,
            ]);

            // stores
            if (!empty($payload['stores'])) {

                app(CatalogProductStoreRepository::class)->deleteProductStores($product->product_id);

                foreach ($payload['stores'] as $store) {
                    app(CatalogProductStoreRepository::class)->saveProductToStore(
                        storeHost: $store,
                        productId: $product->product_id
                    );
                }
            }

            // Vincula o produto à categoria
            app(CatalogCategoryProductService::class)->saveProductCategories(
                productId: $product->product_id,
                path: $attributeSet['attribute_set_name'],
                productSlug: $product->slug_key
            );

            // Retorna a ultima categoria do produto
            $eavAttributesCategory = app(CatalogCategoryProductService::class)->getCategoryByAttributeSetId(
                attributeSetId: $attributeSet['attribute_set_id']
            );

            if ($eavAttributesCategory) {

                // Salva a ultima categoria do produto
                app(CatalogProductCategoryRepository::class)->saveOrUpdate(
                    catalogProduct: $product,
                    attributes: [
                        'category_name' => $eavAttributesCategory->category,
                        'slug_key' => $eavAttributesCategory->slug_key
                    ]
                );

                // Tag do produto baseada na última categoria
                $categoryTag = app(CatalogProductTagRepository::class)->firstOrCreateByName(
                    $eavAttributesCategory->category
                );

            }

            // Tags explícitas do payload (form do admin ou API)
            if (array_key_exists('tags', $payload)) {

                // Sincroniza o conjunto completo (insere e remove)
                app(CatalogProductsRepository::class)->syncProductTags(
                    productId: $product->product_id,
                    tagIds: array_merge(
                        (array) $payload['tags'],
                        isset($categoryTag) ? [$categoryTag->tag_id] : []
                    )
                );

            } elseif (isset($categoryTag)) {

                // Sem tags explícitas: apenas garante a tag da categoria
                app(CatalogProductsRepository::class)->syncTags(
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
     * Cria produtos filhos (variações) para um produto configurável em massa.
     * Gera um registro em catalog_product para cada combinação de atributos configuráveis.
     * @param int $parentId
     * @param array $combinations Array de combinações, cada uma com 'sku', 'attribute_values' (array attribute_id => option_value), 'price', 'stock', 'ean'
     * @return void
     * @throws \Throwable
     */
    public function createConfigurableChildren(int $parentId, array $combinations): void
    {

        DB::beginTransaction();

        try {

            // Busca o produto pai para herdar dados
            $parent = app(CatalogProductReadRepository::class)->getData()
                ->withoutGlobalScope('store')
                ->where('catalog_product.product_id', '=', $parentId)
                ->first();

            if (!$parent) {
                throw new \InvalidArgumentException("Produto pai {$parentId} não encontrado.");
            }

            foreach ($combinations as $combination) {

                // Cria o payload do produto
                $productPayload = self::buildProductPayload($parent->toArray());

                $sku = $combination['sku'] ?? null;
                if (blank($sku)) {
                    throw new \InvalidArgumentException('SKU é obrigatório para cada combinação.');
                }

                // Verifica se o SKU do produto filho já existe
                $existingChild = CatalogProduct::query()
                    ->withoutGlobalScope('store')
                    ->where('sku', '=', $sku)
                    ->first();

                // Todos os produtos "filhos" devem ser simple
                $productPayload['productType'] = 'simple';
                $productPayload['parent_id'] = $parentId;
                $productPayload['productSku'] = $sku;

                // Sobrescreve preço, estoque e EAN com os valores da combinação, se fornecidos
                if (isset($combination['price'])) {
                    $productPayload['prices']['price'] = $combination['price'];
                    $productPayload['prices']['finalPrice'] = $combination['price'];
                }
                if (isset($combination['stock'])) {
                    $productPayload['qty'] = $combination['stock'];
                }
                if (isset($combination['ean'])) {
                    $productPayload['ean'] = $combination['ean'];
                }

                if ($existingChild) {

                    // Se já existe sendo filho deste produto, atualiza preço/estoque/EAN
                    if ($existingChild->parent_id === $parentId) {
                        // Cria o produto
                        self::saveOrUpdate($sku, $productPayload);

                        dd(
                            $sku,
                            $productPayload
                        );

                        // Atualiza preço, estoque e EAN diretamente
                        app(CatalogProductPricesRepository::class)->updatePrices(
                            productId: $existingChild->product_id,
                            attributes: [
                                'product_id' => $existingChild->product_id,
                                'price' => $productPayload['prices']['price'] ?? 0,
                                'final_price' => $productPayload['prices']['finalPrice'] ?? 0
                            ]
                        );

                        CatalogProduct::query()
                            ->withoutGlobalScope('store')
                            ->where('product_id', '=', $existingChild->product_id)
                            ->update([
                                'qty' => $productPayload['qty'] ?? 0,
                                'ean' => $productPayload['ean'] ?? null,
                                'updated_at' => now(),
                            ]);

                    } else {

                        // SKU existe mas não é filho deste produto: erro
                        throw new \InvalidArgumentException("SKU {$sku} já existe no sistema.");

                    }

                } else {

                    // Filho novo: cria
                    $productPayload['productSku'] = $sku;

                    // Cria o produto
                    self::saveOrUpdate($sku, $productPayload);

                }

            }

            DB::commit();
        } catch (\Throwable $e) {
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
