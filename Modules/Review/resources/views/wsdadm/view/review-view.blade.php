@php
    use Illuminate\Support\Carbon;
    use Modules\Review\Enums\ReviewStatus;

    $status = ReviewStatus::fromId((int) ($review['status_id'] ?? 0));

    $statusColors = [
        'warning' => 'bg-yellow-100 text-yellow-800',
        'success' => 'bg-green-100 text-green-800',
        'danger' => 'bg-red-100 text-red-800',
        'gray' => 'bg-gray-100 text-gray-800',
    ];

    $formatDate = fn($value) => $value ? Carbon::parse($value)->format('d/m/Y H:i') : '-';

    $entityLabel = match ($entityCode) {
        'product' => 'Produto',
        'brand' => 'Marca',
        default => '-',
    };
@endphp

<div class="space-y-6 px-8 pb-16">

    @include('wsdadm.layouts.flash-messages')

    {{-- Cabeçalho --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-xl font-semibold text-gray-800 dark:text-gray-100">
            Avaliação #{{ $review['review_id'] }}
        </h1>

        <span class="rounded-full px-3 py-1 text-xs font-medium {{ $statusColors[$status?->color() ?? 'gray'] }}">
            {{ $status?->label() ?? 'Desconhecido' }}
        </span>
    </div>

    {{-- Dados da avaliação --}}
    <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-800">
        <h2 class="mb-4 text-base font-semibold text-gray-800 dark:text-gray-100">Dados da avaliação</h2>

        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <dt class="text-xs font-medium uppercase text-gray-500">Entidade</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $entityLabel }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-gray-500">Item avaliado</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">
                    {{ $entityName ?? 'Não encontrado' }}
                    <span class="text-gray-500">(ID {{ $review['entity_pk_value'] }})</span>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-gray-500">Nota</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $review['rating'] }}/5</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-gray-500">Título</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $review['title'] }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-gray-500">Likes</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $review['likes_count'] }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-gray-500">Criado em</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $formatDate($review['created_at'] ?? null) }}</dd>
            </div>
            <div class="sm:col-span-3">
                <dt class="text-xs font-medium uppercase text-gray-500">Detalhe</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $review['detail'] ?: '-' }}</dd>
            </div>
        </dl>
    </div>

    {{-- Cliente --}}
    <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-800">
        <h2 class="mb-4 text-base font-semibold text-gray-800 dark:text-gray-100">Cliente</h2>

        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <dt class="text-xs font-medium uppercase text-gray-500">ID</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $review['customer_id'] }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-gray-500">Nome</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $customer?->customer_name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-gray-500">E-mail</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $customer?->customer_email ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-gray-500">Apelido na avaliação</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $review['nickname'] }}</dd>
            </div>
        </dl>
    </div>

</div>
