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
namespace Modules\Catalog\Livewire\Categories;

use App\Models\CatalogCategoryEntity;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Tabs;
use Idea\Framework\Repository\Catalog\Category\CatalogCategoryRepository;
use Idea\Framework\View\Wsdadm\Components\FormComponent;
use Idea\Framework\View\Wsdadm\Concerns\HasSeoForm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Services\Backend\CatalogCategoryBackendService;

class CategoriesForm extends FormComponent
{

    use HasSeoForm;

    public ?int $categoryId = null;
    public ?array $data = [];
    public string $title = 'Categorias de Produtos';
    public string $description = 'Inserir uma nova Categoria';

    protected function seoObject(): string
    {
        return 'category';
    }

    protected function seoObjectId(): ?string
    {
        return $this->data['entity_id'] ?? null;
    }

    public function mount(array $data = [], array $params = []): void
    {
        $this->data = $data;
        $this->params = $params;

        if (! empty($this->params['categoryId'])) {

            // Edição: carrega a categoria (inclui o SEO)
            $this->loadCategory((int) $this->params['categoryId']);

        } else {

            // Nova categoria: pode ser filha da categoria selecionada na árvore
            if (! empty($this->params['parentId'])) {
                $this->data['parent_id'] = (int) $this->params['parentId'];
            }

            // Carrega os dados do SEO (defaults para nova categoria)
            $this->mountSeo($this->data);
        }

        $this->initializeForm();
    }

    public function loadCategory(int $categoryId): void
    {

        $catalogCategory = CatalogCategoryRepository::getCategoryById($categoryId);

        // Categoria inexistente
        if (!$catalogCategory) {
            Notification::make()
                ->danger()
                ->title('Categoria inexistente')
                ->body("Categoria não encontrada com o ID $categoryId.")
                ->send();

            return;
        }

        $this->categoryId = $categoryId;

        $this->data = $catalogCategory->toArray();

        $this->mountSeo($this->data);

        $this->form->fill($this->data);
    }

    public function render(): \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
    {
        return view('catalog::wsdadm.livewire.categories.categories-form');
    }

    /**
     * Ações do form: salvar (+ excluir quando editando)
     * @return array
     */
    protected function getFormActions(): array
    {

        $actions = parent::getFormActions();

        if ($this->isEditing()) {
            $actions[] = Action::make('delete')
                ->label('Excluir')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Exclusão da Categoria')
                ->modalDescription('A categoria e suas subcategorias serão excluídas. Os produtos não são excluídos, apenas desvinculados. Deseja continuar?')
                ->action('deleteCategory');
        }

        return $actions;

    }

    /**
     * Exclui a categoria atual (e subcategorias)
     * @return void
     */
    public function deleteCategory(): void
    {

        if (empty($this->data['entity_id'])) {
            return;
        }

        try {

            $totals = app(CatalogCategoryBackendService::class)
                ->delete((int) $this->data['entity_id']);

            Notification::make()
                ->success()
                ->title('Categoria excluída')
                ->body("Categorias excluídas: {$totals['categories']} | Produtos desvinculados: {$totals['products']}")
                ->send();

        } catch (\Throwable $e) {

            Notification::make()
                ->danger()
                ->title('Não foi possível excluir a Categoria')
                ->body($e->getMessage())
                ->send();

            return;

        }

        $this->redirect(route('wsdadm.categories'));

    }

    protected function saveData(array $data): ?Model
    {

        try {

            return DB::transaction(function () use ($data) {

                $service = app(CatalogCategoryBackendService::class);

                if (!empty($data['entity_id'])) {

                    // Atualiza a categoria e a subárvore
                    $catalogCategory = $service->update([
                        'entity_id' => (int) $data['entity_id'],
                        'category' => $data['category'],
                    ]);

                    $message = 'A Categoria foi atualizada com sucesso';

                } else {

                    // Cria a categoria (filha do pai escolhido ou raiz)
                    $catalogCategory = $service->create([
                        'category' => $data['category'],
                        'parent_id' => $data['parent_id'] ?? 0,
                    ]);

                    $message = 'A Categoria foi inserida com sucesso';

                }

                // SEO usa o slug atualizado pelo service
                $this->data['entity_id'] = $catalogCategory->entity_id;
                $this->data['slug_key'] = $catalogCategory->slug_key;
                $this->data['seo_page']['path'] = $catalogCategory->slug_key;
                $this->data['seo_page']['canonical_url'] = url($catalogCategory->slug_key);
                $this->saveSeo();

                Notification::make()
                    ->title('Categoria salva com sucesso')
                    ->body($message)
                    ->success()
                    ->send();

                // Em criação: a árvore e o form passam a apontar para a nova categoria
                if (empty($data['entity_id'])) {
                    $this->dispatch('category-selected', categoryId: $catalogCategory->entity_id);
                }

                return $catalogCategory;

            });

        } catch (\Throwable $e) {

            Notification::make()
                ->danger()
                ->title('Erro ao salvar a Categoria')
                ->body($e->getMessage())
                ->send();

            return null;

        }

    }

    protected function getFormSchema(): array
    {

        // Categorias para o seletor de pai (árvore achatada)
        $categoryOptions = $this->categoryOptions(
            CatalogCategoryRepository::getTree()
        );

        return [

            Tabs::make('Tabs')->tabs([

                Tabs\Tab::make('Informações da Categoria')->schema([
                    Hidden::make('entity_id'),
                    Select::make('parent_id')
                        ->label('Categoria Pai')
                        ->options($categoryOptions)
                        ->placeholder('Raiz (sem categoria pai)')
                        ->searchable()
                        ->visible(fn() => ! $this->isEditing()),
                    TextInput::make('category')
                        ->label('Título da Categoria')
                        ->helperText("O nome da categoria que será mostrado nas páginas do frontend")
                        ->required(),
                    TextInput::make('slug_key')
                        ->label('Slug')
                        ->readOnly()
                        ->helperText('Gerado automaticamente a partir do nome e da categoria pai'),


                ]),
                Tabs\Tab::make('Seo')->schema(
                    // Informações de SEO
                    $this->seoTab()
                )
            ])
        ];
    }

    /**
     * Achata a árvore de categorias em opções (id => nome indentado)
     * @param array $tree
     * @param int $level
     * @return array
     */
    private function categoryOptions(array $tree, int $level = 0): array
    {

        $options = [];

        foreach ($tree as $node) {

            $options[$node['id']] = str_repeat('— ', $level) . $node['name'];

            if (!empty($node['children'])) {
                $options += $this->categoryOptions($node['children'], $level + 1);
            }

        }

        return $options;

    }

    protected function getModel(): string
    {
        return CatalogCategoryEntity::class;
    }
}
