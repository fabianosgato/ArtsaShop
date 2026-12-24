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

namespace Modules\SalesRules\Livewire\Form;

use App\Models\SalesDiscountRule;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\RawJs;
use Idea\Framework\Repository\Catalog\Category\CatalogCategoryRepository;
use Idea\Framework\Repository\Eav\EavAttributeSetRepository;
use Idea\Framework\Repository\Sales\SalesDiscountRuleRepository;
use Idea\Framework\Repository\Sales\SalesDiscountRuleTargetRepository;
use Idea\Framework\Services\ServiceCache;
use Idea\Framework\View\Wsdadm\Components\FormComponent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Modules\SalesRules\Services\DiscountRuleService;

class SalesRulesForm extends FormComponent
{

    public function mount(array $data = [], array $params = []): void
    {

        $this->data = $data;
        $this->params = $params;

        // Inicializa o form
        $this->initializeForm();

    }

    protected function getModel(): string
    {
        return SalesDiscountRule::class;
    }

    protected function getTitle(): string
    {
        return 'Regras de Desconto';
    }

    protected function getDescription(): string
    {
        if ($this->isEditing()) {
            return "Atualizar Regra de Desconto: {$this->data['label']} ({$this->data['code']})";
        }
        return 'Inserir nova Regra de Desconto';
    }

    protected function getSuccessBody(): string
    {
        return 'A Regra de Desconto foi inserida/atualizada com sucesso.';
    }

    protected function getRedirectUrl(): ?string
    {
        return route('wsdadm.sales-rules');
    }

    protected function getFormSchema(): array
    {

        // Opções de categorias (árvore achatada com indentação)
        $categoryOptions = $this->categoryOptions(
            CatalogCategoryRepository::getTree()
        );

        return [
            Tabs::make('Tabs')->tabs([

                Tabs\Tab::make('Geral')->schema([

                    Hidden::make('rule_id'),

                    Fieldset::make('Informações Gerais da regra de Desconto/Cupom')
                        ->schema([

                            TextInput::make('label')
                                ->label('Nome da Regra')
                                ->helperText('Nome da regra para ser mostrada no site')
                                ->required(),

                            TextInput::make('code')
                                ->label('Código/Cupom')
                                ->helperText('Código da Regra ou Cupom de desconto que deve ser utilizado no site')
                                ->visible(fn(Get $get) => $get('rule_type') !== 'catalog')
                                ->rule(fn(Get $get) => Rule::unique(
                                    table: 'sales_discount_rule',
                                    column: 'code'
                                )->ignore($get('rule_id'), 'rule_id')),

                            Select::make('rule_type')
                                ->label('Tipo da Regra:')
                                ->options([
                                    'coupon' => 'Código de Cupom',
                                    'payment' => 'Usar em pagamentos',
                                    'catalog' => 'Catálogo de Produtos'
                                ])
                                ->required()
                                ->live()
                                ->searchable(false),

                            TextInput::make('discount_value')
                                ->label('Valor do desconto')
                                ->helperText('Valor do desconto a ser aplicado')
                                ->stripCharacters('')
                                ->mask(RawJs::make(<<<'JS'
                                    $money($input, ',', '.', 2)
                                JS))
                                ->formatStateUsing(fn ($state) => ! $state ? null : number_format($state, 2, ',', '.'))
                                ->dehydrateStateUsing(fn ($state) => (float) str_replace(['.', ','], ['', '.'], $state))
                                ->default(false),

                            Select::make('discount_type')
                                ->label('Tipo de desconto:')
                                ->options([
                                    'percent' => 'Porcentagem',
                                    'fixed' => 'Valor Fixo',
                                ])
                                ->required()
                                ->searchable(false),

                            Radio::make('is_active')
                                ->label('Regra ativa')
                                ->helperText('Quando Habilitado, pode ser usado no site')
                                ->boolean(),

                            TextInput::make('priority')
                                ->label('Prioridade:')
                                ->helperText('A prioridade define a ordenação quando a regra deve ser aplicada, se for zero (0) somente ela será aplicada')
                                ->required(false),

                        ])->columns(1),
                ]),

                Tabs\Tab::make('Aplicar Regra')->schema([

                    Fieldset::make('Onde aplicar a Regra')
                        ->schema([

                            Select::make('payment_method')
                                ->label('Tipo pagamento:')
                                ->options([
                                    'pix' => 'Pix',
                                    'credit_card' => 'Cartão de Crédito',
                                    'boleto' => 'Boleto',
                                ])
                                ->required(false)
                                ->searchable(false)
                                ->visible(fn(Get $get) => $get('rule_type') !== 'catalog'),

                            Repeater::make('targets')
                                ->label('Alvos da regra')
                                ->helperText('Categorias ou grupos de atributos onde a regra será aplicada no catálogo')
                                ->visible(fn(Get $get) => $get('rule_type') === 'catalog')
                                ->schema([

                                    Select::make('target_type')
                                        ->label('Tipo do alvo')
                                        ->options([
                                            'category' => 'Categoria',
                                            'attribute_set' => 'Grupo de Atributos',
                                        ])
                                        ->required()
                                        ->live()
                                        ->searchable(false),

                                    Select::make('entity_id')
                                        ->label('Alvo')
                                        ->options(fn(Get $get) => $get('target_type') === 'attribute_set'
                                            ? EavAttributeSetRepository::getData()
                                                ->orderBy('attribute_set_name')
                                                ->pluck('attribute_set_name', 'attribute_set_id')
                                                ->toArray()
                                            : $categoryOptions
                                        )
                                        ->searchable()
                                        ->required(),

                                    Toggle::make('include_children')
                                        ->label('Aplicar nas subcategorias')
                                        ->helperText('Vale para a categoria marcada e todos os filhos')
                                        ->default(true)
                                        ->visible(fn(Get $get) => $get('target_type') === 'category'),

                                ])
                                ->defaultItems(0)
                                ->addActionLabel('Adicionar alvo')
                                ->reorderable(false)
                                ->collapsible()
                                ->columns(3),

                        ])->columns(1),
                ]),

                Tabs\Tab::make('Descontos na Regra')->schema([

                    Fieldset::make('Configurações de valores')
                        ->schema([

                            TextInput::make('max_usage')
                                ->label('Valor máximo de usos')
                                ->helperText('Valor máximo de usos desse cupom para ele ficar desativado')
                                ->numeric()
                                ->default(0)
                                ->dehydrateStateUsing(fn ($state) => (int) ($state ?? 0)),

                            TextInput::make('min_subtotal')
                                ->label('Valor mínimo')
                                ->helperText('Valor mínimo no carrinho para a regra ser aplicada'),

                            TextInput::make('max_subtotal')
                                ->label('Valor máximo')
                                ->helperText('Valor máximo no carrinho para a regra ser aplicada'),

                            DatePicker::make('starts_at')
                                ->label('Inicia em:')
                                ->helperText('Data de início da promoção/cupom'),

                            DatePicker::make('ends_at')
                                ->label('Finaliza em:')
                                ->helperText('Data de finalização da promoção/cupom')
                                ->filled(),

                        ])->columns(1),

                ])

            ])
        ];

    }

