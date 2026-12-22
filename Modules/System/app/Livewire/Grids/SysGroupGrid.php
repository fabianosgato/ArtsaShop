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

use App\Models\SysGroup;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Idea\Framework\Admin\Grids\Grid;
use Idea\Framework\Repository\System\SysGroupRepository;

final class SysGroupGrid extends Grid
{

    protected string $heading = 'Grupos do sistema';
    public string $primaryKey = 'group_id';
    public string $sortDirection = 'desc';

    public function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->query(SysGroup::query())
            ->heading($this->heading)
            ->columns([
                TextColumn::make('group_name')
                    ->label("Grupo")
                    ->toggleable(false)
                    ->searchable(['group_name']),

                TextColumn::make('status')
                    ->label("Ativo")
                    ->toggleable(false)
                    ->verticallyAlignCenter()
                    ->alignCenter()
                    ->searchable(['status'])
                    ->color(fn(string $state): string => match ($state) {
                        '1' => 'success',
                        '0' => 'warning',
                    })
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
                        ->url(fn(SysGroup $record): string => route('wsdadm.sysgroups.edit', [
                            'id' => $record->group_id
                        ])),

                    Action::make('delete')
                        ->label('Excluir')
                        ->icon(null)
                        ->requiresConfirmation()
                        ->modalHeading("Excluir Grupo de Usuário")
                        ->modalDescription("Deseja Excluir esse Grupo de Usuário?")
                        ->action(function (SysGroup $record): void {

                            try {

                                SysGroupRepository::deleteGroup((int) $record->group_id);

                                Notification::make()
                                    ->success()
                                    ->title('Grupo de Usuário Excluído')
                                    ->body('O Grupo de Usuário foi excluído com sucesso')
                                    ->send();

                            } catch (\Throwable $e) {

                                Notification::make()
                                    ->danger()
                                    ->title('Não foi possível excluir o Grupo')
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
            ->searchable(false)
            ->persistFiltersInSession();

    }

}
