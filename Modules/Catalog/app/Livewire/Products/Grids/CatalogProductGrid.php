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
namespace Modules\Catalog\Livewire\Products\Grids;

// use AlperenErsoy\FilamentExport\Actions\FilamentExportBulkAction;
use App\Models\CatalogProductBrand;
use App\Models\CatalogProductStatus;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Idea\Framework\Admin\Grids\Grid;
use Idea\Framework\Repository\Catalog\CatalogProductsRepository;
use Idea\Framework\Repository\Eav\EavAttributeSetRepository;
use Idea\Framework\Repository\Eav\EavEntityAttributeRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Modules\Catalog\Services\Backend\ProductCrudService;

final class CatalogProductGrid extends Grid
{

    use InteractsWithTable;
    use InteractsWithForms;


    public function table(Tables\Table $table): Tables\Table
    {

        return $table
            ->query(app(CatalogProductsRepository::class)->getData())
            ->heading('Produtos Cadastrados')
            ->columns([

                Tables\Columns\ImageColumn::make('thumbnail')
                    ->label('')
                    ->width(80)
                    ->toggleable(false)
                    ->extraImgAttributes(['loading' => 'lazy'])
                    ->extraHeaderAttributes([
                        'class' => 'adm-wd-30'
                    ]),

                TextColumn::make('product_type')
                    ->label("Tipo")
                    ->toggleable(false)
                    ->searchable(['catalog_product.product_type'])
                    ->extraHeaderAttributes([
                        'class' => 'adm-wd-40'
                    ]),

                TextColumn::make('sku')
                    ->label("SKU")
                    ->toggleable(false)
                    ->searchable(['catalog_product.sku'])
                    ->extraHeaderAttributes([
                        'class' => 'adm-wd-40'
                    ]),

                TextColumn::make('name')
                    ->label("Produto")
                    ->toggleable(false)
                    ->wrap()
                    ->description(
                        fn(Model $record): HtmlString => new HtmlString("<strong>Grupo de Atributos</strong>: $record->attribute_set_name")
                    )
                    ->searchable(['catalog_product.name'])
                    ->formatStateUsing(fn(string $state): HtmlString => new HtmlString($state))
                    ->markdown()
                    ->html(),

                TextColumn::make('weight')
                    ->label("Peso")
                    ->toggleable(false)
                    ->numeric()
                    ->verticallyAlignCenter()
                    ->alignCenter()
                    ->formatStateUsing(function ($state) {
                        return "$state Kg";
                    })
                    ->extraHeaderAttributes([
                        'class' => 'adm-wd-40'
                    ]),

                TextColumn::make('qty')
                    ->label("Qty")
                    ->toggleable(false)
                    ->numeric()
                    ->verticallyAlignCenter()
                    ->alignCenter()
                    ->extraHeaderAttributes([
                        'class' => 'adm-wd-40'
                    ]),

                TextColumn::make('final_price')
                    ->label("Preço Final")
                    ->numeric()
                    ->verticallyAlignCenter()
                    ->toggleable(false)
                    ->alignCenter()
                    ->formatStateUsing(function ($state) {
                        return formatPrice($state);
                    })
                    ->extraHeaderAttributes([
                        'class' => 'adm-wd-50'
                    ]),

                TextColumn::make('catalog_product_status.status')
                    ->label("Status")
                    ->wrap()
                    ->toggleable(false)
                    ->verticallyAlignCenter()
                    ->alignCenter()
                    ->searchable(false)
                    ->extraHeaderAttributes([
                        'class' => 'adm-wd-30'
                    ]),

                TextColumn::make('product_type')
                    ->label("Tipo do Produto")
                    ->wrap()
                    ->toggleable(false)
                    ->verticallyAlignCenter()
                    ->alignCenter()
                    ->searchable(false)
                    ->formatStateUsing(function (string $state): string {
                        return match ($state) {
                            'configurable' => 'Configurável',
                            default => 'Simples',
                        };
                    })
                    ->extraHeaderAttributes([
                        'class' => 'adm-wd-30'
                    ]),

                TextColumn::make('updated_at')
                    ->label("Atualizado em")
                    ->verticallyAlignCenter()
                    ->alignCenter()
                    ->wrap()
                    ->toggleable(false)
                    ->dateTime('d/m/Y H:i:s')
                    ->extraHeaderAttributes([
                        'class' => 'adm-wd-30'
                    ]),
            ])
            ->filters([

                // Filtro para o Grupo de Atributos
                Tables\Filters\SelectFilter::make('eav_attributes_set.attribute_set_name')
                    ->label('Grupo de Atributos')
                    ->options(EavAttributeSetRepository::getOptionsData())
                    ->getSearchResultsUsing(fn(string $search): array => (
                    EavAttributeSetRepository::getOptionsData($search)
                    ))
                    ->searchable()
                    ->preload()
                    ->attribute('catalog_product.attribute_set_id'),

                // Filtro para o status do produto
                Tables\Filters\SelectFilter::make('catalog_product.brand')
                    ->label('Marca do produto')
                    ->options(
                        CatalogProductBrand::query()
                            ->orderBy('brand_name')
                            ->pluck('brand_name', 'brand_id')
                            ->toArray()
                    )
                    ->searchable()
                    ->preload()
                    ->attribute('catalog_product.brand_id'),

                // Filtro para o status do produto
                Tables\Filters\SelectFilter::make('catalog_product_status.status')
                    ->label('Status do produto')
                    ->options(CatalogProductStatus::query()->pluck('status', 'status_id')->toArray())
                    ->searchable()
                    ->preload()
                    ->attribute('catalog_product_status.status_id'),

            ])
            ->recordActions([

                ActionGroup::make([

                    Action::make('edit')
                        ->label('Editar')
                        ->url(fn(Model $record): string => route('wsdadm.catalog.products.edit', [
                            'id' => $record->product_id
                        ])),

                    Action::make('delete')
                        ->label('Excluir')
                        ->icon(null)
                        ->requiresConfirmation()
                        ->modalHeading("Excluir do Produto")
                        ->modalDescription("Deseja Excluir esse Produto")
                        ->action(function (Model $record): void {

                            // Exclui o produto e os dados relacionados (mídia, preços, SEO, UrlRewrite...)
                            ProductCrudService::deleteProduct(
                                productId: $record->product_id
                            );

                            Notification::make()
                                ->success()
                                ->title('Produto Excluído')
                                ->body('Produto Excluído com sucesso')
                                ->send();

                        }),

                    Action::make('view_info')
                        ->label('Visualizar informações')
                        ->action(
                            fn(Model $record) => $this->showView($record->product_id)
                        ),

                ])
            ])
            ->toolbarActions([

                BulkActionGroup::make([

                    // Ação de atualização em massa do Tipo do Produto
                    BulkAction::make('updateProductType')
                        ->label("Alterar Tipo do Produto")
                        ->icon('heroicon-o-shield-check')
                        ->form([
                            Select::make('product_type')
                                ->label('Tipo do Produto')
                                ->options([
                                    'simple' => 'Simples',
                                    'configurable' => 'Configurável',
                                ])
                                ->required()
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $targetType = $data['product_type'];
                            $skipped = 0;
                            $updated = 0;

                            foreach ($records as $record) {
                                // Quando o tipo alvo for Configurável, apenas produtos cujo
                                // grupo de atributos possua um atributo Select com
                                // is_configurable = 1 podem ser alterados.
                                if ($targetType === 'configurable'
                                    && !EavEntityAttributeRepository::hasConfigurableAttribute(
                                        attributeSetId: (int) $record->attribute_set_id
                                    )
                                ) {
                                    $skipped++;
                                    continue;
                                }

                                CatalogProductsRepository::updateProduct(
                                    id: (int) $record->product_id,
                                    attributes: [
                                        'product_type' => $targetType,
                                        'sku' => $record->sku,
                                    ]
                                );
                                $updated++;
                            }

                            if ($skipped > 0) {
                                Notification::make()
                                    ->warning()
                                    ->title('Tipo do Produto Atualizado Parcialmente')
                                    ->body("{$updated} produto(s) atualizado(s) e {$skipped} produto(s) não possuiam atributo configurável para alteração.")
                                    ->send();
                            } else {
                                Notification::make()
                                    ->success()
                                    ->title('Tipo do Produto Atualizado')
                                    ->body("{$updated} produto(s) atualizado(s) com sucesso.")
                                    ->send();
                            }
                        }),

                    BulkAction::make('updateAttributeSets')
                        ->label("Alterar Grupo de Atributos")
                        ->icon('heroicon-o-check-badge')
                        ->form([
                            Select::make('attribute_set_id')
                                ->label('Grupo de Atributos')
                                ->options(EavAttributeSetRepository::getAttibuteSetOptions())
                                ->required()
                                ->searchable()
                        ])
                        ->action(function (Collection $records, array $data): void {
                            foreach ($records as $record) {
                                app(CatalogProductsRepository::class)->updateAttributeSet(
                                    productId: $record->product_id,
                                    attributeSetId: $data['attribute_set_id']
                                );
                            }
                        }),

                    BulkAction::make('updateBrands')
                        ->label("Alterar Marca")
                        ->icon('heroicon-o-tag')
                        ->form([
                            Select::make('brand_id')
                                ->label('Marcas')
                                ->options(CatalogProductBrand::query()->pluck('brand_name', 'brand_id'))
                                ->required()
                                ->searchable()
                        ])
                        ->action(function (Collection $records, array $data): void {
                            foreach ($records as $record) {
                                CatalogProductsRepository::updateProductBrand(
                                    productId: $record->product_id,
                                    brandId: (int) $data['brand_id']
                                );
                            }
                        })
                        ->deselectRecordsAfterCompletion()
                        ->successNotification(
                            Notification::make()->success()
                                ->title('Sucesso !!!')
                                ->body('Marcas Alteradas com Sucesso')
                        ),

                    // Ação de Excluir os produtos em Massa
                    BulkAction::make('deleteProducts')
                        ->label("Excluir Produtos")
                        ->icon('heroicon-o-trash')
                        ->requiresConfirmation()
                        ->modalHeading("Você deseja excluir esses produtos?")
                        ->deselectRecordsAfterCompletion()
                        ->successNotification(
                            Notification::make()->success()
                                ->title('Sucesso !!!')
                                ->body('Produtos Excluídos com Sucesso')
                        )
                        ->action(function (Collection $records, array $data): void {
                            foreach ($records as $record) {
                                app(ProductCrudService::class)->deleteProduct(
                                    productId:$record->product_id
                                );
                            }
                        }),

                ])->label('Ações')

            ])
            ->paginationPageOptions([30, 60, 90, 120])
            ->striped()
            ->recordUrl(null)
            ->defaultSort('catalog_product.product_id', 'desc')
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->persistColumnSearchesInSession();

    }

    public function showView($rowId): void
    {
        $route = json_encode([
            'route' => route('wsdadm.catalog.products.show', ['id' => $rowId])
        ]);

        $this->js('window.showLeft(' . $route . ')');
    }

}
