{{-- ============ LINHA 3: TOP PRODUTOS + ESTOQUE BAIXO ============ --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    {{-- Top Produtos --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Top 5 Produtos (30 dias)</h3>
            <a href="{{ route('wsdadm.catalog.products') }}" class="text-sm text-blue-600 hover:underline">Ver todos</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-700">
                        <th class="pb-2 px-2">Produto</th>
                        <th class="pb-2 px-2 text-center">Qtd</th>
                        <th class="pb-2 px-2 text-center">Pedidos</th>
                        <th class="pb-2 px-2 text-right">Receita</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($top_products as $product)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="py-3 px-2">
                                <div class="font-medium text-gray-900 dark:text-white">{{ $product['product_name'] }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">SKU: {{ $product['product_sku'] }}</div>
                            </td>
                            <td class="py-3 px-2 text-center">{{ $product['total_qty'] }}</td>
                            <td class="py-3 px-2 text-center">{{ $product['orders_count'] }}</td>
                            <td class="py-3 px-2 text-right font-medium">{{ formatPrice($product['total_revenue']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-gray-500">Nenhum produto vendido no período</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Estoque Baixo --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                <svg class="w-5 h-5 text-amber-500" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
                Estoque Baixo (≤ 10 un)
            </h3>
            <span class="text-sm text-red-600 font-medium">{{ $low_stock_products->count() }} produtos</span>
        </div>

        @if($out_of_stock_count > 0)
            <div class="mb-4 p-3 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                    </svg>
                    <span class="text-sm font-medium text-red-800 dark:text-red-200">
                        {{ $out_of_stock_count }} produto(s) sem estoque!
                    </span>
                </div>
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-700">
                        <th class="pb-2 px-2">Produto</th>
                        <th class="pb-2 px-2 text-center">Estoque</th>
                        <th class="pb-2 px-2 text-right">Preço</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($low_stock_products as $product)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="py-3 px-2">
                                <div class="font-medium text-gray-900 dark:text-white">{{ $product->name }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">SKU: {{ $product->sku }}</div>
                            </td>
                            <td class="py-3 px-2 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                    {{ $product->qty <= 5 ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $product->qty }} un
                                </span>
                            </td>
                            <td class="py-3 px-2 text-right">{{ formatPrice($product->final_price ?? $product->price) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-8 text-center text-gray-500">Todos os produtos com estoque adequado</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
