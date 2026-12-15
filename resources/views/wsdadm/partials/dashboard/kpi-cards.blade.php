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
