<script setup lang="ts">
import {computed, onMounted, ref} from 'vue'
import {Link, usePage} from '@inertiajs/vue3'
import {route} from 'ziggy-js'
import FrontendLayout from '@layouts/FrontendLayout.vue'
import {useCartStore} from '../composables/Cart'

const page = usePage()
const cartStore = useCartStore()
const sessionError = ref<string | null>(null)

// Buscar carrinho ao montar
onMounted(() => {
    cartStore.load()

    // Verificar erro de sessão (via Inertia flash messages)
    if (page.props.errors?.error) {
        sessionError.value = page.props.errors.error
    }
})

// Getters reativos do store
const items = computed(() => cartStore.items)
const subtotal = computed(() => cartStore.subtotal)
const grandTotal = computed(() => cartStore.grand_total)
const discountAmount = computed(() => cartStore.discount_amount)
const paymentMethod = computed(() => cartStore.payment_method)
const isEmpty = computed(() => cartStore.is_empty)
const loading = computed(() => cartStore.loading)

const subtotalFmt = computed(() =>
    new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(subtotal.value)
)

const grandTotalFmt = computed(() =>
    new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(grandTotal.value)
)

const discountAmountFmt = computed(() =>
    new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(discountAmount.value)
)

// Formatar preço
const formatPrice = (value: number): string => {
    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL'
    }).format(value)
}

// Atualizar quantidade
const updateQty = async (productId: number, qty: number) => {
    if (qty <= 0) return removeItem(productId)
    await cartStore.updateQty(productId, qty)
}

// Diminuir quantidade
const decreaseQty = (productId: number, currentQty: number) => {
    updateQty(productId, currentQty - 1)
}

// Aumentar quantidade
const increaseQty = (productId: number, currentQty: number) => {
    updateQty(productId, currentQty + 1)
}

// Remover item
const removeItem = async (productId: number) => {
    await cartStore.remove(productId)
}

// Limpar carrinho
const clearCart = async () => {
    await cartStore.clear()
}

// Verificar se tem desconto PIX
const hasPixDiscount = computed(() =>
    paymentMethod.value === 'pix' && discountAmount.value > 0
)

const closeError = () => {
    sessionError.value = null
}
</script>

