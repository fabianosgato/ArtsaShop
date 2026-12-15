<!-- Modules/Catalog/resources/js/frontend/components/ProductPriceComponent.vue -->
<script setup lang="ts">
import type {ProductPrices} from '../composables/productPrice'
import {useProductPrice} from '../composables/useProductPrice'

const props = defineProps<{
    prices: ProductPrices
}>()

const { showPixPrice, showRegularPrice, showSalePrice, originalPrice, finalPrice, pixPrice, priceId } = useProductPrice(props.prices)

console.log(originalPrice)
</script>

<template>
    <div class="price-box">
        <div v-if="showPixPrice" class="space-y-1">
            <p class="old-price"><span class="price" :id="`old-price-${priceId}`">{{ originalPrice }}</span></p>
            <p class="special-price"><span class="price">{{ pixPrice }} <span class="discount">no PIX</span></span></p>
        </div>
        <span v-else-if="showRegularPrice" class="regular-price" :id="`product-price-${priceId}`"><span class="price">{{ originalPrice }}</span></span>
        <div v-else class="space-y-1">
            <p class="old-price"><span class="price" :id="`old-price-${priceId}`">{{ originalPrice }}</span></p>
            <p class="special-price"><span class="price">{{ finalPrice }}</span></p>
        </div>
    </div>
</template>
