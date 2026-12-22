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

use Livewire\Attributes\On;
use Livewire\Component;

class CategoriesPage extends Component
{

    public ?int $categoryId = null;
    public ?int $parentId = null;

    #[On('category-selected')]
    public function setCategory(int $categoryId): void
    {
        $this->categoryId = $categoryId;
        $this->parentId = null;
    }

    /**
     * Abre o formulário para inserir uma nova categoria.
     * Se houver categoria selecionada, a nova será filha dela.
     * @return void
     */
    public function newCategory(): void
    {
        $this->parentId = $this->categoryId;
        $this->categoryId = null;
    }

    public function render()
    {
        return view('catalog::wsdadm.livewire.categories.categories-page');
    }
}
