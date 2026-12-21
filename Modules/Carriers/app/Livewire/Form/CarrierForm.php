<?php
/**
 * Fabiano Gato
 *
 * NOTICE OF LICENSE
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 *
 * É concedida permissão, gratuitamente, a qualquer pessoa que obtenha uma cópia
 * deste software e arquivos de documentação associados
 *
 *****************************************************
 *
 * @copyright    Copyright (c) Fabiano Gato
 * @author       Fabiano Gato <fabianogattoti@gmail.com>
 *
 */

namespace Modules\Carriers\Livewire\Form;

use App\Models\SysCarrier;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Utilities\Get;
use Idea\Framework\Repository\System\SysCarrierRepository;
use Idea\Framework\View\Wsdadm\Components\FormComponent;
use Illuminate\Support\Facades\Session;


class CarrierForm extends FormComponent
{

    public ?array $data = [];

    protected function getModel(): string
    {
        return SysCarrier::class;
    }

    protected function getTitle(): string
    {
        return 'Transportadoras';
    }

    protected function getDescription(): string
    {
        if ($this->isEditing()) {
            return "Atualizar Transportadoras do sistema: {$this->data['carrier_name']}";
        }
        return 'Inserir uma nova Transportadora';
    }

    protected function getSuccessBody(): string
    {
        return 'A Transportadora foi inserida/atualizada com sucesso.';
    }

    protected function getRedirectUrl(): ?string
    {
        return route('wsdadm.carriers');
    }

    protected function saveData(array $data): SysCarrier
    {

        // Normaliza campos com default do banco (evita NULL explícito)
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['multiplier'] = (int) ($data['multiplier'] ?? 1);
        $data['charge_type'] = $data['charge_type'] ?? 'order';
        $data['fixed_cost'] = $data['fixed_cost'] ?? 0;

        $sysCarrier = SysCarrierRepository::updateOrCreate(
            id: $data['carrier_id'],
            values: $data
        );

        if (!empty($data['carrier_id'])) {
            Session::flash('success', 'Transportadora atualizada com sucesso!');

        } else {
            Session::flash('success', 'Transportadora criada com sucesso!');
        }

        return $sysCarrier;

    }

    protected function getFormSchema(): array
    {
        return [
            Tabs::make('Tabs')->tabs([

                Tabs\Tab::make('Informações da Transportadora')->schema([

                    Hidden::make('carrier_id'),

                    Fieldset::make('Geral')
                        ->schema([

                            TextInput::make('carrier_name')
                                ->label('Nome da Transportadora')
                                ->helperText('Nome usado no painel administrativo')
                                ->required(),

                            Select::make('method_code')
                                ->label('Método de Entrega')
                                ->helperText('Método usado no cálculo do frete')
                                ->options([
                                    'fixed' => 'Valor Fixo',
                                    'free' => 'Entrega Grátis',
                                    'weight' => 'Correios (por peso)',
                                ])
                                ->required()
                                ->live()
                                ->searchable(false),

                            TextInput::make('title')
                                ->label('Título no Site')
                                ->helperText('Título exibido para o cliente no checkout'),

                            TextInput::make('sort_order')
                                ->label('Ordem')
                                ->helperText('Ordem de exibição das opções de entrega')
                                ->numeric()
                                ->default(0),

                            Radio::make('status')
                                ->label('Transportadora Ativa?')
                                ->boolean()
                                ->required(),

                        ])->columns(2),

                    Fieldset::make('Valor Fixo')
                        ->visible(fn(Get $get) => $get('method_code') === 'fixed')
                        ->schema([

                            Select::make('charge_type')
                                ->label('Tipo de Cobrança')
                                ->options([
                                    'order' => 'Por Pedido',
                                    'item' => 'Por Item',
                                ])
                                ->default('order')
                                ->required(fn(Get $get) => $get('method_code') === 'fixed')
                                ->searchable(false),

                            TextInput::make('fixed_cost')
                                ->label('Valor do Frete')
                                ->numeric()
                                ->prefix('R$')
                                ->required(fn(Get $get) => $get('method_code') === 'fixed'),

                        ])->columns(2),

                    Fieldset::make('Entrega Grátis')
                        ->visible(fn(Get $get) => $get('method_code') === 'free')
                        ->schema([

                            TextInput::make('min_subtotal')
                                ->label('Valor Mínimo do Pedido')
                                ->helperText('Deixe vazio para a entrega grátis estar sempre disponível')
                                ->numeric()
                                ->prefix('R$'),

                        ])->columns(1),

                    Fieldset::make('Correios / Peso')
                        ->visible(fn(Get $get) => $get('method_code') === 'weight')
                        ->schema([

                            Select::make('pricing_type')
                                ->label('Tipo de Cálculo')
                                ->options([
                                    'WEIGHT' => 'Peso',
                                    'GREATER_WEIGHT' => 'Maior peso (peso cubado)',
                                ])
                                ->default('WEIGHT')
                                ->required(fn(Get $get) => $get('method_code') === 'weight')
                                ->searchable(false),

                            TextInput::make('multiplier')
                                ->label('Multiplicador')
                                ->numeric()
                                ->default(1),

                            TextInput::make('weight_cost_kg')
                                ->label('Custo por Kg')
                                ->numeric()
                                ->prefix('R$'),

                            TextInput::make('highest_cost_kg')
                                ->label('Custo Máximo')
                                ->helperText('Limite máximo do frete por peso (0 = sem limite)')
                                ->numeric()
                                ->prefix('R$'),

                        ])->columns(2),

                    Fieldset::make('Mensagens')
                        ->schema([

                            Textarea::make('error_message')
                                ->label('Mensagem de Erro Apresentada')
                                ->helperText('Exibida quando a entrega não estiver disponível')
                                ->rows(3),

                        ])->columns(1),

                ])

            ])

        ];
    }

}
