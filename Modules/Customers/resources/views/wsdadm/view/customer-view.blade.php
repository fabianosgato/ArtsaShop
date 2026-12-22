@php
    use Illuminate\Support\Carbon;

    $formatDate = fn($value) => $value ? Carbon::parse($value)->format('d/m/Y H:i') : '-';
    $formatMoney = fn($value) => 'R$ ' . number_format((float) $value, 2, ',', '.');
@endphp

<div class="space-y-6 px-8 pb-16">

    @include('wsdadm.layouts.flash-messages')

    {{-- Cabeçalho --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-gray-800 dark:text-gray-100">
                Cliente #{{ $customer['customer_id'] }} — {{ $customer['customer_name'] }}
            </h1>
            <p class="text-sm text-gray-500">
                Cadastro de cliente (dados pessoais mascarados na listagem).
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('wsdadm.customers.export', ['id' => $customer['customer_id']]) }}"
               class="rounded-md border border-gray-300 px-3 py-2 text-sm hover:bg-gray-50">
                Exportar dados (LGPD)
            </a>

            <form method="POST"
                  action="{{ route('wsdadm.customers.anonymize', ['id' => $customer['customer_id']]) }}"
                  onsubmit="return confirm('Anonimizar os dados deste cliente? Os pedidos serão preservados.')">
                @csrf
                <button type="submit"
                        class="rounded-md bg-red-600 px-3 py-2 text-sm text-white hover:opacity-90">
                    Anonimizar cliente
                </button>
            </form>
        </div>
    </div>

    {{-- Dados pessoais --}}
    <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-800">
        <h2 class="mb-4 text-base font-semibold text-gray-800 dark:text-gray-100">Dados pessoais</h2>

        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <dt class="text-xs font-medium uppercase text-gray-500">Nome</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $customer['customer_name'] }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-gray-500">E-mail</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $customer['customer_email'] }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-gray-500">CPF/CNPJ</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $customer['vat_number'] ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-gray-500">Data de nascimento</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ ($customer['date_of_birth'] ?? null) ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-gray-500">Cadastrado em</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $formatDate($customer['created_at']) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-gray-500">Atualizado em</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $formatDate($customer['updated_at']) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-gray-500">Consentimento (Termos)</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $formatDate($customer['terms_accepted_at'] ?? null) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-gray-500">Consentimento (Privacidade)</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $formatDate($customer['privacy_accepted_at'] ?? null) }}</dd>
            </div>
        </dl>
    </div>

    {{-- Endereços --}}
    <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-800">
        <h2 class="mb-4 text-base font-semibold text-gray-800 dark:text-gray-100">
            Endereços ({{ $addresses->count() }})
        </h2>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b text-xs uppercase text-gray-500">
                    <tr>
                        <th class="py-2">ID</th>
                        <th class="py-2">Destinatário</th>
                        <th class="py-2">CEP</th>
                        <th class="py-2">Endereço</th>
                        <th class="py-2">Cidade/UF</th>
                        <th class="py-2">Telefone</th>
                        <th class="py-2">Padrões</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($addresses as $address)
                        <tr>
                            <td class="py-2">{{ $address->address_id }}</td>
                            <td class="py-2">{{ $address->recipient_name }}</td>
                            <td class="py-2">{{ $address->postcode }}</td>
                            <td class="py-2">{{ $address->street }}, {{ $address->number }} {{ $address->complement }}</td>
                            <td class="py-2">{{ $address->city }}/{{ $address->region }}</td>
                            <td class="py-2">{{ $address->cellphone }}</td>
                            <td class="py-2">
                                {{ $address->is_default_billing ? 'Cobrança' : '' }}
                                {{ $address->is_default_shipping ? 'Entrega' : '' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-3 text-gray-500">Nenhum endereço cadastrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pedidos --}}
    <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-800">
        <h2 class="mb-4 text-base font-semibold text-gray-800 dark:text-gray-100">
            Pedidos ({{ $orders->count() }})
        </h2>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b text-xs uppercase text-gray-500">
                    <tr>
                        <th class="py-2">Pedido</th>
                        <th class="py-2">Status</th>
                        <th class="py-2">Pagamento</th>
                        <th class="py-2">Total</th>
                        <th class="py-2">Data</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($orders as $order)
                        <tr>
                            <td class="py-2">{{ $order->increment_id }}</td>
                            <td class="py-2">{{ $order->status_label }}</td>
                            <td class="py-2">{{ $order->payment_method }}</td>
                            <td class="py-2">{{ $formatMoney($order->base_grand_total) }}</td>
                            <td class="py-2">{{ $formatDate($order->created_at) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-3 text-gray-500">Nenhum pedido realizado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Auditoria de acesso --}}
    <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-800">
        <h2 class="mb-4 text-base font-semibold text-gray-800 dark:text-gray-100">
            Acessos recentes (LGPD)
        </h2>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b text-xs uppercase text-gray-500">
                    <tr>
                        <th class="py-2">#</th>
                        <th class="py-2">Usuário do admin</th>
                        <th class="py-2">Ação</th>
                        <th class="py-2">IP</th>
                        <th class="py-2">Data</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($accessLogs as $log)
                        <tr>
                            <td class="py-2">{{ $log->log_id }}</td>
                            <td class="py-2">{{ $log->user_name ?? $log->user_id }}</td>
                            <td class="py-2">{{ $log->action }}</td>
                            <td class="py-2">{{ $log->ip }}</td>
                            <td class="py-2">{{ $formatDate($log->created_at) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-3 text-gray-500">Nenhum acesso registrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
