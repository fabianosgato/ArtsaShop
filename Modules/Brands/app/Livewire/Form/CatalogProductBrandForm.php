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
namespace Modules\Brands\Livewire\Form;

use App\Models\CatalogProductBrand;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Idea\Framework\Repository\Catalog\Brand\CatalogProductBrandRepository;
use Idea\Framework\Repository\System\SysUrlRewriteRepository;
use Idea\Framework\View\Wsdadm\Components\FormComponent;
use Idea\Framework\View\Wsdadm\Concerns\HasSeoForm;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class CatalogProductBrandForm extends FormComponent
{

    use HasSeoForm;

    public ?array $data = [];
    public string $title = 'Marca de Produtos';
    public string $description = 'Inserir uma nova marca';

    protected function getModel(): string
    {
        return CatalogProductBrand::class;
    }

    protected function seoObject(): string
    {
        return 'brand';
    }

    protected function seoObjectId(): ?string
    {
        return $this->data['brand_id'] ?? null;
    }

    protected function getTitle(): string
    {
        return 'Marcas';
    }

    protected function getDescription(): string
    {
        if ($this->isEditing()) {
            return "Atualizar Marca: {$this->data['brand_name']}";
        }
        return 'Inserir uma nova Marca';
    }

    protected function getSuccessBody(): string
    {
        return 'A Marca foi inserida/atualizada com sucesso.';
    }

    protected function getRedirectUrl(): ?string
    {
        return route('wsdadm.brands');
    }


    public function mount(array $data = [], array $params = []): void
    {
        $this->data = $data;
        $this->params = $params;
        // Carrega os dados do SEO
        $this->mountSeo($this->data);
        // Inicializa o form
        $this->initializeForm();
    }

    protected function saveData(array $data): CatalogProductBrand
    {

        // Marca + SEO + UrlRewrite de forma atômica
        $catalogProductBrand = DB::transaction(function () use ($data) {

            $catalogProductBrand = CatalogProductBrandRepository::updateOrCreate(
                id: $data['brand_id'],
                values: [
                    'brand_name' => $data['brand_name'],
                    'page_title' => $data['page_title'],
                    'brand_key' => Str::slug($data['brand_name']),
                    'brand_url' => $data['brand_url'],
                    'content' => $data['content'],
                    'is_salable' => $data['is_salable'],
                ]
            );

            if ($catalogProductBrand) {

                // Disponibiliza o ID e o slug atuais para o SEO
                $this->data['brand_id'] = $catalogProductBrand->brand_id;
                $this->data['slug_key'] = $catalogProductBrand->brand_key;

                // Salva os dados do SEO
                $this->saveSeo();

                // Salva na tabela de UrlRewrite
                SysUrlRewriteRepository::saveUrlRewrite([
                    'request_path' => $catalogProductBrand->brand_key,
                    'target_path' => 'brand/' . $catalogProductBrand->brand_id,
                    'target_type' => 'brand',
                    'is_system' => 1,
                ]);

            }

            return $catalogProductBrand;

        });

        if ($catalogProductBrand) {

            // Mensagem conforme criação ou atualização
            $message = $catalogProductBrand->wasRecentlyCreated
                ? 'Marca criada com sucesso!'
                : 'Marca atualizada com sucesso';

            // Mensagem de sucesso ao salvar os dados
            Session::flash('success', $message);
        }

        return $catalogProductBrand;

    }

    protected function getFormSchema(): array
    {
        return [
            Hidden::make('brand_id'),

            Tabs::make('Tabs')->tabs([

                Tab::make('Geral')->schema([

                    TextInput::make('brand_name')
                        ->label('Nome da marca')
                        ->required(),

                    TextInput::make('brand_url')
                        ->label('URL da marca'),

                    Select::make('is_salable')
                        ->label('Permitir Página da Marca')
                        ->options([
                            1 => 'Sim',
                            0 => 'Não'
                        ])
                        ->required(),
                ]),

                Tab::make('Página')->schema([

                    TextInput::make('page_title')
                        ->label('Título da Página')
                        ->required(),

                    RichEditor::make('content')
                        ->label('Conteúdo')
                        ->required(),

                ]),
                Tab::make('SEO')->schema(
                    $this->seoTab()
                )
            ])
        ];
    }

}
