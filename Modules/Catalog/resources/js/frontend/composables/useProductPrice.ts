import type {ProductPrices} from './productPrice'

export function resolvePriceDisplay(prices: ProductPrices) {
    const { price, final_price, price_discount, has_pix_discount, price_id } = prices

    // price_discount vem "R$0,00" quando NÃO tem desconto PIX
    // Consideramos "tem desconto PIX" se has_pix_discount === true E price_discount não for "R$0,00"
    const hasRealPixDiscount = has_pix_discount && price_discount !== 'R$ 0,00' && price_discount !== 'R$ 0.00'

    // Promoção geral: final_price diferente de price (strings já formatadas)
    const isOnSale = final_price !== price

    return {
        // Flags para o template
        showPixPrice: hasRealPixDiscount,
        showRegularPrice: !hasRealPixDiscount && !isOnSale,
        showSalePrice: !hasRealPixDiscount && isOnSale,

        // Valores JÁ PRONTOS para exibição (strings formatadas)
        originalPrice: price,
        finalPrice: final_price,
        pixPrice: price_discount,

        priceId: price_id,
    }
}

export function useProductPrice(prices: ProductPrices) {
    console.log(prices)
    return resolvePriceDisplay(prices)
}
