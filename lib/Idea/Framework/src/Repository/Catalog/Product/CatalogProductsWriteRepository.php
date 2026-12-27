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
declare(strict_types=1);

namespace Idea\Framework\Repository\Catalog\Product;

use App\Models\CatalogProduct;
use Idea\Framework\Repository\AbstractRepository;
use Idea\Framework\Repository\Catalog\Attribute\CatalogProductAttributeRepository;
use Idea\Framework\Repository\Catalog\Category\CatalogCategoryProductRepository;
use Idea\Framework\Repository\Catalog\Category\CatalogProductCategoryRepository;
use Idea\Framework\Repository\Catalog\Media\CatalogProductMediaRepository;
use Idea\Framework\Repository\Catalog\Prices\CatalogProductPricesRepository;
use Idea\Framework\Repository\Catalog\Queue\CatalogProductQueueRepository;
use Idea\Framework\Repository\Catalog\Store\CatalogProductStoreRepository;
use Idea\Framework\Repository\Catalog\Tags\CatalogProductTagRepository;
use Idea\Framework\Repository\Seo\SeoPageRepository;
use Idea\Framework\Repository\System\SysUrlRewriteRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CatalogProductsWriteRepository extends AbstractRepository
{

    protected static $model = CatalogProduct::class;

    /**
     * Metodo usado para alterar o grupo de atributos de um produto
     * @param int $productId
     * @param int $attributeSetId
     * @return void
     */
    public function updateAttributeSetProduct(int $productId, int $attributeSetId): void
    {
        // Retorna os dados do produto
        $catalogProduct = self::loadModel()::query()->find($productId);

        // Interrompe quando o produto não existe
        if (!$catalogProduct) {
            return;
        }

        // Altera o Grupo de atributos do produto
        $catalogProduct->update([
            'attribute_set_id' => $attributeSetId
        ]);

    }


    /**
     * Metodo responsavel por alterar o grupo de atributos de um produto
     * @param int $productId
     * @param int $attributeSetId
     * @return void
     */
    public function updateAttributeSet(int $productId, int $attributeSetId): void
    {

        // Retorna os dados do produto
        $catalogProduct = self::loadModel()::query()
            ->where(
                column: 'product_id',
                operator: '=',
                value: $productId
            );

        // Atualiza o grupo de atributos do produto
        $catalogProduct->update([
            'attribute_set_id' => $attributeSetId
        ]);

    }

    /**
     * Atualiza a marca de um produto.
     * @param int $productId
     * @param int $brandId
     * @return void
     */
    public function updateProductBrand(int $productId, int $brandId): void
    {
        self::loadModel()::query()
            ->where('product_id', '=', $productId)
            ->update(['brand_id' => $brandId]);
    }

    /**
     * Atualiza a imagem principal e o thumbnail de um produto.
     * @param int $productId
     * @param string|null $image
     * @param string|null $thumbnail
     * @return void
     */
    public function updateProductImage(int $productId, ?string $image, ?string $thumbnail): void
    {
        self::loadModel()::query()
            ->where('product_id', '=', $productId)
            ->update([
                'image' => $image,
                'thumbnail' => $thumbnail,
            ]);
    }

    /**
     * Atualiza um produto na base de dados
     * @param int $id
     * @param array $attributes
     * @return CatalogProduct|null
     * @throws \Exception
     */
    public function updateProduct(int $id, array $attributes = []): ?CatalogProduct
    {
        // Validação: SKU obrigatório para updateOrCreate
        if (empty($attributes['sku'])) {
            throw new \InvalidArgumentException('SKU é obrigatório para atualizar o produto');
        }

        try {
            /** @var Model $model */
            $model = self::loadModel()::query()->updateOrCreate(
                attributes: ['product_id' => $id],
                values: $attributes
            );

            // Garante que o retorno seja do tipo CatalogProduct
            return $model instanceof CatalogProduct ? $model : null;

        } catch (\Exception $e) {
            // Log do erro para debugging
            Log::error('Erro ao atualizar produto', [
                'product_id' => $id,
                'sku' => $attributes['sku'],
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Lança a exceção para o handler global do Laravel
            throw $e;
        }
    }

    /**
     * Exclui um produto e todos os seus dados relacionados.
     * @param int $productId
     * @return void
     * @throws \Throwable
     */
    public function deleteProduct(int $productId): void
    {
        DB::beginTransaction();

        try {
            // 1. URL Rewrites (target_type=product, target_path=product/{id})
            app(SysUrlRewriteRepository::class)->deleteByTarget(
                targetType: 'product',
                targetPath: 'product/' . $productId
            );

            // 2. Media/Imagens do produto
            app(CatalogProductMediaRepository::class)->deleteImagesProduct($productId);

            // 3. Relacao Produto <-> Loja (multi-store)
            app(CatalogProductStoreRepository::class)->deleteByProductId($productId);

            // 4. Tags do produto
            app(CatalogProductTagRepository::class)->deleteProductTags($productId);

            // 5. Queue de processamento
            app(CatalogProductQueueRepository::class)->deleteQueue($productId);

            // 6. Relacao Categoria <-> Produto (N:M)
            app(CatalogCategoryProductRepository::class)->deleteByProductId($productId);

            // 7. Produto-Categoria principal (se existir tabela separada)
            app(CatalogProductCategoryRepository::class)->deleteByProductId($productId);

            // 8. Preços do produto
            app(CatalogProductPricesRepository::class)->deleteByProductId($productId);

            // 9. Atributos EAV do produto
            app(CatalogProductAttributeRepository::class)->deleteByProductId($productId);

            // 10. SEO Pages (object=product, object_id=productId)
            // As tabelas filhas (meta_tags, images, link_tags) sao limpas via FK CASCADE
            app(SeoPageRepository::class)->deleteByObject(
                object: 'product',
                objectId: (string) $productId
            );

            // 11. Por fim, exclui o produto.
            // Sem o global scope de loja: os dados relacionados já foram removidos
            // e o produto não pode ficar órfão quando o admin está em outra loja.
            self::loadModel()::query()
                ->withoutGlobalScope('store')
                ->where('product_id', '=', $productId)
                ->delete();

            DB::commit();

        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }


    /**
     * Exclui os produtos de um grupo de atributos e seus dados relacionados.
     * @param int $eavAttributeSetId
     * @return void
     * @throws \Throwable
     */
    public function deleteByAttributeSet(int $eavAttributeSetId): void
    {
        // Exclui os produtos pelo ID do grupo de atributo
        // Sem o global scope de loja: produtos de outras lojas também devem ser encontrados.
        $catalogProducts = self::loadModel()::query()
            ->withoutGlobalScope('store')
            ->where('attribute_set_id', '=', $eavAttributeSetId)
            ->get();

        foreach ($catalogProducts as $catalogProduct) {
            try {
                $this->deleteProduct(
                    productId: (int) $catalogProduct->product_id
                );
            } catch (\Throwable $e) {
                Log::error(
                    'Erro ao excluir produto por grupo de atributos',
                    [
                        'attribute_set_id' => $eavAttributeSetId,
                        'product_id' => $catalogProduct->product_id,
                        'message' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]
                );
                throw $e;
            }
        }
    }

}
