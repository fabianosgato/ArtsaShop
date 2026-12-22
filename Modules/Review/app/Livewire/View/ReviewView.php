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
namespace Modules\Review\Livewire\View;

use App\Models\CatalogProduct;
use App\Models\CatalogProductBrand;
use App\Models\CustomerEntity;
use App\Models\ReviewEntity;
use Livewire\Component;

class ReviewView extends Component
{

    public array $data = [];
    public array $params = [];

    /**
     * Recebe os dados da avaliação da página do admin
     * @param array $data
     * @param array $params
     * @return void
     */
    public function mount(array $data = [], array $params = []): void
    {
        $this->data = $data;
        $this->params = $params;
    }

    public function render()
    {

        $entity = ReviewEntity::query()->find($this->data['entity_id'] ?? null);

        // Nome do produto/marca avaliado
        $entityName = match ($entity?->entity_code) {
            'product' => CatalogProduct::withoutGlobalScope('store')
                ->find($this->data['entity_pk_value'] ?? null)?->name,
            'brand' => CatalogProductBrand::query()
                ->find($this->data['entity_pk_value'] ?? null)?->brand_name,
            default => null,
        };

        return view('review::wsdadm.view.review-view', [
            'review' => $this->data,
            'entityCode' => $entity?->entity_code,
            'entityName' => $entityName,
            'customer' => CustomerEntity::query()->find($this->data['customer_id'] ?? null),
        ]);

    }

}
