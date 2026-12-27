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

namespace Modules\Catalog\Livewire\Products\Form;

use App\Models\CatalogProduct;
use App\Models\CatalogProductBrand;
use App\Models\CatalogProductStatus;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Idea\Framework\Repository\Catalog\Product\CatalogProductReadRepository;
use Idea\Framework\Repository\Catalog\Tags\CatalogProductTagRepository;
use Idea\Framework\Repository\Eav\EavAttributeSetRepository;
use Idea\Framework\Repository\Eav\EavEntityAttributeOptionRepository;
use Idea\Framework\Repository\Eav\EavEntityAttributeRepository;
use Idea\Framework\View\Wsdadm\Components\Catalog\HasProductForm;
use Idea\Framework\View\Wsdadm\Components\FormComponent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Modules\Catalog\Services\Backend\ProductCrudService;
use Modules\Catalog\Services\CatalogProductService;


class CatalogProductForm extends FormComponent
{

    use HasProductForm;

    public ?array $data = [];
    public string $title = 'Inserir novo Produto';
    public array $configurableAttributes = [];
    public array $childrenData = [];


    protected function getModel(): string
    {
        return CatalogProduct::class;
    }

    protected function getTitle(): string
    {
        if ($this->isEditing()) {
            return "Editar Produto: {$this->data['name']}";
        }
        return 'Inserir um novo Produto';
    }

    protected function getDescription(): string
    {
        if ($this->isEditing()) {
            return "Grupo de Atributo: {$this->data['attribute_set_name']}";
        }
        return 'Inserir um novo Produto';
    }

    protected function getSuccessBody(): string
    {
        return 'A Página de Conteúdo foi inserida/atualizada com sucesso.';
    }

    protected function getRedirectUrl(): ?string
    {
        return route('wsdadm.catalog.products');
    }

    public function mount(array $data = [], array $params = []): void
    {

        $this->data = $data;
        $this->params = $params;

        // Carrega os dados do SEO
        $this->mountSeo($this->data);

        // Carrega os dados dos atributos do produto
        $this->mountFormAttributes(
            attributeSetId: $this->data['attribute_set_id'],
            productId: $this->data['product_id'] ?? null
        );

        // Se for um produto configurável existente, carrega os filhos e atributos configuráveis
        if (!empty($this->data['product_id']) && ($this->data['product_type'] ?? 'simple') === 'configurable') {
            $this->loadChildrenData();
            $this->loadConfigurableAttributes();
        }

        // Inicializa o form
        $this->initializeForm();

    }

    /**
     * Carrega os filhos (variações) do produto configurável
     */
    protected function loadChildrenData(): void
    {
        $productId = $this->data['product_id'] ?? null;
        if (!$productId) {
            return;
        }

        $this->childrenData = CatalogProductReadRepository::getChildren(
            parentId: $productId
        );

    }

    /**
     * Carrega os atributos configuráveis disponíveis no attribute set do produto
     */
    protected function loadConfigurableAttributes(): void
    {
        $attributeSetId = $this->data['attribute_set_id'] ?? null;
        if (!$attributeSetId) {
            $this->configurableAttributes = [];
            return;
        }

        $configurable = EavEntityAttributeRepository::getConfigurableAttributes(
            attributeSetId: $attributeSetId
        );

        $this->configurableAttributes = $configurable->map(function ($item) {
            return [
                'entity_attribute_id' => $item->entity_attribute_id,
                'attribute_id' => $item->attribute_id,
                'attribute_code' => $item->attribute_code,
                'attribute_label' => $item->attribute_label,
                'frontend_input' => $item->frontend_input
            ];
        })->toArray();
    }

