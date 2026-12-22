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
namespace Modules\Customers\Livewire\Grids;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Idea\Framework\Admin\Grids\Grid;
use Idea\Framework\Repository\Customer\CustomerEntityRepository;
use Modules\Customers\Support\Mask;

class CustomerGrid extends Grid
{

    public string $heading = 'Clientes Cadastrados';
    public string $prefix = 'customerGrid';
    public string $primaryKey = 'customer_id';
    public string $sortField = 'customer_id';
    public string $sortDirection = 'desc';

    public function table(Tables\Table $table): Tables\Table
    {

        return $table
            ->query(CustomerEntityRepository::getData())
            ->heading($this->heading)
            ->columns([

                TextColumn::make('customer_id')
                    ->label('Id')
                    ->toggleable(false)
                    ->searchable(['customer_id']),

                TextColumn::make('customer_name')
                    ->label('Nome')
                    ->toggleable(false)
                    ->searchable(['customer_name']),

                // E-mail mascarado (LGPD: minimização na listagem)
                TextColumn::make('customer_email')
                    ->label('E-mail')
                    ->toggleable(false)
                    ->formatStateUsing(fn($state) => Mask::email($state))
                    ->searchable(['customer_email']),

                // Documento mascarado
                TextColumn::make('vat_number')
                    ->label('CPF/CNPJ')
                    ->toggleable()
                    ->formatStateUsing(fn($state) => Mask::document($state)),

                TextColumn::make('created_at')
                    ->label('Cadastrado em')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(),

            ])
            ->recordActions([
                ActionGroup::make([

                    Action::make('view')
                        ->label('Visualizar')
                        ->icon('heroicon-o-eye')
                        ->url(fn($record): string => route('wsdadm.customers.view', [
                            'id' => $record->customer_id
                        ])),

                    Action::make('export')
                        ->label('Exportar dados')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->url(fn($record): string => route('wsdadm.customers.export', [
                            'id' => $record->customer_id
                        ])),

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
            ->persistSearchInSession()
            ->persistFiltersInSession();

    }

}
