<div class="space-y-6">

    {{-- Filtros --}}
    <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">

        <div class="flex flex-wrap items-end gap-4">

            {{-- Relatório --}}
            <div class="min-w-64">
                <label class="mb-1 block text-xs font-medium uppercase text-gray-500">Relatório</label>
                <select wire:model.live="reportCode"
                        class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                    @foreach($reports as $code => $title)
                        <option value="{{ $code }}">{{ $title }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filtros do relatório --}}
            @foreach($report?->filters() ?? [] as $filter)
                <div>
                    <label class="mb-1 block text-xs font-medium uppercase text-gray-500">{{ $filter['label'] }}</label>
                    <input type="{{ $filter['type'] === 'date' ? 'date' : 'text' }}"
                           wire:model="filters.{{ $filter['name'] }}"
                           class="rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                </div>
            @endforeach

            <div class="flex items-center gap-2">
                <button type="button" wire:click="generate"
                        class="rounded-md bg-amber-500 px-4 py-2 text-sm font-medium text-white hover:bg-amber-600">
                    Gerar
                </button>

                @if($report)
                    <a href="{{ route('reports.export', array_merge(['code' => $reportCode], array_filter($filters))) }}"
                       class="rounded-md border border-gray-300 px-4 py-2 text-sm hover:bg-gray-50">
                        Exportar CSV
                    </a>
                @endif
            </div>

        </div>

        @if($report)
            <p class="mt-3 text-sm text-gray-500">{{ $report->description() }}</p>
        @endif

    </div>

    {{-- Resultado --}}
    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">

        <table class="w-full text-left text-sm">
            <thead class="border-b bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-900">
                <tr>
                    @foreach($columns as $key => $label)
                        <th class="px-4 py-2">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($rows as $row)
                    <tr>
                        @foreach($columns as $key => $label)
                            <td class="px-4 py-2">{{ $row[$key] ?? '' }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ max(count($columns), 1) }}" class="px-4 py-6 text-center text-gray-500">
                            Nenhum resultado para o período informado.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    </div>

</div>