    /**
     * Retorna o Form de produtos
     * @return array|\Filament\Actions\Action[]|\Filament\Actions\ActionGroup[]|\Filament\Schemas\Components\Component[]
     */
    protected function getFormSchema(): array
    {
        return [
            Tabs::make('Tabs')->schema([

                Tab::make('Geral')->schema([

                    Fieldset::make('Informações Gerais Sobre o Produto')
                        ->schema([
                            Hidden::make('product_id'),
                            TextInput::make('name')
                                ->label('Nome do Produto')
                                ->required(),

                            Textarea::make('short_description')
                                ->label('Descrição Curta do produto')
                                ->rows(5)
                                ->required(),

                            RichEditor::make('description')
                                ->label('Descrição do produto')
                                ->required(),

                            TextInput::make('slug_key')
                                ->disabled()
                                ->label('URL do Produto')
                                ->helperText('URL do produto no site'),

                            TextInput::make('video_url')
                                ->label('URL do Video do YouTube'),

                            Select::make('product_type')
                                ->label('Tipo do Produto')
                                ->options([
                                    'simple' => 'Simples',
                                    'configurable' => 'Configurável',
                                ])
                                ->default('simple')
                                ->required(),

                        ])
                        ->columns(1)
                        ->extraAttributes([
                            'style' => '
                            background-color: #E9F7F7;
                            @media (prefers-color-scheme: dark) {
                                background-color: #E9F7F7
                            }'
                        ]),

                    Fieldset::make('Informações do SKU')
                        ->schema([
                            TextInput::make('sku')
                                ->label('SKU')
                                ->readOnly(fn() => $this->isEditing())
                                ->rule(fn(Get $get) => Rule::unique('catalog_product', 'sku')
                                    ->ignore($get('product_id'), 'product_id'))
                                ->required(),

                            TextInput::make('ean')
                                ->label('EAN')
                                ->helperText('EAN/NBM do Produto')
                                ->required(),

                        ])
                        ->columns()
                        ->extraAttributes([
                            'style' => '
                            background-color: #FCF7F8;
                            @media (prefers-color-scheme: dark) {
                                background-color: #FCF7F8
                            }'
                        ]),

                    Fieldset::make('Categorização')
                        ->schema([
                            Select::make('attribute_set_id')
                                ->label('Grupo de Atributos')
                                ->options(EavAttributeSetRepository::getAttibuteSetOptions())
                                ->required()
                                ->searchable()
                                ->live()
                                ->afterStateUpdated(function ($state, $old, Get $get) {
                                    if ($state === $old) {
                                        return;
                                    }

                                    // Num novo produto o grupo é aplicado no save
                                    $productId = $get('product_id');

                                    if (!$productId) {
                                        return;
                                    }

                                    CatalogProductService::updateAttributeSet(
                                        productId: (int) $productId,
                                        attributeSetId: (int) $state
                                    );

                                }),

                            Select::make('brand_id')
                                ->label('Marca')
                                ->options(CatalogProductBrand::query()->pluck('brand_name', 'brand_id'))
                                ->required()
                                ->searchable(),

                            Select::make('tags')
                                ->label('Tags do Produto')
                                ->multiple()
                                ->searchable()
                                ->preload()
                                ->options(CatalogProductTagRepository::getOptions())
                                ->createOptionForm([
                                    TextInput::make('tag_name')
                                        ->label('Nome da Tag')
                                        ->required(),
                                ])
                                ->createOptionUsing(function (array $data) {
                                    return CatalogProductTagRepository::firstOrCreateByName(
                                        $data['tag_name']
                                    )->tag_id;
                                }),

                        ])
                        ->columns()
                        ->extraAttributes([
                            'style' => '
                            background-color: #FCF7F8;
                            @media (prefers-color-scheme: dark) {
                                background-color: #FCF7F8
                            }'
                        ]),

                    // Bloco do produto que mostra o status de estoque
                    Fieldset::make('Estoque e Entrega')
                        ->schema([
                            // Prazo de entrega padrão
                            TextInput::make('manufacturing_time')
                                ->label('Prazo de Fabricação/Postagem')
                                ->default('15')
                                ->helperText('Prazo de Fabricação/Postagem do produto em dias úteis')
                                ->required(false),

                            Select::make('status_id')
                                ->label('Status do Produto')
                                ->options(
                                    options: CatalogProductStatus::query()->pluck('status', 'status_id')
                                )
                                ->required(),

                            TextInput::make('qty')
                                ->numeric()
                                ->label('Estoque')
                                ->required(),

                        ])
                        ->columns(1)
                        ->extraAttributes([
                            'style' => '
                            background-color: #FCF7F8;
                            @media (prefers-color-scheme: dark) {
                                background-color: #FCF7F8
                            }'
                        ]),

                ]),
                // Tab de SEO do produto
                Tab::make('SEO')->schema(
                    $this->seoTab()
                ),
                // Tab de Pesos do produto
                Tab::make('Pesos e Medidas')->schema(
                    $this->formWeights()
                ),
                // Tab de Preços do produto
                Tab::make('Preços')->schema(
                    $this->formPrices()
                ),
                // Atributos do produto
                Tab::make('Atributos')->schema(
                    $this->formAttributes(
                        attributeSetId: $this->data['attribute_set_id']
                    )
                ),
                // Tab de Variações do produto configurável
                Tab::make('Variações')->schema(
                    $this->formVariations()
                )
                ->visible(fn(Get $get) => $get('product_type') === 'configurable' && count($this->configurableAttributes) > 0),
                // Imagens do produto
                Tab::make('Imagens')->schema(
                    $this->formImages(
                        productId: $this->data['product_id'] ?? null
                    )
                )

            ])

        ];

    }

