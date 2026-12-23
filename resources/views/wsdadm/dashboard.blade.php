<x-wsdadm.app-layout title="Dashboard">
    @include('wsdadm.partials.dashboard.header')

    <section>
        <div class="py-8">
            <div class="mx-auto sm:px-12 lg:px-8 space-y-8">

                @include('wsdadm.partials.dashboard.kpi-cards')

                @include('wsdadm.partials.dashboard.sales-chart')

                @include('wsdadm.partials.dashboard.status-payments')

                @include('wsdadm.partials.dashboard.top-products-stock')

                @include('wsdadm.partials.dashboard.recent-orders')

            </div>
        </div>
    </section>

    @include('wsdadm.partials.dashboard.chart-script')
</x-wsdadm.app-layout>