<template>
    <FrontendLayout layout="1column">
        <div class="cart">
            <div class="page-title title-buttons">
                <h1>Carrinho de compras</h1>
            </div>

            <!-- Error message from session -->
            <div v-if="sessionError" class="mb-6 p-4 rounded bg-red-100 text-red-700 text-sm flex items-center justify-between">
                {{ sessionError }}
                <button @click="closeError" class="text-red-500 hover:text-red-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Carrinho com itens -->
            <form v-if="!isEmpty" @submit.prevent class="max-w-10xl max-lg:max-w-4xl mx-auto p-1">
                <div class="grid lg:grid-cols-3 gap-4 relative mt-6">

                    <!-- Bloco do carrinho -->
                    <div class="lg:col-span-2 space-y-4">

                        <div
                            v-for="item in items"
                            :key="item.product_id"
                            class="p-6 bg-white shadow-sm border border-gray-300 relative product-item"
                        >
                            <div class="flex items-center max-sm:flex-col gap-4 max-sm:gap-6">
                                <!-- Imagem do produto -->
                                <div class="w-52 h-52 shrink-0">
                                    <Link
                                        :href="route('product.show', item.product.slug_key)"
                                        :title="item.product.name"
                                    >
                                        <img
                                            class="w-full h-full object-contain"
                                            :src="item.product.image"
                                            :alt="item.product.name"
                                        />
                                    </Link>
                                </div>

                                <!-- Informações do produto -->
                                <div class="sm:border-l sm:pl-4 sm:border-gray-300 w-full">
                                    <h3 class="text-base">{{ item.product.name }}</h3>
                                    <ul class="mt-4 text-sm text-slate-500 font-medium space-y-2">
                                        <li>{{ item.product.sku }}</li>
                                        <li>
                                            <span class="cart-price">
                                                Preço unitário:
                                                <span class="price">{{ formatPrice(item.price) }}</span>
                                            </span>
                                        </li>
                                        <li>
                                            <Link
                                                :href="route('product.show', item.product.slug_key)"
                                                class="text-blumine-600"
                                            >
                                                Ver Produto
                                            </Link>
                                        </li>
                                    </ul>
                                    <hr class="border-gray-300 my-4"/>

                                    <div class="flex items-center justify-between flex-wrap gap-4">
                                        <div class="flex items-center gap-4 cart-qty" :data-product-id="item.product_id">
                                            <h4 class="text-sm font-semibold text-slate-900">Qtd:</h4>

                                            <!-- Diminuir quantidade -->
                                            <button
                                                type="button"
                                                @click="decreaseQty(item.product_id, item.qty)"
                                                class="qty-decrease flex items-center justify-center w-[18px] h-[18px] bg-blue-600 outline-none rounded-sm cursor-pointer hover:bg-blue-700 transition-colors"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-2 fill-white" viewBox="0 0 124 124">
                                                    <path d="M112 50H12C5.4 50 0 55.4 0 62s5.4 12 12 12h100c6.6 0 12-5.4 12-12s-5.4-12-12-12z" data-original="#000000"></path>
                                                </svg>
                                            </button>

                                            <span class="cart-item-qty font-semibold text-base leading-[16px]">{{ item.qty }}</span>

                                            <!-- Aumentar quantidade -->
                                            <button
                                                type="button"
                                                @click="increaseQty(item.product_id, item.qty)"
                                                class="qty-increase flex items-center justify-center w-[18px] h-[18px] bg-blue-600 outline-none rounded-sm cursor-pointer hover:bg-blue-700 transition-colors"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-2 fill-white" viewBox="0 0 42 42">
                                                    <path d="M37.059 16H26V4.941C26 2.224 23.718 0 21 0s-5 2.224-5 4.941V16H4.941C2.224 16 0 18.282 0 21s2.224 5 4.941 5H16v11.059C16 39.776 18.282 42 21 42s5-2.224-5-4.941V26h11.059C39.776 26 42 23.718 42 21s-2.224-5-4.941-5z" data-original="#000000"></path>
                                                </svg>
                                            </button>
                                        </div>

                                        <div class="flex items-center gap-4">
                                            <h4 class="text-base font-semibold text-slate-900">{{ formatPrice(item.subtotal) }}</h4>

                                            <!-- Remover item -->
                                            <button
                                                type="button"
                                                @click="removeItem(item.product_id)"
                                                class="btn-remove-item relative"
                                                :data-product-id="item.product_id"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg"
                                                     class="w-5 cursor-pointer shrink-0 fill-gray-400 hover:fill-red-500 transition-colors"
                                                     viewBox="0 0 320.591 320.591">
                                                    <path d="M30.391 318.583a30.37 30.37 0 0 1-21.56-7.288c-11.774-11.844-11.774-30.973 0-42.817L266.643 10.665c12.246-11.459 31.462-10.822 42.921 1.424 10.362 11.074 10.966 28.095 1.414 39.875L51.647 311.295a30.366 30.366 0 0 1-21.256 7.288z" data-original="#000000"></path>
                                                    <path d="M287.9 318.583a30.37 30.37 0 0 1-21.257-8.806L8.83 51.963C-2.078 39.225-.595 20.055 12.143 9.146c11.369-9.736 28.136-9.736 39.504 0l259.331 257.813c12.243 11.462 12.876 30.679 1.414 42.922-.456.487-.927.958-1.414 1.414a30.368 30.368 0 0 1-23.078 7.288z" data-original="#000000"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-8 space-y-4">
                            <Link
                                :href="route('checkout.clear')"
                                title="Limpar Carrinho"
                                class="btn btn-default inline-flex"
                            >
                                <span><span>Limpar Carrinho</span></span>
                            </Link>
                        </div>
                    </div>

                    <!-- Resumo do pedido -->
                    <div class="bg-white h-max p-6 shadow-sm border border-gray-300 sticky top-0">
                        <h3 class="text-base font-semibold text-slate-900">Resumo do Pedido</h3>
                        <ul class="text-slate-500 font-medium text-sm divide-y divide-gray-300 mt-4">
                            <li class="flex flex-wrap gap-4 py-3">
                                Subtotal
                                <span class="ml-auto font-semibold text-slate-900">{{ subtotalFmt }}</span>
                            </li>
                            <li class="flex flex-wrap gap-4 py-3">
                                Envio
                                <span class="ml-auto font-semibold text-slate-900"> Grátis</span>
                            </li>

                            <!-- PIX Discount -->
                            <template v-if="hasPixDiscount">
                                <li class="flex flex-wrap gap-4 py-3 font-semibold text-slate-900">
                                    Sub-total
                                    <span class="ml-auto">{{ subtotalFmt }}</span>
                                </li>
                                <li class="flex flex-wrap gap-4 py-3 font-semibold text-slate-900">
                                    Desconto de 10% no PIX
                                    <span class="ml-auto text-red-600">- {{ discountAmountFmt }}</span>
                                </li>
                                <li class="flex flex-wrap gap-4 py-3 font-semibold text-slate-900">
                                    Total
                                    <span class="ml-auto">{{ grandTotalFmt }}</span>
                                </li>
                            </template>

                            <!-- Sem desconto PIX -->
                            <template v-else>
                                <li class="flex flex-wrap gap-4 py-3 font-semibold text-slate-900">
                                    Total
                                    <span class="ml-auto">{{ subtotalFmt }}</span>
                                </li>
                            </template>
                        </ul>

                        <Link
                            :href="route('checkout.onepage.index')"
                            title="Finalizar compra"
                            class="mt-6 text-xl font-medium px-4 py-2.5 tracking-wide w-full btn btn-success btn-checkout block text-center"
                        >
                            Finalizar compra
                        </Link>
                        <Link
                            :href="route('index.home')"
                            title="Continuar comprando"
                            class="mt-6 text-xl font-medium px-4 py-2.5 tracking-wide w-full btn btn-forms block text-center"
                        >
                            Continuar comprando
                        </Link>
                    </div>

                </div>
            </form>

            <!-- Carrinho vazio -->
            <div v-else class="cart-empty text-center py-16">
                <p class="text-xl text-slate-600 mb-4">Seu Carrinho está vazio no momento.</p>
                <p>
                    Click
                    <Link :href="route('index.home')" class="text-blumine-600 hover:underline">
                        aqui
                    </Link>
                    para continuar a comprar.
                </p>
            </div>

            <!-- Loading overlay -->
            <div v-if="loading" class="fixed inset-0 bg-white/80 z-50 flex items-center justify-center">
                <div class="animate-spin rounded-full h-12 w-12 border-4 border-blue-600 border-t-transparent"></div>
            </div>
        </div>
    </FrontendLayout>
</template>

<style scoped>
/* Estilos adicionais se necessário */
.cart-qty .cart-item-qty {
    min-width: 2rem;
    text-align: center;
}

.btn-remove-item {
    padding: 0.25rem;
    background: transparent;
    border: none;
}

.btn-remove-item:hover .fill-gray-400 {
    fill: #ef4444;
}

/* Animação suave para atualizações */
.product-item {
    transition: opacity 0.2s ease;
}

.product-item.updating {
    opacity: 0.6;
}
</style>
