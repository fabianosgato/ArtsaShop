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
namespace Modules\Review\Livewire\Grids;

use App\Models\Review;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Idea\Framework\Admin\Grids\Grid;
use Idea\Framework\Repository\Reviews\ReviewEntityRepository;
use Idea\Framework\Repository\Reviews\ReviewRepository;
use Modules\Review\Enums\ReviewStatus;
use Modules\Review\Services\ReviewService;

class ReviewGrid extends Grid
{

    public string $heading = 'Avaliações de Produtos e Marcas';
    public string $prefix = 'reviewGrid';
    public string $primaryKey = 'review_id';
    public string $sortField = 'review_id';
    public string $sortDirection = 'desc';

    public function table(Tables\Table $table): Tables\Table
    {

        return $table
            ->query(
                ReviewRepository::getData()
                    ->join('review_entity', 'review_entity.entity_id', '=', 'reviews.entity_id')
                    ->addSelect(['reviews.*', 'review_entity.entity_code'])
            )
            ->heading($this->heading)
            ->columns([

                TextColumn::make('review_id')
                    ->label('Id')
                    ->toggleable(false)
                    ->searchable(['review_id']),

                TextColumn::make('entity_code')
                    ->label('Entidade')
                    ->badge()
                    ->formatStateUsing(fn(?string $state) => match ($state) {
                        'product' => 'Produto',
                        'brand' => 'Marca',
                        default => $state ?? '-',
                    }),

                TextColumn::make('entity_pk_value')
                    ->label('ID da entidade')
                    ->toggleable(),

                TextColumn::make('nickname')
                    ->label('Cliente')
                    ->toggleable(false)
                    ->searchable(['nickname']),

                TextColumn::make('rating')
                    ->label('Nota')
                    ->alignCenter()
                    ->toggleable(false),

                TextColumn::make('title')
                    ->label('Título')
                    ->toggleable(false)
                    ->searchable(['title'])
                    ->limit(40),

                TextColumn::make('likes_count')
                    ->label('Likes')
                    ->alignCenter()
                    ->toggleable(),

                TextColumn::make('status_id')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn($state) => ReviewStatus::fromId((int) $state)?->label() ?? $state)
                    ->color(fn($state) => ReviewStatus::fromId((int) $state)?->color() ?? 'gray'),

                TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(),

            ])
            ->filters([

                SelectFilter::make('status_id')
                    ->label('Status')
                    ->options(ReviewStatus::options()),

                SelectFilter::make('entity_id')
                    ->label('Entidade')
                    ->options(
                        ReviewEntityRepository::getData()->pluck('entity_code', 'entity_id')->toArray()
                    ),

            ])
            ->recordActions([
                ActionGroup::make([

                    Action::make('view')
                        ->label('Visualizar')
                        ->icon('heroicon-o-eye')
                        ->url(fn(Review $record): string => route('wsdadm.reviews.view', [
                            'id' => $record->review_id
                        ])),

                    Action::make('approve')
                        ->label('Aprovar')
                        ->icon('heroicon-o-check')
                        ->color('success')
                        ->visible(fn(Review $record) => (int) $record->status_id !== ReviewStatus::APPROVED->value)
                        ->requiresConfirmation()
                        ->action(function (Review $record): void {

                            app(ReviewService::class)->moderate(
                                $record->review_id,
                                ReviewStatus::APPROVED->value
                            );

                            Notification::make()
                                ->success()
                                ->title('Avaliação aprovada')
                                ->send();

                        }),

                    Action::make('reject')
                        ->label('Rejeitar')
                        ->icon('heroicon-o-x-mark')
                        ->color('warning')
                        ->visible(fn(Review $record) => (int) $record->status_id !== ReviewStatus::REJECTED->value)
                        ->requiresConfirmation()
                        ->action(function (Review $record): void {

                            app(ReviewService::class)->moderate(
                                $record->review_id,
                                ReviewStatus::REJECTED->value
                            );

                            Notification::make()
                                ->warning()
                                ->title('Avaliação rejeitada')
                                ->send();

                        }),

                    Action::make('delete')
                        ->label('Excluir')
                        ->icon(null)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Excluir Avaliação')
                        ->modalDescription('Deseja Excluir essa Avaliação?')
                        ->action(function (Review $record): void {

                            app(ReviewService::class)->deleteReview($record->review_id);

                            Notification::make()
                                ->success()
                                ->title('Avaliação excluída')
                                ->send();

                        }),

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
