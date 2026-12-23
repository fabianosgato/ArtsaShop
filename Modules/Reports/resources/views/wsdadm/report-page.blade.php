<x-wsdadm.app-layout>
    <section>
        <x-slot name="header">
            <div class="mx-auto px-8">
                <h2 class="text-lg font-semibold text-gray-800">Relatórios</h2>
            </div>
        </x-slot>

        <div class="mx-auto px-8 pb-16">
            @livewire('reports::report-page')
        </div>
    </section>
</x-wsdadm.app-layout>
