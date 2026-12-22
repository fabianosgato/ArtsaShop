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

namespace Modules\System\Livewire\Grids;

use App\Models\SysModule;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Idea\Framework\Admin\Grids\Grid;
use Idea\Framework\Repository\System\SysModuleRepository;

final class SysModuleGrid extends Grid
{

    public string $heading = 'Módulos do Sistema';
    public string $primaryKey = 'module_order';
    public string $sortDirection = 'ASC';

    public function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->query(SysModule::query())
            ->heading($this->heading)
            ->columns([
                TextColumn::make('module_name')
                    ->label("Módulo")
                    ->toggleable(false)
                    ->searchable(['module_name']),

                TextColumn::make('module_order')
                    ->label("Ordenação")
                    ->verticallyAlignCenter()
                    ->alignCenter()
                    ->toggleable(false)
                    ->searchable(['module_order']),

                TextColumn::make('status')
                    ->label("Ativo")
                    ->toggleable(false)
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

                    // Edicao do Grupo
                    Action::make('edit')
                        ->label('Editar')
                        ->url(fn(SysModule $record): string => route('wsdadm.sysmodules.edit', [
                            'id' => $record->module_id
                        ])),

                    Action::make('sysmenus')
                        ->label('Menus do Sistema')
                        ->url(fn(SysModule $record): string => route('wsdadm.sysmenu', [
                            'moduleId' => $record->module_id
                        ])),

                    Action::make('delete')
                        ->label('Excluir')
                        ->icon(null)
                        ->requiresConfirmation()
                        ->modalHeading("Excluir Módulo do sistema")
                        ->modalDescription("Deseja Excluir esse Módulo do sistema?")
                        ->action(function (SysModule $record): void {

                            try {

                                SysModuleRepository::deleteModule((int) $record->module_id);

                                Notification::make()
                                    ->success()
                                    ->title('Módulo do sistema Excluído')
                                    ->body('O Módulo do sistema foi excluído com sucesso')
                                    ->send();

                            } catch (\Throwable $e) {

                                Notification::make()
                                    ->danger()
                                    ->title('Não foi possível excluir o Módulo')
                                    ->body($e->getMessage())
                                    ->send();

                            }

                        }),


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
