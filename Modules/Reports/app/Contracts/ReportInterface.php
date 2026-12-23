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
namespace Modules\Reports\Contracts;

interface ReportInterface
{

    /**
     * Código único do relatório
     * @return string
     */
    public function code(): string;

    /**
     * Título do relatório
     * @return string
     */
    public function title(): string;

    /**
     * Descrição curta
     * @return string
     */
    public function description(): string;

    /**
     * Filtros do relatório: [['name' => 'start_date', 'label' => 'Data inicial', 'type' => 'date', 'default' => null], ...]
     * @return array
     */
    public function filters(): array;

    /**
     * Colunas do resultado: ['chave' => 'Rótulo', ...]
     * @return array
     */
    public function columns(): array;

    /**
     * Retorna as linhas do relatório
     * @param array $filters
     * @return array
     */
    public function data(array $filters): array;

}
