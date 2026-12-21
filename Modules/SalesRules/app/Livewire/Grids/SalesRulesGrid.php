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
namespace Modules\SalesRules\Livewire\Grids;

use App\Models\SalesDiscountRule;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Idea\Framework\Admin\Grids\Grid;
use Idea\Framework\Repository\Sales\SalesDiscountRuleRepository;
use Idea\Framework\Services\ServiceCache;


class SalesRulesGrid extends Grid
{

    public string $heading = 'Regras e Cupons de Desconto';
    public string $prefix = 'salesRulesGrid';
    public string $primaryKey = 'rule_id';
    public string $sortField = 'rule_id';
    public string $sortDirection = 'desc';


    public function table(Tables\Table $table): Tables\Table
    {

        return $table
            ->query(SalesDiscountRuleRepository::getData())
            ->heading($this->heading)
            ->columns([

                TextColumn::make('code')
                    ->label("Código/Cupom")
                    ->toggleable(false)
                    ->searchable(['code']),

                TextColumn::make('label')
                    ->label("Nome da Regra")
                    ->toggleable(false)
                    ->searchable(['label']),

                TextColumn::make('rule_type')
                    ->label("Tipo")
                    ->badge()
                    ->formatStateUsing(fn(string $state) => match ($state) {
                        'coupon' => 'Cupom',
                        'payment' => 'Pagamento',
                        'catalog' => 'Catálogo',
                        default => $state,
                    }),

                TextColumn::make('discount_value')
                    ->label("Desconto")
                    ->toggleable(false)
                    ->searchable(['discount_value'])
                    ->formatStateUsing(fn($state, SalesDiscountRule $record) => $record->discount_type === 'percent'
                        ? number_format((float)$state, 2, ',', '.') . '%'
                        : 'R$ ' . number_format((float)$state, 2, ',', '.')),

                TextColumn::make('updated_at')
                    ->label("Atualizado em")
                    ->verticallyAlignCenter()
                    ->alignCenter()
                    ->wrap()
                    ->toggleable()
                    ->dateTime('d/m/Y H:i:s'),

            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('edit')
                        ->label('Editar')
                        ->icon('heroicon-o-pencil-square')
                        ->url(fn(SalesDiscountRule $record): string => route('wsdadm.sales-rules.edit', [
                            'id' => $record->rule_id
                        ])),

                    DeleteAction::make()
                        ->label('Excluir')
                        ->icon('heroicon-o-trash')
                        ->modalHeading("Exclusão da Regra")
                        ->modalDescription("Deseja Excluir essa Regra de Desconto?")
                        ->after(fn() => app(ServiceCache::class)->forgetByTags(['sales_rules']))
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title('Exclusão da Regra')
                                ->body('Regra Excluída com Sucesso')
                        )
                ]),
            ])
            ->paginationPageOptions(
                options: $this->paginationPageOptions
            )
            ->striped()
            ->recordUrl(null)
            ->defaultSort(
                column: $this->sortField,
                direction: $this->sortDirection
            )
            ->persistColumnSearchesInSession()
            ->persistSearchInSession()
            ->persistFiltersInSession();

    }

}
