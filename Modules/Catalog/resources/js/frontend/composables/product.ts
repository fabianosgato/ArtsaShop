export interface ProductImage {
    product_main: string
    product_page: string
    product_sharing: string
    product_listing: string
    product_thumbnail: string
    alt: string
}

export interface ProductImages {
    default?: ProductImage
    image_1?: ProductImage
    image_2?: ProductImage
    image_3?: ProductImage
    image_4?: ProductImage
    image_5?: ProductImage

    [key: string]: ProductImage | undefined
}

export interface ProductDimensions {
    height: number
    width: number
    length: number
    weight: number
    volume_weight: number
}

export interface Product {
    productId: number
    attributeSetId: number
    brandId: number
    statusId: number
    sku: string
    name: string
    shortDescription: string
    description: string
    slug: string
    attributeSetKey: string
    attributeSetName: string
    categoryName: string
    categorySlug: string
    brandName: string
    brandSlug: string
    stockStatus: string
    stockStatusKey: string
    ean: string
    qty: number
    weight: string
    volumeWeight: string
    height: string
    width: string
    length: string
    videoUrl: string
    image: string
    thumbnail: string
    priceId: number
    price: string
    finalPrice: string
    updatedAt: string
    images: ProductImages
    // Computed helpers
    inStock: boolean
    hasStock: boolean
    dimensions: ProductDimensions
    mainImage: ProductImage | null
    allImages: Record<string, ProductImage>
}
