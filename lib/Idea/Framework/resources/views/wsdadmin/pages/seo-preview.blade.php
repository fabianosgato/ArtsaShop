@props([
    'title' => '',
    'url' => '',
    'description' => '',
    'siteName' => null,
])

{{-- Prévia do resultado de busca (estilo Yoast) --}}
<div class="rounded-md border border-gray-200 p-4 dark:border-gray-700 dark:bg-gray-900">

    <div class="mb-2 text-xs font-medium uppercase tracking-wide text-gray-400">
        Prévia do Google
    </div>

    <div class="truncate text-lg leading-snug text-[#1a0dab] dark:text-blue-400">
        {{ $title ?: $siteName }}
    </div>

    <div class="truncate text-sm text-[#006621] dark:text-green-400">
        {{ $url }}
    </div>

    <p class="line-clamp-2 text-sm text-gray-600 dark:text-gray-300">
        {{ $description ?: 'Sem descrição: os mecanismos de busca podem gerar um trecho do conteúdo da página.' }}
    </p>

</div>
