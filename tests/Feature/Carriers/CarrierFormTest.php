<?php

namespace Tests\Feature\Carriers;

use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Carriers\Livewire\Form\CarrierForm;
use Tests\TestCase;

class CarrierFormTest extends TestCase
{

    public function test_form_renders(): void
    {
        Livewire::test(CarrierForm::class, ['data' => [], 'params' => []])
            ->assertOk();
    }

    public function test_fixed_method_state(): void
    {
        $component = Livewire::test(CarrierForm::class, ['data' => [], 'params' => []])
            ->fillForm([
                'carrier_name' => 'Teste Fixo',
                'method_code' => 'fixed',
                'title' => 'Frete Fixo',
                'status' => true,
                'charge_type' => 'item',
                'fixed_cost' => 15.90,
            ])
            ->assertHasNoFormErrors()
            ->assertSet('data.method_code', 'fixed')
            ->assertSet('data.charge_type', 'item');

        // Estado desidratado (o que seria persistido)
        $state = $component->instance()->form->getState();

        $this->assertSame(15.9, $state['fixed_cost']);
    }

    public function test_free_method_state(): void
    {
        Livewire::test(CarrierForm::class, ['data' => [], 'params' => []])
            ->fillForm([
                'carrier_name' => 'Teste Grátis',
                'method_code' => 'free',
                'title' => 'Entrega Grátis',
                'status' => true,
                'min_subtotal' => 199.90,
            ])
            ->assertHasNoFormErrors()
            ->assertSet('data.method_code', 'free')
            ->assertSet('data.min_subtotal', 199.90);
    }

    public function test_weight_method_state(): void
    {
        Livewire::test(CarrierForm::class, ['data' => [], 'params' => []])
            ->fillForm([
                'carrier_name' => 'Teste Correios',
                'method_code' => 'weight',
                'title' => 'PAC',
                'status' => true,
                'pricing_type' => 'GREATER_WEIGHT',
                'multiplier' => 2,
                'weight_cost_kg' => 10.5,
                'highest_cost_kg' => 80,
            ])
            ->assertHasNoFormErrors()
            ->assertSet('data.pricing_type', 'GREATER_WEIGHT')
            ->assertSet('data.multiplier', 2);
    }

    public function test_required_fields(): void
    {
        $component = Livewire::test(CarrierForm::class, ['data' => [], 'params' => []])
            ->fillForm([
                'carrier_name' => null,
                'method_code' => null,
            ]);

        try {
            $component->instance()->form->getState();
            $this->fail('A validação deveria ter falhado.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('data.carrier_name', $e->errors());
            $this->assertArrayHasKey('data.method_code', $e->errors());
        }
    }

    public function test_editing_prefills_data(): void
    {
        $data = [
            'carrier_id' => 1,
            'carrier_name' => 'Valor Fixo',
            'method_code' => 'fixed',
            'title' => 'Frete Fixo',
            'status' => true,
            'charge_type' => 'order',
            'fixed_cost' => 15.90,
            'sort_order' => 3,
        ];

        Livewire::test(CarrierForm::class, ['data' => $data, 'params' => []])
            ->assertSet('data.carrier_id', 1)
            ->assertSet('data.method_code', 'fixed')
            ->assertSet('data.fixed_cost', 15.9)
            ->assertSet('data.sort_order', 3);
    }

}
