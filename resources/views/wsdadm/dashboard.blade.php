<x-wsdadm.app-layout>
    <section>
        <x-slot name="header">
            <div class="mx-auto px-8">
                <div class="flex w-full items-center justify-between">
                    {{-- Título --}}
                    <div>
                        <h2 class="text-lg font-bold text-blumine-700">
                            {{ __('Dashboard') }}
                        </h2>
                        <p class="text-sm text-gray-500 mt-1">
                            Visão geral da loja - {{ $period['today_start'] }} às {{ $period['today_end'] }}
                        </p>
                    </div>

                    {{-- Ações --}}
                    <div class="flex items-center gap-3">
                        <a
                            href="{{ route('wsdadm.manual') }}"
                            target="_blank"
                            class="inline-flex items-center gap-2 rounded-lg border border-blumine-200
                           bg-white px-4 py-2 text-sm font-medium text-blumine-700
                           transition-colors
                           hover:border-blumine-300 hover:bg-blumine-50"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.75v13.5m0-13.5A4.5 4.5 0 0 0 7.5 2.25H4.875A1.875 1.875 0 0 0 3 4.125v14.25A1.875 1.875 0 0 0 4.875 20.25H9a3 3 0 0 1 3 3m0-16.5A4.5 4.5 0 0 1 16.5 2.25h2.625A1.875 1.875 0 0 1 21 4.125v14.25a1.875 1.875 0 0 1-1.875 1.875H15a3 3 0 0 0-3 3" />
                            </svg>
                            <span>Manual do sistema</span>
                        </a>
                    </div>
                </div>
            </div>
        </x-slot>

        <div class="py-8">
            <div class="mx-auto sm:px-12 lg:px-8 space-y-8">

                {{-- ============ KPI CARDS ============ --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">

                    {{-- Pedidos Hoje --}}
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Pedidos Hoje</p>
                                <p class="text-3xl font-bold text-gray-900 dark:text-white mt-1">{{ number_format($kpis['orders_today']) }}</p>
                                <div class="flex items-center gap-2 mt-2">
                                    <span class="text-sm font-medium {{ $kpis['orders_variation'] >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
                                        {{ $kpis['orders_variation'] >= 0 ? '+' : '' }}{{ $kpis['orders_variation'] }}%
                                    </span>
                                    <span class="text-sm text-gray-500 dark:text-gray-400">vs ontem ({{ $kpis['orders_yesterday'] }})</span>
                                </div>
                            </div>
                            <div class="p-3 bg-blue-100 dark:bg-blue-900/30 rounded-xl">
                                <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    {{-- Receita Hoje --}}
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Receita Hoje</p>
                                <p class="text-3xl font-bold text-gray-900 dark:text-white mt-1">{{ formatPrice($kpis['revenue_today']) }}</p>
                                <div class="flex items-center gap-2 mt-2">
                                    <span class="text-sm font-medium {{ $kpis['revenue_variation'] >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
                                        {{ $kpis['revenue_variation'] >= 0 ? '+' : '' }}{{ $kpis['revenue_variation'] }}%
                                    </span>
                                    <span class="text-sm text-gray-500 dark:text-gray-400">vs ontem ({{ formatPrice($kpis['revenue_yesterday']) }})</span>
                                </div>
                            </div>
                            <div class="p-3 bg-emerald-100 dark:bg-emerald-900/30 rounded-xl">
                                <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    {{-- Ticket Médio --}}
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Ticket Médio (Hoje)</p>
                                <p class="text-3xl font-bold text-gray-900 dark:text-white mt-1">{{ formatPrice($kpis['avg_ticket_today']) }}</p>
                                <div class="flex items-center gap-2 mt-2">
                                    <span class="text-sm font-medium text-blue-600">{{ formatPrice($kpis['avg_ticket_month']) }}</span>
                                    <span class="text-sm text-gray-500 dark:text-gray-400">média do mês</span>
                                </div>
                            </div>
                            <div class="p-3 bg-purple-100 dark:bg-purple-900/30 rounded-xl">
                                <svg class="w-6 h-6 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    {{-- Clientes Novos Hoje --}}
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Novos Clientes Hoje</p>
                                <p class="text-3xl font-bold text-gray-900 dark:text-white mt-1">{{ number_format($customers['new_today']) }}</p>
                                <div class="flex items-center gap-2 mt-2">
                                    <span class="text-sm font-medium text-blue-600">{{ number_format($customers['new_month']) }}</span>
                                    <span class="text-sm text-gray-500 dark:text-gray-400">este mês | Total: {{ number_format($customers['total']) }}</span>
                                </div>
                            </div>
                            <div class="p-3 bg-orange-100 dark:bg-orange-900/30 rounded-xl">
                                <svg class="w-6 h-6 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                            </div>
                        </div>
                    </div>

                </div>

                {{-- ============ GRÁFICO DE VENDAS (7 DIAS) ============ --}}
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Vendas dos Últimos 7 Dias</h3>
                    <div class="h-80" id="salesChart"></div>
                </div>

                {{-- ============ LINHA 2: STATUS + PAGAMENTOS ============ --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                    {{-- Distribuição de Status --}}
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Status dos Pedidos (Mês Atual)</h3>
                        <div class="space-y-3" id="statusChart">
                            @foreach($status_distribution as $status)
                                <div class="flex items-center gap-4">
                                    <div class="w-3 h-3 rounded-full" style="background-color: {{ $status['color'] ?? '#6366f1' }}"></div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ $status['label'] ?? $status['status'] }}</p>
                                        <div class="h-2 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden mt-1">
                                            <div class="h-full bg-indigo-600" style="width: {{ collect($status_distribution)->sum('total') > 0 ? ($status['total'] / collect($status_distribution)->sum('total')) * 100 : 0 }}%"></div>
                                        </div>
                                    </div>
                                    <div class="text-right w-24">
                                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $status['total'] }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ formatPrice($status['revenue'] ?? 0) }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Métodos de Pagamento --}}
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Métodos de Pagamento (Mês Atual)</h3>
                        <div class="space-y-3">
                            @foreach($payment_methods as $method)
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <div class="p-2 bg-gray-100 dark:bg-gray-700 rounded-lg">
                                            <svg class="w-5 h-5 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                            </svg>
                                        </div>
                                        <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $method['payment_description'] ?? $method['payment_method'] }}</span>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $method['total'] }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ formatPrice($method['revenue']) }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                </div>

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

            </div>
        </div>
    </section>

    {{-- ============ CHART.JS SCRIPT ============ --}}
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Dados do gráfico vindos do PHP
                const salesData = @json($sales_by_day);

                const labels = salesData.map(d => {
                    const date = new Date(d.date + 'T00:00:00');
                    return date.toLocaleDateString('pt-BR', { weekday: 'short', day: '2-digit', month: '2-digit' });
                });

                const ordersData = salesData.map(d => d.orders);
                const revenueData = salesData.map(d => parseFloat(d.revenue));

                // Gráfico de Vendas (Barras + Linha)
                const ctx = document.getElementById('salesChart').getContext('2d');
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [
                            {
                                label: 'Pedidos',
                                data: ordersData,
                                backgroundColor: 'rgba(99, 102, 241, 0.8)',
                                borderColor: 'rgb(99, 102, 241)',
                                borderWidth: 1,
                                borderRadius: 6,
                                yAxisID: 'y',
                            },
                            {
                                label: 'Receita (R$)',
                                data: revenueData,
                                type: 'line',
                                borderColor: 'rgb(16, 185, 129)',
                                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                                borderWidth: 3,
                                fill: true,
                                tension: 0.3,
                                pointRadius: 4,
                                pointBackgroundColor: 'rgb(16, 185, 129)',
                                yAxisID: 'y1',
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { position: 'top', labels: { usePointStyle: true, padding: 20 } },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        if (context.datasetIndex === 1) {
                                            return context.dataset.label + ': ' + new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(context.raw);
                                        }
                                        return context.dataset.label + ': ' + context.raw;
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                type: 'linear',
                                display: true,
                                position: 'left',
                                beginAtZero: true,
                                title: { display: true, text: 'Pedidos' }
                            },
                            y1: {
                                type: 'linear',
                                display: true,
                                position: 'right',
                                beginAtZero: true,
                                grid: { drawOnChartArea: false },
                                title: { display: true, text: 'Receita (R$)' },
                                ticks: {
                                    callback: function(value) {
                                        return 'R$ ' + value.toLocaleString('pt-BR');
                                    }
                                }
                            }
                        }
                    }
                });
            });
        </script>
    @endpush
</x-wsdadm.app-layout>