    /**
     * Retorna o schema da aba de Variações (matriz de produtos filhos)
     * @return array
     */
    protected function formVariations(): array
    {
        $productId = $this->data['product_id'] ?? null;
        $isEditing = !empty($productId);

        $schema = [];

        // Seleção de atributos configuráveis
        if ($isEditing) {
            $schema[] = Select::make('configurable_attributes')
                ->label('Atributos Configuráveis')
                ->multiple()
                ->options(
                    collect($this->configurableAttributes)->mapWithKeys(fn($attr) => [
                        $attr['attribute_id'] => "{$attr['attribute_label']} : {$attr['attribute_id']}",
                    ])->toArray()
                )
                ->required()
                ->helperText('Selecione os atributos que gerarão as variações (ex: Cor, Tamanho).')
                ->live()
                ->afterStateUpdated(function ($state) {
                    $this->childrenData = [];
                });
        }

        // Tabela de filhos existentes
        if ($isEditing && count($this->childrenData) > 0) {
            $schema[] = \Filament\Forms\Components\Fieldset::make('Produtos Filhos (Variações)')
                ->schema([
                    \Filament\Forms\Components\Html::make('variations_table')
                        ->html($this->renderVariationsTable())
                ]);
        } elseif ($isEditing) {
            $schema[] = \Filament\Forms\Components\TextInput::make('placeholder')
                ->label('Variações')
                ->helperText('Nenhuma variação gerada ainda. Selecione os atributos e clique em "Gerar Matriz".')
                ->disabled();
        }

        // Botão para gerar matriz
        if ($isEditing) {
            $schema[] = Actions::make([
                Action::make('generateMatrix')
                    ->label('Gerar Matriz de Variações')
                    ->action(function (array $data, Get $get) {
                        $attributeIds = $get('configurable_attributes') ?? [];
                        $this->generateMatrix(['configurable_attributes' => $attributeIds]);
                    })
                    ->color('success')
                    ->visible(fn(Get $get) => !empty($get('configurable_attributes'))),
            ]);
        }

        return $schema;

    }

    /**
     * Renderiza a tabela de variações como HTML
     * @return string
     */
    protected function renderVariationsTable(): string
    {

        if (empty($this->childrenData)) {
            return '<p class="text-muted">Nenhuma variação encontrada.</p>';
        }

        $html = '<table class="w-full border-collapse text-sm">';
        $html .= '<thead><tr>';
        $html .= '<th class="border p-2 text-left">SKU</th>';
        $html .= '<th class="border p-2 text-left">Nome</th>';
        $html .= '<th class="border p-2 text-left">Estoque</th>';
        $html .= '<th class="border p-2 text-left">Preço</th>';
        $html .= '<th class="border p-2 text-left">EAN</th>';
        $html .= '<th class="border p-2 text-left">Ação</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($this->childrenData as $child) {
            $html .= '<tr>';
            $html .= '<td class="border p-2">' . ($child['sku'] ?? '-') . '</td>';
            $html .= '<td class="border p-2">' . ($child['name'] ?? '-') . '</td>';
            $html .= '<td class="border p-2 text-center">' . ($child['qty'] ?? 0) . '</td>';
            $html .= '<td class="border p-2 text-center">R$ ' . number_format($child['price'] ?? 0, 2, ',', '.') . '</td>';
            $html .= '<td class="border p-2">' . ($child['ean'] ?? '-') . '</td>';
            $html .= '<td class="border p-2 text-center">
                <a href="' . route('wsdadm.catalog.products.edit', ['id' => $child['product_id']]) . '" class="text-blue-600 hover:underline">Editar</a>
            </td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';

        return $html;
    }

