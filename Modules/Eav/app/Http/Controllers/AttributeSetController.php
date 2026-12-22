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
namespace Modules\Eav\Http\Controllers;

use App\Models\EavAttributesSet;
use Idea\Framework\Admin\AdminController;
use Idea\Framework\Repository\Eav\EavAttributeSetRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class AttributeSetController extends AdminController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('wsdadm.partials.grids', ['componentName' => 'eav::grids.eav-attributes-set-grid']);
    }

    /**
     * Metodo usado para buscar os Grupos de Atributos externamente
     * @param Request $request
     * @return array
     */
    public function ajax(Request $request): array
    {

        $resultSet = [];

        $query = EavAttributesSet::query();

        $query->addSelect([
            'eav_attributes_set.attribute_set_id',
            'eav_attributes_set.attribute_set_key',
            'eav_attributes_set.attribute_set_name'
        ]);

        $query->join(
            table:'eav_entity_attribute',
            first: 'eav_entity_attribute.attribute_set_id',
            operator: '=',
            second: 'eav_attributes_set.attribute_set_id'
        );

        $query->when(
            $request->search,
            fn (Builder $query) => $query
                ->where('attribute_set_name', 'like', "%{$request->search}%")
        );

        $attributeSets = $query->groupBy('eav_attributes_set.attribute_set_id')
            ->orderBy('attribute_set_name')
            ->get()
            ->toArray();

        foreach ($attributeSets as $idx => $attributeSetName){
            $resultSet[$attributeSetName['entity_id']] = "{$attributeSetName['attribute_set_name']}";
        }

        return $resultSet;

    }

    /**
     * Show the form for creating a new resource.
     */
    public function insert()
    {

        // Retorna a View
        return view('wsdadm.partials.forms', [
            'componentName' => 'eav::form.eav-attribute-set-form',
            'data' => []
        ]);

    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {

        $eavAttributeSet = EavAttributeSetRepository::getAttributeSet($id);

        if ($eavAttributeSet) {

            // Retorna a View
            return view('wsdadm.partials.forms', [
                'componentName' => 'eav::form.eav-attribute-set-form',
                'data' => $eavAttributeSet
            ]);
        }

    }

    /**
     * Show the form for editing the specified resource.
     */
    public function delete($id)
    {
        // Exclusão movida para o grid do WsdAdmin (ação Livewire com confirmação)
        return redirect()->route('wsdadm.eav.attributeset');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function save(Request $request): RedirectResponse
    {

        // Retorna os dados do POST
        $postData = $request->post();

        // O token CSRF já é validado pelo middleware
        unset($postData['_token']);

        if (empty($postData['attribute_set_id'])) {

            Session::flash('error', 'Grupo de Atributos não informado!');

            return redirect()->route('wsdadm.eav.attributeset');
        }

        try {

            // Atualiza o grupo de atributos
            EavAttributeSetRepository::updateAttributeSet(
                id: (int) $postData['attribute_set_id'],
                attributes: $postData
            );

            Session::flash('success', 'Grupo de Atributos Atualizado com Sucesso!');

        } catch (\Throwable $e) {

            Session::flash('error', 'Erro ao atualizar o Grupo de Atributos: ' . $e->getMessage());

        }

        // Redireciona para o grid
        return redirect()->route('wsdadm.eav.attributeset');

    }

    public function attributes($id)
    {
        // A listagem de atributos do grupo fica na rota própria
        return redirect()->route('wsdadm.eav.attribute', [
            'attributeSetId' => $id,
        ]);
    }

}
