<script setup lang="ts">
import type {ProductList} from './composables/productList'
import ProductListItemComponent from './components/productListItemComponent.vue'

defineProps<{
    title: string
    featuredProducts: ProductList[]

}>()
</script>

<template>
    <section id="featured" class="product-block mb-12" aria-labelledby="featured-title">
        <div class="page-title title-buttons category">
            <h2>{{ title }}</h2>
        </div>
        <div class="category-products">
            <div class="products-grid grid grid-cols-2 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 md:gap-6">
                <ProductListItemComponent
                    v-for="product in featuredProducts"
                    :key="product.product_id"
                    :product="product"
                />
            </div>
        </div>

    </section>

</template>

<style scoped>

</style>
