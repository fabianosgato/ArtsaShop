export interface CurrencyFormat {
    code: string
    symbol: string
    locale: string
    decimals: number
    thousands_separator: string
    decimal_separator: string
    symbol_position: 'before' | 'after'
    space_between: boolean
}

export interface ProductPrices {
    price_id: number
    price: number
    final_price: number
    price_discount?: number
    has_pix_discount?: boolean
    currency: CurrencyFormat   // <<< obrigatório
}