    /**
     * Gera a matriz de variações para o produto configurável
     * @param array $data
     * @return void
     */
    protected function generateMatrix(array $data): void
    {

        $productId = $this->data['product_id'] ?? null;
        if (!$productId) {
            session()->flash('error', 'Produto não identificado.');
            return;
        }

        $attributeIds = $data['configurable_attributes'] ?? [];

        if (empty($attributeIds)) {
            session()->flash('error', 'Selecione pelo menos um atributo configurável.');
            return;
        }

        // Busca o produto pai
        $parent = CatalogProductReadRepository::getProductById(
            productId: $productId
        );

        if (!$parent) {
            session()->flash('error', 'Produto pai não encontrado.');
            return;
        }

        // Busca os atributos configuráveis e suas opções
        $configurableAttributes = EavEntityAttributeRepository::getConfigurableAttributes(
            attributeSetId: $parent->attribute_set_id
        )->whereIn('attribute_id', $attributeIds);

        if ($configurableAttributes->isEmpty()) {
            session()->flash('error', 'Nenhum atributo configurável válido selecionado.');
            return;
        }

        // Busca as opções de cada atributo
        $attributeOptions = [];
        foreach ($configurableAttributes as $attr) {
            $options = EavEntityAttributeOptionRepository::getData()
                ->where('attribute_id', '=', $attr->attribute_id)
                ->where('entity_attribute_id', '=', $attr->entity_attribute_id)
                ->orderBy('sort_order')
                ->get(['option_name', 'option_value'])
                ->toArray();

            $attributeOptions[$attr->attribute_id] = [
                'name' => $attr->attribute_id,
                'options' => $options,
            ];

        }

        // Gera o produto cartesiano (todas as combinações)
        $combinations = $this->cartesianProduct($attributeOptions);

        if (count($combinations) > 100) {
            session()->flash('error', 'A matriz geraria ' . count($combinations) . ' combinações. O limite máximo é 100.');
            return;
        }

        // Prepara os dados para criação dos filhos
        $childrenData = [];
        foreach ($combinations as $combo) {
            $skuParts = [$parent->sku];
            foreach ($combo as $attrId => $optionValue) {
                $skuParts[] = $optionValue;
            }
            $sku = implode('-', $skuParts);

            $childrenData[] = [
                'sku' => $sku,
                'attribute_values' => $combo,
                'price' => $parent->price,
                'stock' => $parent->qty,
                'ean' => $parent->ean,
            ];
        }

        // Cria os filhos via repositório
        try {
            app(ProductCrudService::class)
                ->createConfigurableChildren(
                    parentId: $productId,
                    combinations: $childrenData
                );

            $this->loadChildrenData();
            session()->flash('success', count($childrenData) . ' variação(ões) gerada(s) com sucesso.');
        } catch (\Throwable $e) {
            Log::error('Erro ao gerar matriz de variações', [
                'product_id' => $productId,
                'error' => $e->getMessage(),
            ]);
            session()->flash('error', 'Erro ao gerar variações: ' . $e->getMessage());
        }
    }

    /**
     * Gera o produto cartesiano de um array de opções
     * @param array $attributeOptions
     * @return array
     */
    protected function cartesianProduct(array $attributeOptions): array
    {
        $result = [[]];

        foreach ($attributeOptions as $attrId => $data) {
            $options = $data['options'];
            $newResult = [];

            foreach ($result as $combo) {
                foreach ($options as $option) {
                    $newCombo = $combo;
                    $newCombo[$attrId] = $option['option_value'];
                    $newResult[] = $newCombo;
                }
            }

            $result = $newResult;
        }

        return $result;
    }

    protected function saveData(array $data): ?Model
    {
        try {
            // Usar transação para garantir atomicidade
            return DB::transaction(function () use ($data) {

                $catalogProduct = app(ProductCrudService::class)->saveOrUpdate(
                    productSku: $data['sku'],
                    payload: app(ProductCrudService::class)->buildProductPayload($data)
                );

                if ($catalogProduct) {
                    $isUpdating = !empty($data['product_id']);
                    Session::flash('success', $isUpdating
                        ? 'Produto Atualizado com sucesso'
                        : 'Produto Criado com sucesso'
                    );
                    return $catalogProduct;
                }

                Session::flash('error', 'Erro ao salvar o Produto');
                return null;
            });

        } catch (\Throwable $e) {
            // Log do erro para debugging
            Log::error('Erro ao salvar produto', [
                'data' => $data,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $isUpdating = !empty($data['product_id']);
            Session::flash('error', $isUpdating
                ? "Erro ao Atualizar o Produto: {$e->getMessage()}"
                : "Erro ao Criar o Produto: {$e->getMessage()}"
            );

            return null;
        }
    }

}
