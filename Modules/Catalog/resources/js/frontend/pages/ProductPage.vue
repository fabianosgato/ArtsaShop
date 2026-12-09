<script setup lang="ts">
import FrontendLayout from '@layouts/FrontendLayout.vue'
import {Link} from '@inertiajs/vue3'
import type {CSSProperties} from 'vue'
import {computed, nextTick, onBeforeUnmount, onMounted, ref, watch} from 'vue'
import type {Product, ProductImage} from '../composables/product'
import {route} from 'ziggy-js'

const props = defineProps<{
    title: string
    product: Product
}>()

const galleryImages = computed<ProductImage[]>(() => {
    const images = Object.values(props.product.allImages ?? {}).filter(
        (image): image is ProductImage => Boolean(image?.product_page)
    )

    if (images.length > 0) return images
    if (props.product.mainImage?.product_page) return [props.product.mainImage]
    if (!props.product.image) return []

    return [{
        product_main: props.product.image,
        product_page: props.product.image,
        product_sharing: props.product.image,
        product_listing: props.product.image,
        product_thumbnail: props.product.thumbnail || props.product.image,
        alt: props.product.name,
    }]
})

const activeIndex = ref(0)
const activeImage = computed(() => galleryImages.value[activeIndex.value] ?? null)

watch(galleryImages, (images) => {
    if (activeIndex.value >= images.length) activeIndex.value = 0
    hideLens()
})

function setImage(index: number) {
    if (index < 0 || index >= galleryImages.value.length) return
    activeIndex.value = index
    hideLens()
}

function nextImage() {
    setImage(activeIndex.value + 1)
}

function previousImage() {
    setImage(activeIndex.value - 1)
}

// Lightbox
const lightboxOpen = ref(false)
const lightboxTrigger = ref<HTMLButtonElement | null>(null)
const lightboxCloseButton = ref<HTMLButtonElement | null>(null)
let bodyHadOverflowHidden = false

async function openLightbox() {
    if (!activeImage.value) return

    bodyHadOverflowHidden = document.body.classList.contains('overflow-hidden')
    lightboxOpen.value = true
    document.body.classList.add('overflow-hidden')

    await nextTick()
    lightboxCloseButton.value?.focus()
}

function closeLightbox() {
    if (!lightboxOpen.value) return

    lightboxOpen.value = false
    if (!bodyHadOverflowHidden) document.body.classList.remove('overflow-hidden')
    nextTick(() => lightboxTrigger.value?.focus())
}

function handleGalleryKeydown(event: KeyboardEvent) {
    if (!lightboxOpen.value) return

    if (event.key === 'Escape') closeLightbox()
    if (event.key === 'ArrowRight') nextImage()
    if (event.key === 'ArrowLeft') previousImage()
}

onMounted(() => window.addEventListener('keydown', handleGalleryKeydown))
onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleGalleryKeydown)
    if (lightboxOpen.value && !bodyHadOverflowHidden) {
        document.body.classList.remove('overflow-hidden')
    }
})

// Zoom da imagem principal
const LENS_SIZE = 250
const lensVisible = ref(false)
const lensSize = ref(LENS_SIZE)
const lensX = ref(0)
const lensY = ref(0)
const backgroundX = ref(50)
const backgroundY = ref(50)

const lensStyle = computed<CSSProperties>(() => ({
    width: `${lensSize.value}px`,
    height: `${lensSize.value}px`,
    left: `${lensX.value}px`,
    top: `${lensY.value}px`,
    background: 'rgba(255, 255, 255, 0.2)',
}))

const zoomStyle = computed<CSSProperties>(() => {
    const image = activeImage.value
    const imageUrl = image?.product_main || image?.product_page

    return {
        backgroundImage: imageUrl ? `url(${JSON.stringify(imageUrl)})` : 'none',
        backgroundRepeat: 'no-repeat',
        backgroundSize: '300%',
        backgroundPosition: `${backgroundX.value}% ${backgroundY.value}%`,
    }
})

function showLens() {
    const desktopPointer = window.matchMedia(
        '(hover: hover) and (pointer: fine) and (min-width: 1024px)'
    ).matches

    lensVisible.value = Boolean(activeImage.value) && desktopPointer
}

