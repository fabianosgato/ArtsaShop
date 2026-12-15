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
