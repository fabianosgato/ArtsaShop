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
namespace Modules\Cms\Livewire\Form;

use App\Models\CmsBlock;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Idea\Framework\Repository\Cms\CmsBlockRepository;
use Idea\Framework\Services\ServiceCache;
use Idea\Framework\View\Wsdadm\Components\FormComponent;
use Illuminate\Support\Facades\Session;


class BlocksForm extends FormComponent
{

    public ?array $data = [];
    public string $title = 'CMS: Blocks de Conteúdo';
    public string $description = 'Inserir um Bloco de Conteúdo';

    protected function getModel(): string
    {
        return CmsBlock::class;
    }

    protected function getTitle(): string
    {
        return 'Bloco de Conteúdo';
    }

    protected function getDescription(): string
    {
        if ($this->isEditing()) {
            return "Atualizar Bloco de Conteúdo: {$this->data['title']}";
        }
        return 'Inserir uma novo Bloco de Conteúdo';
    }

    protected function getSuccessBody(): string
    {
        return 'O Bloco de Conteúdo foi inserido/atualizado com sucesso.';
    }

    protected function getRedirectUrl(): ?string
    {
        return route('wsdadm.cms.blocks');
    }

    /**
     * Salva os registros no banco de dados
     */
    protected function saveData(array $data): ?CmsBlock
    {

        $cmsBlock = CmsBlockRepository::updateOrCreate(
            id: $data['block_id'] ?? null,
            values: $data
        );

        if ($cmsBlock) {

            Session::flash('success', $cmsBlock->wasRecentlyCreated
                ? 'Bloco criado com sucesso!'
                : 'Bloco atualizado com sucesso!');

            // Limpa o cache dos blocos do site
            app(ServiceCache::class)->forgetByTags(['cms']);

        }

        return $cmsBlock;

    }

    protected function getFormSchema(): array
    {
        return [
            Tabs::make('Tabs')->tabs([

                Tabs\Tab::make('Geral')->schema([

                    Hidden::make('block_id'),

                    TextInput::make('title')
                        ->label('Título do Bloco')
                        ->required(),

                    TextInput::make('identifier')
                        ->label('Identificador do Bloco')
                        ->required(),

                    CodeEditor::make('content')
                        ->label('Conteúdo')
                        ->required(false),

                    Radio::make('is_active')
                        ->label('Ativo')
                        ->boolean()
                        ->required(),


                ])

            ])
        ];
    }

}
