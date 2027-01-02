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
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\RawJs;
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
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rule;
use Modules\Catalog\Services\Backend\ProductCrudService;
use Modules\Catalog\Services\CatalogProductService;


class CatalogProductForm extends FormComponent
{

    use HasProductForm;

    public ?array $data = [];
    public string $title = 'Inserir novo Produto';
    public array $configurableAttributes = [];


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
            $slugKey = $this->data['slug_key'] ?? null;
            $url = $slugKey ? url('/' . $slugKey) : '';

            return (string) new HtmlString(
                "<a href=\"{$url}\" target=\"_blank\" class=\"text-bluemine-600 hover:underline\">Ver produto</a>"
            );
        }

        return (string) new HtmlString('Inserir um novo Produto');
    }

    protected function getSuccessBody(): string
    {
        return 'O Produto foi inserido/atualizado com sucesso.';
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

        $this->data['children'] = collect(CatalogProductReadRepository::getChildren(
            parentId: $productId
        ))->map(fn($child) => [
            'product_id' => $child['product_id'] ?? null,
            'sku' => $child['sku'] ?? null,
            'name' => $child['name'] ?? null,
            'qty' => $child['qty'] ?? 0,
            'price' => $child['price'] ?? 0,
            'ean' => $child['ean'] ?? null,
        ])->toArray();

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
                                ->helperText('EAN/NBM do Produto'),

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
                ->label('Escolha os atributos para gerar as variações de produtos')
                ->multiple()
                ->options(
                    collect($this->configurableAttributes)->mapWithKeys(fn($attr) => [
                        $attr['attribute_id'] => "{$attr['attribute_label']} : {$attr['attribute_id']}",
                    ])->toArray()
                )
                ->helperText('Selecione os atributos que gerarão as variações (ex: Cor, Tamanho).')
                ->live()
                ->afterStateUpdated(function ($state) {
                    $this->data['children'] = [];
                });
        }

        // Lista de filhos existentes (Repeater nativo do Filament)
        if ($isEditing) {
            $schema[] = Fieldset::make('Produtos Filhos (Variações)')
                ->schema([
                    Repeater::make('children')
                        ->label('Variações')
                        ->helperText('Edite as variações abaixo. Cada linha é um produto filho (SKU, estoque, preço e EAN).')
                        ->schema([
                            Hidden::make('product_id'),

                            TextInput::make('sku')
                                ->label('SKU')
                                ->required(),

                            TextInput::make('name')
                                ->label('Nome')
                                ->required(),

                            TextInput::make('qty')
                                ->label('Estoque')
                                ->numeric()
                                ->required(),

                            TextInput::make('price')
                                ->label('Preço')
                                ->inputMode('decimal')
                                ->prefix('R$')
                                ->mask(RawJs::make(<<<'JS'
                                    $money($input, ',', '.', 2)
                                JS))
                                ->formatStateUsing(fn($state) => !$state ? null : number_format(floatval($state), 2, ',', '.'))
                                ->dehydrateStateUsing(fn($state) => (float)str_replace(['.', ','], ['', '.'], $state))
                                ->required(),

                            TextInput::make('ean')
                                ->label('EAN')
                                ->helperText('EAN/NBM do Produto'),
                        ])
                        ->columns(6)
                        ->itemLabel(fn(array $state): ?string => $state['sku'] ?? 'Nova variação')
                        ->collapsible()
                        ->reorderable()
                        ->addActionLabel('Adicionar variação')
                        ->defaultItems(0),
                ]);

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

        // Prepara os dados para o Repeater (variações filhas)
        $childrenData = [];
        foreach ($combinations as $combo) {
            $skuParts = [$parent->sku];
            foreach ($combo as $attrId => $optionValue) {
                $skuParts[] = $optionValue;
            }
            $sku = implode('-', $skuParts);

            $childrenData[] = [
                'product_id' => null,
                'sku' => $sku,
                'name' => $parent->name . ' - ' . $sku,
                'qty' => $parent->qty,
                'price' => $parent->price,
                'ean' => $parent->ean,
            ];
        }

        // Atualiza o estado do Repeater para o usuário editar antes de salvar
        $this->data['children'] = $childrenData;

        session()->flash('success', count($childrenData) . ' variação(ões) gerada(s). Revise e salve.');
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

                // Extrai os filhos antes de salvar o pai (o Repeater usa a chave 'children')
                $children = $data['children'] ?? [];
                unset($data['children']);

                $catalogProduct = app(ProductCrudService::class)->saveOrUpdate(
                    productSku: $data['sku'],
                    payload: app(ProductCrudService::class)->buildProductPayload($data)
                );

                if (!$catalogProduct) {
                    Session::flash('error', 'Erro ao salvar o Produto');
                    return null;
                }

                // Processa variações filhas somente para produtos configuráveis existentes
                $productId = $catalogProduct->product_id ?? $catalogProduct->id ?? null;
                $isConfigurable = !empty($data['product_type']) && $data['product_type'] === 'configurable';

                if ($isConfigurable && $productId) {
                    $this->syncChildren($productId, $children);
                }

                $isUpdating = !empty($data['product_id']);
                Session::flash('success', $isUpdating
                    ? 'Produto Atualizado com sucesso'
                    : 'Produto Criado com sucesso'
                );
                return $catalogProduct;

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

    protected function syncChildren(int $productId, array $children): void
    {
        // Busca os filhos existentes no banco (retorna array, converte para collection)
        $existingChildren = collect(CatalogProductReadRepository::getChildren(
            parentId: $productId
        ))->keyBy('product_id');

        $submittedIds = [];

        foreach ($children as $child) {
            $childId = $child['product_id'] ?? null;
            $submittedIds[] = $childId;

            $sku = $child['sku'] ?? null;
            $name = $child['name'] ?? null;
            $qty = (int) ($child['qty'] ?? 0);
            $price = (float) ($child['price'] ?? 0);
            $ean = $child['ean'] ?? null;

            if (blank($sku)) {
                continue;
            }

            if ($childId && $existingChildren->has($childId)) {
                // Atualiza filho existente
                CatalogProduct::query()
                    ->withoutGlobalScope('store')
                    ->where('product_id', '=', $childId)
                    ->where('parent_id', '=', $productId)
                    ->update([
                        'sku' => $sku,
                        'name' => $name,
                        'qty' => $qty,
                        'ean' => $ean,
                        'updated_at' => now(),
                    ]);

                // Atualiza preço
                app(\Idea\Framework\Repository\Catalog\Prices\CatalogProductPricesRepository::class)
                    ->updatePrices(
                        productId: $childId,
                        attributes: [
                            'product_id' => $childId,
                            'price' => $price,
                            'final_price' => $price,
                        ]
                    );
            } else {
                // Cria novo filho
                $parent = CatalogProduct::query()
                    ->withoutGlobalScope('store')
                    ->where('product_id', '=', $productId)
                    ->first();

                if (!$parent) {
                    continue;
                }

                CatalogProduct::query()
                    ->withoutGlobalScope('store')
                    ->insert([
                        'sku' => $sku,
                        'name' => $name,
                        'qty' => $qty,
                        'ean' => $ean,
                        'product_type' => 'simple',
                        'parent_id' => $productId,
                        'attribute_set_id' => $parent->attribute_set_id,
                        'brand_id' => $parent->brand_id,
                        'status_id' => $parent->status_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                $newChild = CatalogProduct::query()
                    ->withoutGlobalScope('store')
                    ->where('sku', '=', $sku)
                    ->where('parent_id', '=', $productId)
                    ->first();

                if ($newChild) {
                    app(\Idea\Framework\Repository\Catalog\Prices\CatalogProductPricesRepository::class)
                        ->updatePrices(
                            productId: $newChild->product_id,
                            attributes: [
                                'product_id' => $newChild->product_id,
                                'price' => $price,
                                'final_price' => $price,
                            ]
                        );
                }
            }
        }

        // Exclui filhos que existiam mas não estão mais na lista submetida
        $existingIds = $existingChildren->keys()->toArray();
        $toDelete = array_diff($existingIds, $submittedIds);

        foreach ($toDelete as $childId) {
            CatalogProduct::query()
                ->withoutGlobalScope('store')
                ->where('product_id', '=', $childId)
                ->where('parent_id', '=', $productId)
                ->delete();
        }
    }

}
