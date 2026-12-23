@props([
    'analysis' => [],
])

@php
    $score = (int) ($analysis['score'] ?? 0);

    $scoreColor = $score >= 80
        ? 'bg-green-100 text-green-800'
        : ($score >= 50 ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800');

    $statusColor = [
        'ok' => 'text-green-600',
        'warning' => 'text-yellow-600',
        'error' => 'text-red-600',
    ];
@endphp

{{-- Resultado da análise de SEO (estilo Yoast) --}}
<div class="rounded-md border border-gray-200 p-4 dark:border-gray-700 dark:bg-gray-900">

    <div class="mb-2 flex items-center gap-3">
        <span class="text-xs font-medium uppercase tracking-wide text-gray-400">Análise de SEO</span>
        <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $scoreColor }}">{{ $score }}/100</span>

        @if(!empty($analysis['analyzed_at']))
            <span class="text-xs text-gray-400">{{ $analysis['analyzed_at'] }}</span>
        @endif
    </div>

    <ul class="space-y-1 text-sm">
        @foreach(($analysis['checks'] ?? []) as $check)
            <li class="{{ $statusColor[$check['status']] ?? 'text-gray-500' }}">
                {{ $check['status'] === 'ok' ? '✓' : ($check['status'] === 'warning' ? '!' : '✗') }}
                {{ $check['label'] }}

                @if(!empty($check['message']))
                    <span class="text-gray-500">— {{ $check['message'] }}</span>
                @endif
            </li>
        @endforeach
    </ul>

    @if(($analysis['readability_score'] ?? null) !== null)
        @php
            $readScore = (int) $analysis['readability_score'];
            $readColor = $readScore >= 80
                ? 'bg-green-100 text-green-800'
                : ($readScore >= 50 ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800');
        @endphp

        <div class="mt-3 border-t pt-3 dark:border-gray-700">
            <div class="mb-2 flex items-center gap-3">
                <span class="text-xs font-medium uppercase tracking-wide text-gray-400">Legibilidade</span>
                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $readColor }}">{{ $readScore }}/100</span>
            </div>

            <ul class="space-y-1 text-sm">
                @foreach(($analysis['readability_checks'] ?? []) as $check)
                    <li class="{{ $statusColor[$check['status']] ?? 'text-gray-500' }}">
                        {{ $check['status'] === 'ok' ? '✓' : '!' }} {{ $check['label'] }}
                        @if(!empty($check['message']))
                            <span class="text-gray-500">— {{ $check['message'] }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

</div>
