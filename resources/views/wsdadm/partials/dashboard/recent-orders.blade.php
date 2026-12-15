{{-- ============ PEDIDOS RECENTES ============ --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Pedidos Recentes</h3>
        <a href="{{ route('wsdadm.orders') }}" class="text-sm text-blue-600 hover:underline">Ver todos</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-700">
                    <th class="pb-2 px-2">Pedido</th>
                    <th class="pb-2 px-2">Cliente</th>
                    <th class="pb-2 px-2">Status</th>
                    <th class="pb-2 px-2 text-right">Total</th>
                    <th class="pb-2 px-2">Pagamento</th>
                    <th class="pb-2 px-2">Data</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($recent_orders as $order)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="py-3 px-2">
                            <a href="{{ route('wsdadm.orders.show', $order->order_id) }}" class="font-medium text-blue-600 hover:underline">
                                #{{ $order->increment_code ?? $order->increment_id }}
                            </a>
                        </td>
                        <td class="py-3 px-2">
                            <div>{{ $order->customer_name ?? 'Visitante' }}</div>
                            <div class="text-xs text-gray-500">{{ $order->customer_email ?? 'N/A' }}</div>
                        </td>
                        <td class="py-3 px-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                {{ isset($order->color) && $order->color ? 'bg-' . $order->color . '-100 text-' . $order->color . '-800' : 'bg-gray-100 text-gray-800' }}">
                                {{ $order->label ?? $order->status }}
                            </span>
                        </td>
                        <td class="py-3 px-2 text-right font-medium">{{ formatPrice($order->base_grand_total) }}</td>
                        <td class="py-3 px-2">{{ $order->payment_description ?? $order->payment_method }}</td>
                        <td class="py-3 px-2 text-gray-500">{{ Carbon\Carbon::parse($order->created_at)->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-gray-500">Nenhum pedido encontrado</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
