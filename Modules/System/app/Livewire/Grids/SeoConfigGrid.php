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

use App\Models\SeoMetaTag;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Idea\Framework\Admin\Grids\Grid;
use Idea\Framework\Repository\Seo\SeoMetaTagRepository;
use Idea\Framework\Services\ServiceCache;

class SeoConfigGrid extends Grid
{

    protected string $heading = 'Gerenciamento de MetaTags para o SEO';
    protected string $primaryKey = 'seo_meta_tag_id';

    public function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->query(SeoMetaTagRepository::getData())
            ->heading($this->heading)
            ->columns([

                TextColumn::make('input_label')
                    ->label("Nome")
                    ->toggleable(false)
                    ->searchable(['name']),

                TextColumn::make('property')
                    ->label("Propriedade")
                    ->toggleable(false)
                    ->searchable(['property']),

                TextColumn::make('group')
                    ->label("Grupo")
                    ->toggleable(false)
                    ->searchable(['group']),

                TextColumn::make('default_value')
                    ->label("Valor Padrão")
                    ->toggleable(false)
                    ->searchable(['default_value']),

                TextColumn::make('status')
                    ->label("Status")
                    ->toggleable(false)
                    ->verticallyAlignCenter()
                    ->alignCenter()
                    ->searchable(['status'])
                    ->color(fn(string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'warning',
                    })
                    ->formatStateUsing(function ($state) {
                        return ($state == 'active' ? 'Habilitado' : 'Desabilitado');
                    })
                    ->extraHeaderAttributes([
                        'class' => 'w-8'
                    ]),

            ])
            ->recordActions([

                ActionGroup::make([

                    Action::make('edit')
                        ->label('Editar')
                        ->url(fn(SeoMetaTag $record): string => route('wsdadm.seo-config.edit', [
                            'id' => $record->seo_meta_tag_id
                        ])),

                    Action::make('delete')
                        ->label('Excluir')
                        ->icon(null)
                        ->requiresConfirmation()
                        ->modalHeading('Exclusão da Meta Tag')
                        ->modalDescription('Deseja Excluir essa Meta Tag? Os valores vinculados às páginas também serão excluídos.')
                        ->action(function (SeoMetaTag $record): void {

                            SeoMetaTagRepository::delete((int) $record->seo_meta_tag_id);

                            // Limpa o cache de SEO das páginas
                            app(ServiceCache::class)->forgetByTags(['seo-meta']);

                            Notification::make()
                                ->success()
                                ->title('Meta Tag Excluída')
                                ->body('A Meta Tag foi excluída com sucesso')
                                ->send();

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
