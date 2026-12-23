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
namespace Idea\Framework\View\Wsdadm\Concerns;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Idea\Framework\Repository\Seo\SeoMetaTagRepository;
use Idea\Framework\Repository\Seo\SeoPageImageRepository;
use Idea\Framework\Repository\Seo\SeoPageRepository;
use Idea\Framework\Seo\Analysis\SeoAnalyzerService;
use Illuminate\Support\Facades\Storage;

trait HasSeoForm
{

    protected ?int $seoPageId = null;

    /**
     * Deve ser sobrescrito no Form
     */
    abstract protected function seoObject(): string;

    abstract protected function seoObjectId(): ?string;

    protected function mountSeo(array $data): void
    {
        $this->applySeoDefaults($data);
        $this->resolveSeoPage();
    }

    protected function applySeoDefaults(array $data): void
    {
        $this->data = $data;

        $this->data['seo_page'] = array_replace(
            $this->seoPageDefaults(),
            $this->data['seo_page'] ?? []
        );
    }

    protected function seoPageDefaults(): array
    {

        return [
            'robot_index' => 'index',
            'robot_follow' => 'follow',
            'change_frequency' => 'monthly',
            'priority' => 0.5,
            'title_source' => 'manual',
            'description_source' => 'manual',
        ];

    }

    protected function resolveSeoPage(): void
    {
        if (!$this->seoObjectId()) {
            return;
        }

        // Valida se há pagina de SEO vinculada
        $seoPage = SeoPageRepository::findByObject(
            $this->seoObject(),
            $this->seoObjectId()
        );

        if (!$seoPage) {

            // Monta o formulário de Tags com os padroes definidos
            $seoMetaTags = SeoMetaTagRepository::getData()->get();
            foreach ($seoMetaTags as $seoMetaTag) {
                $this->data['seo_meta'][$seoMetaTag->seo_meta_tag_id] = $seoMetaTag->default_value;
            }

        } else {

            $this->seoPageId = $seoPage->seo_page_id;

            // Preenche seo_page
            // Última análise de SEO
            $this->data['seo_analysis'] = $seoPage->seo_analysis
                ? json_decode($seoPage->seo_analysis, true)
                : null;

            // Imagem OG salva (path relativo do disco)
            $ogImage = SeoPageImageRepository::findByPage($seoPage->seo_page_id, 'og');

            if ($ogImage) {
                $this->data['seo_image']['og'] = $this->relativeMediaPath($ogImage->src);
            }

            $this->data['seo_page'] = array_replace(
                $this->data['seo_page'] ?? [],
                [
                    'path' => $seoPage->path,
                    'canonical_url' => $seoPage->canonical_url,
                    'title' => $seoPage->title,
                    'title_source' => $seoPage->title_source,
                    'description' => $seoPage->description,
                    'description_source' => $seoPage->description_source,
                    'robot_index' => $seoPage->robot_index,
                    'robot_follow' => $seoPage->robot_follow,
                    'change_frequency' => $seoPage->change_frequency,
                    'priority' => $seoPage->priority,
                    'focus_keyword' => $seoPage->focus_keyword,
                    'tags' => $seoPage->tags,
                ]
            );

            // Valida se há meta-tags do SEO
            if (count($seoPage->metaTags()->get()) > 0) {

                // Preenche seo_meta
                foreach ($seoPage->metaTags()->get() as $meta) {

                    if (!$meta->content) {
                        $seoMetaTags = SeoMetaTagRepository::getData()->where(
                            column: 'seo_meta_tag_id',
                            operator: '=',
                            value: $meta->seo_meta_tag_id
                        )->first();

                        $this->data['seo_meta'][$meta->seo_meta_tag_id] = $seoMetaTags->default_value;
                    } else {
                        $this->data['seo_meta'][$meta->seo_meta_tag_id] = $meta->content;

                    }

                }

            } else {
                // Monta o formulário com os padroes
                $seoMetaTags = SeoMetaTagRepository::getData()->get();
                foreach ($seoMetaTags as $seoMetaTag) {
                    $this->data['seo_meta'][$seoMetaTag->seo_meta_tag_id] = $seoMetaTag->default_value;
                }

            }

        }

    }

