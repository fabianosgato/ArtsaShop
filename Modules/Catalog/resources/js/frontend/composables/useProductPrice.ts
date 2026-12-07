import type {ProductPrices} from './productPrice'
import {formatCurrency} from './useCurrency'

export function resolvePriceDisplay(prices: ProductPrices) {
    const { price, final_price, price_discount, has_pix_discount, currency } = prices
    const pixPrice = price_discount ?? Number((price * 0.9).toFixed(currency.decimals))
    const isOnSale = final_price < price

    return {
        showPixPrice: has_pix_discount === true,
        showRegularPrice: !has_pix_discount && !isOnSale,
        showSalePrice: !has_pix_discount && isOnSale,

        originalPrice: formatCurrency(price, currency),
        finalPrice: formatCurrency(final_price, currency),
        pixPrice: formatCurrency(pixPrice, currency),

        priceId: prices.price_id,
        currency  // passa adiante se o template precisar (ex.: aria-label)
    }
}

export function useProductPrice(prices: ProductPrices) {
    return resolvePriceDisplay(prices)
}
