<script setup lang="ts">
import FrontendLayout from '@layouts/FrontendLayout.vue'
import {Link} from '@inertiajs/vue3'
import {route} from 'ziggy-js'
import ProductImagesComponent from '../components/ProductImagesComponent.vue'
import ProductPriceComponent from "../components/ProductPriceComponent.vue";
import type {Product} from '../composables/product'

const props = defineProps<{
    title: string
    product: Product
}>()

console.log(props.product)

</script>

<template>
    <FrontendLayout layout="1column">

        <div class="product-view">

            <div class="product-name">
                <h1>{{ props.product.name }}</h1>
            </div>

            <div class="product-essential">
                <form :action="route('checkout.addTo')" method="post">
                    <input type="hidden" name="product_id" :value="props.product.productId">


                    <div class="flex flex-col lg:flex-row gap-8">

                        <!-- Product Image -->
                        <div class="product-img-box lg:w-9/12 w-full">
                            <ProductImagesComponent :product="props.product"/>
                        </div>

                        <!-- ProductShop -->
                        <div class="product-shop lg:w-3/12 w-full">
                            <div class="short-description">
                                <div v-html="props.product.shortDescription"></div>
                            </div>
                            <div class="is-divider"></div>

                            <h2>Prices</h2>
                            <ProductPriceComponent :prices="{
                                price_id: props.product.product_id,
                                price: props.product.price,
                                final_price: props.product.final_price,
                                has_pix_discount: props.product.has_pix_discount  // <- adicione esse campo no backend se tiver
                              }" />


                            <div class="product-brand mt-4">
                                <Link :href="`/brand/${props.product.brandSlug}`">
                                    <strong>{{ props.product.brandName }}</strong> - Ver todos os produtos desta marca
                                </Link>
                            </div>

                            <div class="actions mt-6">
                                <div v-if="props.product.stockStatusKey === 'in-stock'">
                                    <div class="add-to-cart">
                                        <label for="qty">Qtd:</label>
                                        <div class="qty-container">
                                            <input type="text" name="qty" id="qty" value="1" title="Qtd" class="input-text qty">
                                        </div>
                                        <button type="submit" id="product-addtocart-button" class="btn btn-default btn-cart"
                                                data-original-title="Adicionar ao carrinho" rel="tooltip">
                                            Adicionar ao carrinho
                                        </button>
                                        <ul class="add-to-links mt-3">
                                            <li class="add-to-favorites">

                                            </li>
                                        </ul>
                                    </div>
                                </div>
                                <div v-else>
                                    <div class="p-4 bg-yellow-100 border border-yellow-300 text-yellow-800 rounded-lg"
                                         role="alert">
                                        <div class="flex items-start gap-3">
                                            <svg class="flex-shrink-0 mt-1" width="24" height="24" role="img"
                                                 aria-label="Warning:">
                                                <use xlink:href="#exclamation-triangle-fill"/>
                                            </svg>
                                            <div class="flex-1">
                                                <p class="font-semibold text-base">Produto indisponível no momento</p>
                                                <p class="text-sm mt-1">
                                                    Este item está temporariamente fora de estoque, mas podemos
                                                    verificar disponibilidade, prazos ou até uma alternativa para você.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="advisored mt-6">
                                    <h3 style="text-align: center;"><strong>Ambiente de demonstração!</strong></h3>
                                    <p>O ArtsaShop é um projeto de demonstração de uma plataforma de e-commerce. Os
                                        produtos apresentados nesta loja são utilizados exclusivamente para testes e
                                        apresentação das funcionalidades do sistema.</p>
                                    <p><strong>Atenção:</strong> Nenhuma compra realizada será efetivamente processada
                                        ou aprovada. Os dados e produtos exibidos neste ambiente têm finalidade
                                        exclusivamente demonstrativa.</p>
                                </div>

                                <div class="product_meta mt-6">
                                    <div class="sku_wrapper">
                                        <span class="sku">{{ props.product.sku }}</span>
                                    </div>

                                </div>


                            </div>

                        </div>

                    </div>


                </form>
            </div>

        </div>
    </FrontendLayout>
</template>

<style scoped>
/* Lightbox fade transitions */
.lightbox-enter-active,
.lightbox-leave-active {
    transition: opacity 0.3s ease;
}

.lightbox-enter-from,
.lightbox-leave-to {
    opacity: 0;
}

/* Garante que o Teleport não herde estilos scoped do componente pai */
:deep(.lightbox-enter-active),
:deep(.lightbox-leave-active) {
    transition: opacity 0.3s ease;
}

:deep(.lightbox-enter-from),
:deep(.lightbox-leave-to) {
    opacity: 0;
}

/* Melhora a experiência de zoom */
.product-image img {
    user-select: none;
    -webkit-user-drag: none;
}

/* Scroll suave nas miniaturas */
.product-thumbnails::-webkit-scrollbar {
    height: 4px;
}

.product-thumbnails::-webkit-scrollbar-thumb {
    background-color: #d1d5db;
    border-radius: 2px;
}

.product-thumbnails::-webkit-scrollbar-thumb:hover {
    background-color: #9ca3af;
}
</style>
