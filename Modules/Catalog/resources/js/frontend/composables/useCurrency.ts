import type {CurrencyFormat} from './productPrice'

export function formatCurrency(value: number, currency: CurrencyFormat): string {
    return new Intl.NumberFormat(currency.locale, {
        style: 'currency',
        currency: currency.code,
        minimumFractionDigits: currency.decimals,
        maximumFractionDigits: currency.decimals
    }).format(value)
}