    protected function seoTab(): array
    {

        // Coluna direita: prévias e análise
        $previews = [
            Fieldset::make('Prévia')
                ->schema([
                    Placeholder::make('seo_preview')
                        ->hiddenLabel()
                        ->content(fn(Get $get) => new \Illuminate\Support\HtmlString(view('idea-components::wsdadmin.pages.seo-preview', [
                            'title' => $get('seo_page.title'),
                            'url' => $get('seo_page.canonical_url') ?: url((string) ($get('seo_page.path') ?? '')),
                            'description' => $get('seo_page.description'),
                            'siteName' => config('app.name'),
                        ])->render())),

                    ...$this->buildSocialPreviews(),
                ])
                ->columns(1),
        ];

        // Resultado da última análise
        if (!empty($this->data['seo_analysis'])) {
            $previews[] = Fieldset::make('Análise de SEO')
                ->schema([
                    Placeholder::make('seo_analysis_result')
                        ->hiddenLabel()
                        ->content(view('idea-components::wsdadmin.pages.seo-analysis', [
                            'analysis' => $this->data['seo_analysis'],
                        ])),
                ])
                ->columns(1);
        }

        return [

            Grid::make(['default' => 1, 'lg' => 2])->schema([

                // Coluna esquerda: campos
                Group::make()
                    ->schema([
                        Fieldset::make('Informações Seo da Página')
                            ->schema(
                                components: $this->buildSeoPageFields()
                            )
                            ->columns(1),

                        Fieldset::make('Informações das Meta Tags da página')
                            ->schema(
                                components: $this->buildSeoMetaFields()
                            )
                            ->columns(1),
                    ])
                    ->columnSpan(1),

                // Coluna direita: prévias (acompanha a rolagem)
                Group::make()
                    ->schema($previews)
                    ->columnSpan(1)
                    ->extraAttributes([
                        'class' => 'lg:sticky lg:top-4 lg:self-start',
                    ]),

            ]),

        ];

    }

    protected function buildSeoPageFields(): array
    {
        return [

            TextInput::make('seo_page.title')
                ->label('Title (SEO)')
                ->maxLength(70)
                ->live(onBlur: true)
                ->hint(fn($state) => strlen((string) $state) . '/60 caracteres')
                ->helperText('Recomendado até 60 caracteres'),

            Select::make('seo_page.title_source')
                ->label('Origem do Title')
                ->options([
                    'manual' => 'Manual',
                    'object_name' => 'Nome do objeto',
                    'auto' => 'Automático',
                ])
                ->default('manual'),

            Textarea::make('seo_page.description')
                ->label('Description (SEO)')
                ->maxLength(180)
                ->rows(3)
                ->live(onBlur: true)
                ->hint(fn($state) => strlen((string) $state) . '/160 caracteres')
                ->helperText('Recomendado até 160 caracteres'),

            Select::make('seo_page.description_source')
                ->label('Origem da Description')
                ->options([
                    'manual' => 'Manual',
                    'object_description' => 'Descrição do objeto',
                    'auto' => 'Automático',
                ])
                ->default('manual'),

            TextInput::make('seo_page.path')
                ->label('Caminho (Slug)')
                ->disabled()
                ->dehydrated(),

            TextInput::make('seo_page.canonical_url')
                ->label('URL Canônica')
                ->url()
                ->live(onBlur: true)
                ->helperText('Deixe em branco para usar a URL padrão da página'),

            Toggle::make('seo_page.robot_index')
                ->label('Permitir que os mecanismos de busca mostrem esta página')
                ->helperText('Desligado = noindex')
                ->formatStateUsing(fn($state) => $state !== 'noindex')
                ->dehydrateStateUsing(fn($state) => $state ? 'index' : 'noindex')
                ->default(true),

            Toggle::make('seo_page.robot_follow')
                ->label('Permitir que os mecanismos de busca sigam os links desta página')
                ->helperText('Desligado = nofollow')
                ->formatStateUsing(fn($state) => $state !== 'nofollow')
                ->dehydrateStateUsing(fn($state) => $state ? 'follow' : 'nofollow')
                ->default(true),

            Select::make('seo_page.change_frequency')
                ->options([
                    'always' => 'Always',
                    'daily' => 'Daily',
                    'weekly' => 'Weekly',
                    'monthly' => 'Monthly',
                    'yearly' => 'Yearly',
                ])
                ->default('monthly'),

            TextInput::make('seo_page.priority')
                ->numeric()
                ->minValue(0)
                ->maxValue(1)
                ->step(0.1)
                ->default(0.5),

            TextInput::make('seo_page.focus_keyword')
                ->label('Focus Keyword'),

            Select::make('seo_page.schema')
                ->label('Schema (Dados estruturados)')
                ->helperText('Automático usa o tipo da página (produto, categoria, marca...)')
                ->options([
                    '' => 'Automático (pelo tipo da página)',
                    'website' => 'WebSite',
                    'page' => 'Página',
                    'product' => 'Produto',
                    'category' => 'Categoria',
                    'brand' => 'Marca',
                ])
                ->default(''),

            Textarea::make('seo_page.tags')
                ->label('Tags'),

            FileUpload::make('seo_image.og')
                ->label('Imagem OG (compartilhamento)')
                ->helperText('Usada nas prévias de compartilhamento (Facebook/Twitter/WhatsApp)')
                ->image()
                ->imageEditor()
                ->disk('public')
                ->directory('seo/og')
                ->visibility('public')
                ->maxSize(5120),

        ];
    }

