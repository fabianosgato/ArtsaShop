<?php

namespace Modules\System\Livewire\Grids;

use App\Models\Seo404Log;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Idea\Framework\Admin\Grids\Grid;

class Seo404LogGrid extends Grid
{

    public string $heading = 'URLs não encontradas (404)';
    public string $prefix = 'seo404Grid';
    public string $primaryKey = 'log_id';
    public string $sortField = 'hits';
    public string $sortDirection = 'desc';

    public function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->query(Seo404Log::query())
            ->heading($this->heading)
            ->columns([
                TextColumn::make('path')->label('URL')->searchable(['path'])->wrap(),
                TextColumn::make('hits')->label('Acessos')->alignCenter()->sortable(['hits']),
                TextColumn::make('last_seen_at')->label('Último acesso')->dateTime('d/m/Y H:i'),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('create_redirect')
                        ->label('Criar Redirect')
                        ->icon('heroicon-o-arrow-path')
                        ->url(fn(Seo404Log $record): string => route('wsdadm.seo-redirects.insert', [
                            'from' => $record->path
                        ])),
                    DeleteAction::make()->label('Excluir')->icon(null),
                ]),
            ])
            ->paginationPageOptions(options: $this->paginationPageOptions)
            ->striped()
            ->recordUrl(null)
            ->defaultSort($this->sortField, $this->sortDirection)
            ->persistSearchInSession();
    }
}
