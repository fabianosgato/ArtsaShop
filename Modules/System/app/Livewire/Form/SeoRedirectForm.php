<?php

namespace Modules\System\Livewire\Form;

use App\Models\SeoRedirect;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Idea\Framework\View\Wsdadm\Components\FormComponent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Session;

class SeoRedirectForm extends FormComponent
{

    public ?array $data = [];

    protected function getModel(): string
    {
        return SeoRedirect::class;
    }

    protected function getTitle(): string
    {
        return 'Redirecionamentos de URL';
    }

    protected function getDescription(): string
    {
        if ($this->isEditing()) {
            return "Atualizar Redirect: {$this->data['from_path']}";
        }

        return 'Inserir um novo Redirect';
    }

    protected function getSuccessBody(): string
    {
        return 'O Redirect foi inserido/atualizado com sucesso.';
    }

    protected function getRedirectUrl(): ?string
    {
        return route('wsdadm.seo-redirects');
    }

    protected function saveData(array $data): ?Model
    {

        $redirect = SeoRedirect::query()->updateOrCreate(
            attributes: [
                'redirect_id' => $data['redirect_id'] ?? null,
            ],
            values: [
                'from_path' => trim((string) $data['from_path'], '/'),
                'to_path' => trim((string) $data['to_path']),
                'status_code' => (int) ($data['status_code'] ?? 301),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]
        );

        Session::flash('success', $redirect->wasRecentlyCreated
            ? 'Redirect criado com sucesso!'
            : 'Redirect atualizado com sucesso!');

        return $redirect;
    }

    protected function getFormSchema(): array
    {
        return [
            Tabs::make('Tabs')->tabs([
                Tab::make('Informações do Redirect')->schema([
                    Hidden::make('redirect_id'),
                    TextInput::make('from_path')
                        ->label('URL de origem')
                        ->helperText('Caminho sem a barra inicial. Ex.: produto-antigo')
                        ->required(),
                    TextInput::make('to_path')
                        ->label('URL de destino')
                        ->helperText('Ex.: /produto-novo ou https://...')
                        ->required(),
                    Select::make('status_code')
                        ->label('Status')
                        ->options([
                            301 => '301 (Permanente)',
                            302 => '302 (Temporário)',
                        ])
                        ->default(301)
                        ->required(),
                    Radio::make('is_active')
                        ->label('Ativo')
                        ->boolean()
                        ->required(),
                ]),
            ]),
        ];
    }
}