    protected function buildSocialPreviews(): array
    {

        // Mapa: property/name da meta tag => campo do form (ex.: og:title => seo_meta.3)
        $metaFields = [];

        foreach (app(SeoMetaTagRepository::class)->getActiveForPage() as $tag) {
            $metaFields[$tag->property ?? $tag->name] = "seo_meta.{$tag->seo_meta_tag_id}";
        }

        // Valor da meta tag com fallback (nunca retorna array)
        $value = function (Get $get, string $property, ?string $fallback = null) use ($metaFields): ?string {

            $field = $metaFields[$property] ?? null;

            if (!$field) {
                return $fallback;
            }

            $state = $get($field);

            return (is_string($state) && $state !== '') ? $state : $fallback;
        };

        // Imagem OG enviada no form (path relativo -> URL)
        $ogImage = function (Get $get): ?string {

            $state = $get('seo_image.og');

            if (is_array($state)) {
                $state = reset($state) ?: null;
            }

            return is_string($state) && $state !== ''
                ? Storage::disk('public')->url($state)
                : null;
        };

        $url = function (Get $get): string {

            $canonical = $get('seo_page.canonical_url');

            if (is_string($canonical) && $canonical !== '') {
                return $canonical;
            }

            $path = $get('seo_page.path');

            return url(is_string($path) ? $path : '');
        };

        return [

            Placeholder::make('social_preview_facebook')
                ->hiddenLabel()
                ->content(fn(Get $get) => new \Illuminate\Support\HtmlString(view('idea-components::wsdadmin.pages.seo-social-preview', [
                    'network' => 'Facebook',
                    'title' => $value($get, 'og:title', $get('seo_page.title')),
                    'description' => $value($get, 'og:description', $get('seo_page.description')),
                    'image' => $ogImage($get) ?? $value($get, 'og:image'),
                    'url' => $url($get),
                ])->render())),

            Placeholder::make('social_preview_twitter')
                ->hiddenLabel()
                ->content(fn(Get $get) => new \Illuminate\Support\HtmlString(view('idea-components::wsdadmin.pages.seo-social-preview', [
                    'network' => 'Twitter',
                    'title' => $value($get, 'twitter:title', $value($get, 'og:title', $get('seo_page.title'))),
                    'description' => $value($get, 'twitter:description', $value($get, 'og:description', $get('seo_page.description'))),
                    'image' => $value($get, 'twitter:image', $value($get, 'og:image')),
                    'url' => $url($get),
                ])->render())),

        ];

    }