function hideLens() {
    lensVisible.value = false
}

function moveLens(event: MouseEvent) {
    if (!lensVisible.value) return

    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect()
    if (!rect.width || !rect.height) return

    const x = Math.min(Math.max(event.clientX - rect.left, 0), rect.width)
    const y = Math.min(Math.max(event.clientY - rect.top, 0), rect.height)
    const size = Math.min(LENS_SIZE, rect.width, rect.height)

    lensSize.value = size
    lensX.value = Math.min(Math.max(x - size / 2, 0), rect.width - size)
    lensY.value = Math.min(Math.max(y - size / 2, 0), rect.height - size)
    backgroundX.value = (x / rect.width) * 100
    backgroundY.value = (y / rect.height) * 100
}

// Navegação por swipe
let touchStartX: number | null = null
let touchStartY: number | null = null

function touchStart(event: TouchEvent) {
    const touch = event.touches[0]
    if (!touch) return

    touchStartX = touch.clientX
    touchStartY = touch.clientY
}

function touchEnd(event: TouchEvent) {
    const touch = event.changedTouches[0]
    if (touchStartX === null || touchStartY === null || !touch) return

    const diffX = touchStartX - touch.clientX
    const diffY = touchStartY - touch.clientY
    touchStartX = null
    touchStartY = null

    if (Math.abs(diffX) < 50 || Math.abs(diffX) <= Math.abs(diffY)) return
    if (diffX > 0) nextImage()
    else previousImage()
}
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

                            <!-- Galeria de imagens -->
                            <div v-if="galleryImages.length > 0 && activeImage" class="w-full">
                                <div class="relative">
                                    <div
                                        class="product-image product-main-image relative overflow-hidden"
                                        @mouseenter="showLens"
                                        @mouseleave="hideLens"
                                        @mousemove="moveLens"
                                        @touchstart.passive="touchStart"
                                        @touchend.passive="touchEnd"
                                    >
                                        <button
                                            ref="lightboxTrigger"
                                            type="button"
                                            class="absolute top-3 right-3 z-20 w-11 h-11 rounded-full bg-white/95 backdrop-blur shadow-lg border border-gray-200 flex items-center justify-center transition hover:scale-105 hover:bg-white"
                                            aria-label="Expandir imagem"
                                            @click="openLightbox"
                                        >
                                            <i class="fa-solid fa-up-right-and-down-left-from-center text-gray-700 text-sm"></i>
                                        </button>

                                        <img
                                            :src="activeImage.product_page"
                                            :alt="activeImage.alt || props.product.name"
                                            class="w-full h-auto block select-none object-contain cursor-zoom-in rounded-lg"
                                            draggable="false"
                                            fetchpriority="high"
                                            width="454"
                                            height="454"
                                        >

                                        <div
                                            v-if="lensVisible"
                                            class="absolute pointer-events-none border border-gray-400 cloud-zoom-lens"
                                            :style="lensStyle"
                                        ></div>
                                    </div>

                                    <div
                                        v-if="lensVisible"
                                        class="absolute top-0 left-full ml-6 hidden lg:block w-[400px] h-[400px] border bg-white bg-no-repeat cloud-zoom-lens"
                                        :style="zoomStyle"
                                    ></div>

                                    <button
                                        v-if="activeIndex > 0"
                                        type="button"
                                        class="absolute left-3 top-1/2 -translate-y-1/2 z-20 w-10 h-10 rounded-full bg-white/95 shadow-lg border border-gray-200 flex items-center justify-center hover:bg-white transition"
                                        aria-label="Imagem anterior"
                                        @click="previousImage"
                                    >
                                        <span class="text-2xl leading-none">‹</span>
                                    </button>

                                    <button
                                        v-if="activeIndex < galleryImages.length - 1"
                                        type="button"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 z-20 w-10 h-10 rounded-full bg-white/95 shadow-lg border border-gray-200 flex items-center justify-center hover:bg-white transition"
                                        aria-label="Próxima imagem"
                                        @click="nextImage"
                                    >
                                        <span class="text-2xl leading-none">›</span>
                                    </button>
                                </div>

                                <div class="more-views product-thumbnails mt-4 overflow-hidden">
                                    <div class="flex gap-3 overflow-x-auto pb-2">
                                        <button
                                            v-for="(image, index) in galleryImages"
                                            :key="`${index}-${image.product_page}`"
                                            type="button"
                                            class="flex-shrink-0 border cursor-pointer p-0 bg-white"
                                            :class="index === activeIndex ? 'border-black' : 'border-gray-300'"
                                            :aria-label="`Selecionar imagem ${index + 1}`"
                                            :aria-pressed="index === activeIndex"
                                            @click="setImage(index)"
                                        >
                                            <img
                                                :src="image.product_thumbnail || image.product_page"
                                                :alt="image.alt || props.product.name"
                                                class="w-20 h-20 object-cover select-none"
                                                draggable="false"
                                                width="80"
                                                height="80"
                                            >
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div
                                v-else
                                class="product-main-image flex aspect-square items-center justify-center rounded-lg bg-gray-100 text-gray-500"
                            >
                                Imagem indisponível
                            </div>

                            <Teleport to="body">
                                <Transition name="lightbox">
                                    <div
                                        v-if="lightboxOpen && activeImage"
                                        class="fixed inset-0 z-[9999] bg-black/95"
                                        role="dialog"
                                        aria-modal="true"
                                        aria-label="Galeria de imagens do produto"
                                    >
                                        <button
                                            ref="lightboxCloseButton"
                                            type="button"
                                            class="absolute top-5 right-5 z-30 w-12 h-12 rounded-full bg-white/10 backdrop-blur border border-white/20 text-white flex items-center justify-center hover:bg-white/20 transition"
                                            aria-label="Fechar lightbox"
                                            @click="closeLightbox"
                                        >
                                            <span class="text-3xl leading-none">&times;</span>
                                        </button>

                                        <button
                                            v-if="activeIndex > 0"
                                            type="button"
                                            class="absolute left-5 top-1/2 -translate-y-1/2 z-30 w-14 h-14 rounded-full bg-white/10 backdrop-blur border border-white/20 text-white flex items-center justify-center hover:bg-white/20 transition"
                                            aria-label="Imagem anterior"
                                            @click="previousImage"
                                        >
                                            <span class="text-4xl leading-none">‹</span>
                                        </button>

                                        <button
                                            v-if="activeIndex < galleryImages.length - 1"
                                            type="button"
                                            class="absolute right-5 top-1/2 -translate-y-1/2 z-30 w-14 h-14 rounded-full bg-white/10 backdrop-blur border border-white/20 text-white flex items-center justify-center hover:bg-white/20 transition"
                                            aria-label="Próxima imagem"
                                            @click="nextImage"
                                        >
                                            <span class="text-4xl leading-none">›</span>
                                        </button>

                                        <div
                                            class="relative z-20 flex items-center justify-center w-full h-full p-6 lg:p-12"
                                            @click.self="closeLightbox"
                                            @touchstart.passive="touchStart"
                                            @touchend.passive="touchEnd"
                                        >
                                            <img
                                                :src="activeImage.product_main || activeImage.product_page"
                                                :alt="activeImage.alt || props.product.name"
                                                class="max-w-full max-h-full object-contain rounded-2xl"
                                                draggable="false"
                                            >
                                        </div>

                                        <div class="absolute bottom-6 left-1/2 -translate-x-1/2 z-30" aria-live="polite">
                                            <div class="px-4 py-2 rounded-full bg-white/10 backdrop-blur border border-white/20 text-white text-sm font-medium">
                                                {{ activeIndex + 1 }} / {{ galleryImages.length }}
                                            </div>
                                        </div>
                                    </div>
                                </Transition>
                            </Teleport>
                        </div>

                        <!-- ProductShop -->
                        <div class="product-shop lg:w-3/12 w-full">
                            <div class="short-description">
                                <div v-html="props.product.shortDescription"></div>
                            </div>
                            <div class="is-divider"></div>

                            <div class="product-brand mt-4">
                                <Link :href="`/brand/${props.product.brandSlug}`"><strong>{{props.product.brandName}}</strong> - Ver todos os produtos desta marca</Link>
                            </div>

                            <div class="actions mt-6">
                                <div v-if="props.product.stockStatusKey === 'in-stock'">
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
