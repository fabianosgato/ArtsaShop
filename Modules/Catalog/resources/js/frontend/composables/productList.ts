export interface ProductList {
    product_id: number
    sku: string
    name: string
    slug_key: string
    price: number
    final_price: number
    image?: string
    thumbnail?: string
    qty: number
}

export interface ProductListItemProps {
    product: ProductList
    showPrice?: boolean
    showAddToCart?: boolean
    variant?: 'grid' | 'list'
}
