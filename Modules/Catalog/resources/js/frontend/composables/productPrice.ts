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
    price: string
    final_price: string
    price_discount: string
    has_pix_discount: boolean
    currency: CurrencyFormat // ainda útil para metadata (ex.: aria-label, conversão futura)
}
