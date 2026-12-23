@props([
    'network' => 'Facebook',
    'title' => '',
    'description' => '',
    'image' => '',
    'url' => '',
])

{{-- Prévia social (estilo Yoast) --}}
<div class="rounded-md border border-gray-200 p-4 dark:border-gray-700 dark:bg-gray-900">

    <div class="mb-2 text-xs font-medium uppercase tracking-wide text-gray-400">
        Prévia {{ $network }}
    </div>

    @if($image)
        <img src="{{ $image }}" alt="{{ $title }}" class="mb-2 max-h-40 w-full rounded object-cover">
    @endif

    <div class="text-sm font-semibold text-gray-800 dark:text-gray-100">
        {{ $title ?: config('app.name') }}
    </div>

    <div class="truncate text-xs text-gray-500">{{ $url }}</div>

    <p class="mt-1 line-clamp-2 text-sm text-gray-600 dark:text-gray-300">
        {{ $description ?: 'Sem descrição.' }}
    </p>

</div>
