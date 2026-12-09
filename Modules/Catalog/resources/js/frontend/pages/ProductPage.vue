<script setup lang="ts">
import FrontendLayout from '@layouts/FrontendLayout.vue'
import {Link, usePage} from "@inertiajs/vue3";
import {Product} from '../composables/product'
import {route} from 'ziggy-js'

const page = usePage()

defineProps<{
    title: string
    product: Product[]
}>()

</script>

<template>
    <FrontendLayout layout="1column">
        <div class="product-view">
            <div class="product-name">
                <h1>{{ product['name'] }}</h1>
            </div>

            <div class="product-essential">
                <form :action="route('checkout.addTo')" :method="post">
                    <input type="hidden" name="product_id" :value="product['product_id']">
                    <div class="product-img-box lg:w-9/12 w-full">

                    </div>
                    <div class="product-shop lg:w-3/12 w-full">
                        <div class="short-description">
                            <div v-html="product['short_description']"></div>
                        </div>
                        <div class="is-divider"></div>

                        <div class="product-brand mt-4">
                            <Link :href="product['brand_key']"><strong>{{product['brand_name']}}</strong> - Ver todos os produtos desta marca</Link>
                        </div>

                        <div class="actions mt-6">
                            <div v-if="product['status_key'] == 'in-stock'">
                                <div class="add-to-cart">
                                    <label for="qty">Qtd:</label>
                                    <div class="qty-container">
                                        <input type="text" name="qty" id="qty" value="1" title="Qtd" class="input-text qty">

                                    </div>
                                    <button type="submit" id="product-addtocart-button" class="button btn-cart" data-original-title="Adicionar ao carrinho" rel="tooltip"><span><span>Adicionar ao carrinho</span></span></button>
                                    <ul class="add-to-links mt-3">
                                        <li class="add-to-favorites">

                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <div v-else>
                                <div class="p-4 bg-yellow-100 border border-yellow-300 text-yellow-800 rounded-lg" role="alert">
                                    <div class="flex items-start gap-3">
                                        <svg class="flex-shrink-0 mt-1" width="24" height="24" role="img" aria-label="Warning:">
                                            <use xlink:href="#exclamation-triangle-fill"/>
                                        </svg>
                                        <div class="flex-1">
                                            <p class="font-semibold text-base">Produto indisponível no momento</p>
                                            <p class="text-sm mt-1">
                                                Este item está temporariamente fora de estoque, mas podemos verificar disponibilidade, prazos ou até uma alternativa para você.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="advisored mt-6">
                                <h3 style="text-align: center;"><strong>Ambiente de demonstração!</strong></h3>
                                <p>O ArtsaShop é um projeto de demonstração de uma plataforma de e-commerce. Os produtos apresentados nesta loja são utilizados exclusivamente para testes e apresentação das funcionalidades do sistema.</p>
                                <p><strong>Atenção:</strong> Nenhuma compra realizada será efetivamente processada ou aprovada. Os dados e produtos exibidos neste ambiente têm finalidade exclusivamente demonstrativa.</p>
                            </div>

                            <div class="product_meta mt-6">
                                <div class="sku_wrapper">
                                    <span class="sku">{{ product['sku'] }}</span>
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

</style>