    protected function saveData(array $data): ?Model
    {

        // Alvos da regra (categorias/grupos de atributos)
        $targets = $data['targets'] ?? [];
        unset($data['targets']);

        // ID da regra (null quando é uma nova regra)
        $ruleId = !empty($data['rule_id']) ? (int) $data['rule_id'] : null;

        // Contexto derivado do tipo da regra
        $data['apply_to'] = ($data['rule_type'] === 'catalog') ? 'product' : 'cart';

        // Regras de catálogo não têm cupom: gera um código interno único quando vazio
        if ($data['rule_type'] === 'catalog' && empty($data['code'])) {
            $data['code'] = app(DiscountRuleService::class)->generateCatalogCode(
                label: $data['label'],
                ignoreRuleId: $ruleId
            );
        }

        $salesDiscountRule = SalesDiscountRuleRepository::updateOrCreate(
            id: $ruleId,
            values: $data
        );

        if ($salesDiscountRule) {

            // Sincroniza os alvos (somente regras de catálogo)
            SalesDiscountRuleTargetRepository::syncForRule(
                ruleId: (int) $salesDiscountRule->rule_id,
                targets: $data['rule_type'] === 'catalog' ? $targets : []
            );

            // Invalida o cache das regras (catálogo/produto)
            app(ServiceCache::class)->forgetByTags(['sales_rules']);

        }

        if ($ruleId) {
            Session::flash('success', 'Regra atualizada com sucesso!');

        } else {
            Session::flash('success', 'Regra criada com sucesso!');
        }

        return $salesDiscountRule;

    }

    /**
     * Achata a árvore de categorias em opções (id => nome indentado)
     * @param array $tree
     * @param int $level
     * @return array
     */
    private function categoryOptions(array $tree, int $level = 0): array
    {

        $options = [];

        foreach ($tree as $node) {

            $options[$node['id']] = str_repeat('— ', $level) . $node['name'];

            if (!empty($node['children'])) {
                $options += $this->categoryOptions($node['children'], $level + 1);
            }

        }

        return $options;

    }

}
