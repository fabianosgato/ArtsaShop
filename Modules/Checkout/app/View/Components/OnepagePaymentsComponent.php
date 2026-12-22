<?php

namespace Modules\Checkout\View\Components;

use Illuminate\Support\Facades\Log;
use Illuminate\View\Component;
use Illuminate\View\View;
use Modules\Payments\Facade\PaymentFacade;

class OnepagePaymentsComponent extends Component
{
    public array $methods;

    public function __construct(
        protected PaymentFacade $payments,
        public array $quote
    ) {

        $context = [
            'quote' => $this->quote,
            'customer' => auth()->user(),
        ];

        try {
            // Métodos de pagamento do gateway ativo (Strategy)
            $this->methods = array_values(array_filter(
                $this->payments->gateway()->getAvailableMethods(),
                fn($method) => $method->isAvailable($context)
            ));
        } catch (\Throwable $e) {
            Log::warning('Nenhum gateway de pagamento disponível', ['error' => $e->getMessage()]);
            $this->methods = [];
        }

    }

    public function render(): View|string
    {
        return view('checkout::frontend.components.onepage-payments-component');
    }

}
