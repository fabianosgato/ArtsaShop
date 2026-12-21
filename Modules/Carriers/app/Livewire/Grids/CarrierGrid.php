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

namespace Modules\Carriers\Livewire\Grids;

use App\Models\SysCarrier;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Idea\Framework\Admin\Grids\Grid;

class CarrierGrid extends Grid
{

    protected string $heading = 'Transportadoras do Sistema';
    protected string $primaryKey = 'carrier_id';

    public function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->query(SysCarrier::query())
            ->heading($this->heading)
            ->columns([

                TextColumn::make('carrier_id')
                    ->label("Id")
                    ->toggleable()
                    ->searchable(['carrier_id'])
                    ->extraHeaderAttributes([
                        'class' => 'w-8'
                    ]),

                TextColumn::make('carrier_name')
                    ->label("Transportadora")
                    ->toggleable()
                    ->searchable(['carrier_name']),

                TextColumn::make('method_code')
                    ->label("Método")
                    ->badge()
                    ->formatStateUsing(fn(?string $state) => match ($state) {
                        'fixed' => 'Valor Fixo',
                        'free' => 'Entrega Grátis',
                        'weight' => 'Correios (peso)',
                        default => $state ?? '-',
                    })
                    ->toggleable(),

                TextColumn::make('title')
                    ->label("Título no Site")
                    ->toggleable()
                    ->searchable(['title']),

                TextColumn::make('status')
                    ->label("Ativo")
                    ->toggleable()
                    ->verticallyAlignCenter()
                    ->alignCenter()
                    ->searchable(['status'])
                    ->formatStateUsing(function ($state) {
                        return ($state == 1 ? 'Habilitado' : 'Desabilitado');
                    })
                    ->extraHeaderAttributes([
                        'class' => 'w-8'
                    ]),

            ])
            ->recordActions([

                ActionGroup::make([

                    Action::make('edit')
                        ->label('Editar')
                        ->url(fn(SysCarrier $record): string => route('wsdadm.carriers.edit', [
                            'id' => $record->carrier_id
                        ])),

                    DeleteAction::make()
                        ->label('Excluir')
                        ->icon(null)
                        ->modalHeading("Excluir Transportadora")
                        ->modalDescription("Deseja Excluir Essa Transportadora?")
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title('Transportadora Excluída')
                                ->body('A Transportadora foi excluída com sucesso'),
                        )
                ])

            ])
            ->paginationPageOptions(
                options: $this->paginationPageOptions
            )
            ->striped()
            ->recordUrl(null)
            ->defaultSort(
                column: $this->primaryKey,
                direction: $this->sortDirection
            )
            ->persistFiltersInSession();

    }

}
