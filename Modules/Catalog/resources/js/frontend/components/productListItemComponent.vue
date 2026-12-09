<script setup lang="ts">
import type {ProductListItemProps} from '../composables/productList'
import ProductPriceComponent from '../components/ProductPriceComponent.vue'
import {Link} from "@inertiajs/vue3";

defineProps<ProductListItemProps>()

</script>

<template>
    <div class="item">
        <div class="item-inner">

            <Link :href="product['slug_key']" :title="product['name']" class="product-image">
                <img :src="product['image']" />
            </Link>

            <div class="free-shipp">
                <div class="discount-badge">-10% de desconto no PIX</div>
                Frete Grátis
            </div>

            <div class="product-category">
                <a :href="product['category']['categorySlug']">{{ product['category']['categoryName'] }}</a>
            </div>

            <h2 class="product-name">
                <Link :href="product['slug_key']" title="product['name']">{{ product['name'] }}</Link>
            </h2>

            <div class="brand-name">
                <Link :href="product['brand']['brand_key']">{{ product['brand']['brand_name'] }}</Link>
            </div>

            <div v-if="product['status_key'] == 'in-stock'">

                <div class="actions">
                    <ul class="add-to-links">
                        <li class="add-to-cart">
                            <button type="button" class="button btn-cart-page" data-original-title="Adicionar ao carrinho" rel="tooltip" data-product-id="product['product_id']">Adicionar ao carrinho</button>
                        </li>
                        <li class="add-to-favorites">

                        </li>
                    </ul>
                </div>

            </div>

            <div v-if="product['status_key'] != 'in-stock'" class="availability out-of-stock">
                <span>Sem estoque</span>
            </div>

            <ProductPriceComponent :prices="{
                price_id: product.product_id,
                price: product.price,
                final_price: product.final_price,
                has_pix_discount: product.has_pix_discount  // <- adicione esse campo no backend se tiver
              }" />
        </div>
    </div>

</template>

<style scoped>

</style>
