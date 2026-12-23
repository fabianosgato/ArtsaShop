<?php

namespace Modules\System\Livewire\Grids;

use App\Models\SeoRedirect;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Idea\Framework\Admin\Grids\Grid;

class SeoRedirectGrid extends Grid
{

    public string $heading = 'Redirecionamentos de URL';
    public string $prefix = 'seoRedirectGrid';
    public string $primaryKey = 'redirect_id';
    public string $sortField = 'redirect_id';
    public string $sortDirection = 'desc';

    public function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->query(SeoRedirect::query())
            ->heading($this->heading)
            ->columns([
                TextColumn::make('redirect_id')->label('Id')->toggleable(),
                TextColumn::make('from_path')->label('De')->searchable(['from_path']),
                TextColumn::make('to_path')->label('Para')->searchable(['to_path'])->wrap(),
                TextColumn::make('status_code')->label('Status')->badge()->alignCenter(),
                TextColumn::make('is_active')
                    ->label('Ativo')
                    ->alignCenter()
                    ->formatStateUsing(fn($state) => $state ? 'Sim' : 'Não'),
                TextColumn::make('updated_at')->label('Atualizado em')->dateTime('d/m/Y H:i')->toggleable(),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('edit')
                        ->label('Editar')
                        ->icon('heroicon-o-pencil-square')
                        ->url(fn(SeoRedirect $record): string => route('wsdadm.seo-redirects.edit', [
                            'id' => $record->redirect_id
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