    protected function buildSeoMetaFields(): array
    {
        $fields = [];

        $metaTags = app(SeoMetaTagRepository::class)
            ->getActiveForPage();

        foreach ($metaTags as $tag) {

            if ($tag->status == 'active') {

                $name = "seo_meta.$tag->seo_meta_tag_id";

                $field = match ($tag->input_type) {
                    'text' => TextInput::make($name),
                    'number' => TextInput::make($name)->numeric(),
                    'url' => TextInput::make($name)->url(),
//                    'file' => FileUpload::make($name),
                    default => TextInput::make($name),
                };

                $fields[] = $field
                    ->live(onBlur: true)
                    ->label($tag->input_label ?? $tag->name ?? $tag->property)
                    ->helperText($tag->input_info)
                    ->placeholder($tag->input_placeholder)
                    ->default($tag->default_value);

            }

        }

        return $fields;

    }

    protected function saveSeo(): void
    {
        if (!$this->seoObjectId()) {
            return;
        }

        $seoPageData = $this->data['seo_page'] ?? [];
        $seoMetaData = $this->data['seo_meta'] ?? [];

        $seoPageData['object'] = $this->seoObject();
        $seoPageData['object_id'] = $this->seoObjectId();

        // path e canonical
        if (!empty($this->data['host'])) {
            $seoPageData['path'] = $this->data['host'];
            $seoPageData['canonical_url'] = "https://{$this->data['host']}/";

        } else {
            $seoPageData['path'] ??= $this->resolveSeoPath();
            $seoPageData['canonical_url'] ??= url($seoPageData['path']);

        }

        $seoPage = app(SeoPageRepository::class)
            ->saveOrUpdateByObject(
                $this->seoObject(),
                $this->seoObjectId(),
                $seoPageData
            );

        app(SeoPageRepository::class)
            ->syncMetaTags($seoPage->seo_page_id, $seoMetaData);

        // Imagem OG (seo_page_images)
        $this->saveOgImage($seoPage->seo_page_id);

        // Análise de SEO (score salvo na página)
        $analysis = app(SeoAnalyzerService::class)->analyze([
            'title' => $seoPageData['title'] ?? null,
            'description' => $seoPageData['description'] ?? null,
            'url' => $seoPageData['canonical_url'] ?? $seoPageData['path'] ?? null,
            'focus_keyword' => $seoPageData['focus_keyword'] ?? null,
            'content' => $this->data['content'] ?? $this->data['description'] ?? null,
            'no_index' => ($seoPageData['robot_index'] ?? 'index') === 'noindex',
            'has_image' => !empty($this->data['seo_image']['og']),
        ]);

        $seoPage->update([
            'seo_score' => $analysis['score'],
            'seo_analysis' => json_encode($analysis),
        ]);

        $this->data['seo_analysis'] = $analysis;

    }

    /**
     * Salva/remove a imagem OG da página
     * @param int $seoPageId
     * @return void
     */
    private function saveOgImage(int $seoPageId): void
    {

        $newPath = $this->data['seo_image']['og'] ?? null;

        if (is_array($newPath)) {
            $newPath = reset($newPath) ?: null;
        }

        $current = SeoPageImageRepository::findByPage($seoPageId, 'og');
        $currentPath = $current ? $this->relativeMediaPath($current->src) : null;

        if ($newPath === $currentPath) {
            return;
        }

        if (!empty($newPath)) {
            SeoPageImageRepository::saveForPage(
                seoPageId: $seoPageId,
                location: 'og',
                src: Storage::disk('public')->url($newPath)
            );
        } else {
            SeoPageImageRepository::deleteForPage($seoPageId, 'og');
        }

        // Remove o arquivo antigo do disco
        if (!empty($currentPath)) {
            Storage::disk('public')->delete($currentPath);
        }

    }

    /**
     * Converte a URL pública em path relativo do disco
     * @param string|null $url
     * @return string|null
     */
    private function relativeMediaPath(?string $url): ?string
    {

        if (empty($url)) {
            return null;
        }

        $base = Storage::disk('public')->url('');

        return str_starts_with($url, $base)
            ? ltrim(substr($url, strlen($base)), '/')
            : $url;
    }

    protected function resolveSeoPath(): string
    {
        return $this->data['slug_key']
            ?? throw new \RuntimeException('Slug não encontrado para SEO');
    }

}
