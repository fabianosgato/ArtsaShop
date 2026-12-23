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
namespace Modules\System\Livewire\Form;

use App\Models\SeoMetaTag;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Idea\Framework\Repository\Seo\SeoMetaTagRepository;
use Idea\Framework\View\Wsdadm\Components\FormComponent;
use Illuminate\Support\Facades\Session;

class SeoConfigForm extends FormComponent
{

    public ?array $data = [];

    protected function getModel(): string
    {
        return SeoMetaTag::class;
    }

    protected function getTitle(): string
    {
        return 'Configuração da MetaTag para SEO';
    }

    protected function getDescription(): string
    {
        if ($this->isEditing()) {
            return "Atualizar a MetaTag: {$this->data['name']}";
        }
        return 'Inserir uma nova MetaTag';
    }

    protected function getSuccessBody(): string
    {
        return 'O Status de produto foi inserido/atualizado com sucesso.';
    }

    protected function getRedirectUrl(): ?string
    {
        return route('wsdadm.seo-config');
    }

    protected function getFormSchema(): array
    {
        return [
            Tabs::make('Tabs')->tabs([

                Tab::make('Informações da MetaTag')->schema([

                    Hidden::make('seo_meta_tag_id'),

                    TextInput::make('name')
                        ->label('Nome')
                        ->required(),

                    TextInput::make('property')
                        ->label('Propriedade')
                        ->required(),

                    TextInput::make('default_value')
                        ->label('Valor Padrão')
                        ->required(false),

                    TextInput::make('input_label')
                        ->label('Rótulo')
                        ->required(),

                    TextInput::make('input_placeholder')
                        ->label('Espaço reservado')
                        ->required(false),

                    TextInput::make('input_info')
                        ->label('Texto de informação do campo')
                        ->required(),

                    Select::make('group')
                        ->label('Grupo')
                        ->helperText('Informe o grupo que essa meta-tag pertence')
                        ->options([
                            'article' => 'MetaTag Artigo',
                            'og' => 'MetaTag para Open Graph ',
                            'twitter' => 'MetaTag para o Twitter',
                            'webmaster_tools' => 'MetaTag para o Google',
                        ]),

                    Select::make('input_type')
                        ->label('Tipo de Campo')
                        ->helperText('Informe o tipo de campo que será exibido nos formulários')
                        ->options([
                            'text' => 'Texto',
                            'file' => 'Arquivo ',
                            'number' => 'texto que aceita somente números',
                            'url' => 'texto que aceita somente URL',
                        ]),

                    Select::make('visibility')
                        ->label('Visibilidade')
                        ->helperText('Informe a visibilidade que este campo terá nas páginas do site')
                        ->options([
                            'page' => 'Página',
                            'global' => 'Global'
                        ]),

                    Radio::make('status')
                        ->options([
                            'active' => 'Habilitado',
                            'inactive' => 'Desabilitado'
                        ])

                ]),

            ])
        ];
    }

    protected function saveData(array $data): SeoMetaTag
    {

        $seoMetaTag = SeoMetaTagRepository::updateOrCreate(
            id: $data['seo_meta_tag_id'] ?? null,
            values: [
                'name' => $data['name'] ?? null,
                'property' => $data['property'] ?? null,
                'status' => $data['status'] ?? 'inactive',
                'group' => $data['group'] ?? null,
                'input_type' => $data['input_type'] ?? 'text',
                'default_value' => $data['default_value'] ?? null,
                'input_placeholder' => $data['input_placeholder'] ?? null,
                'input_label' => $data['input_label'] ?? null,
                'input_info' => $data['input_info'] ?? null,
                'visibility' => $data['visibility'] ?? 'page',
            ]
        );

        if ($seoMetaTag) {
            Session::flash('success', 'SEO MetaTag Inserida/Atualizada com Sucesso!');
        } else
            Session::flash('error', 'Erro ao salvar a SEO MetaTag!');

        return $seoMetaTag;

    }


}
