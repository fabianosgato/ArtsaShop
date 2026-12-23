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
namespace Modules\Reports\Livewire;

use Livewire\Component;
use Modules\Reports\Services\ReportRegistry;

class ReportPage extends Component
{

    /**
     * Relatório selecionado
     * @var string
     */
    public string $reportCode = 'sales_by_period';

    /**
     * Valores dos filtros
     * @var array
     */
    public array $filters = [];

    /**
     * Linhas do resultado
     * @var array
     */
    public array $rows = [];

    public function mount(): void
    {
        $this->resetFilters();
        $this->generate();
    }

    /**
     * Troca de relatório: reaplica filtros padrão e gera
     * @return void
     */
    public function updatedReportCode(): void
    {
        $this->resetFilters();
        $this->generate();
    }

    /**
     * Gera o relatório selecionado
     * @return void
     */
    public function generate(): void
    {
        $report = app(ReportRegistry::class)->get($this->reportCode);

        $this->rows = $report ? $report->data($this->filters) : [];
    }

    /**
     * Aplica os filtros padrão do relatório
     * @return void
     */
    private function resetFilters(): void
    {
        $report = app(ReportRegistry::class)->get($this->reportCode);

        $this->filters = [];

        foreach ($report?->filters() ?? [] as $filter) {
            $this->filters[$filter['name']] = $filter['default'] ?? null;
        }
    }

    public function render()
    {
        $report = app(ReportRegistry::class)->get($this->reportCode);

        return view('reports::wsdadm.report-page-content', [
            'reports' => app(ReportRegistry::class)->options(),
            'report' => $report,
            'columns' => $report?->columns() ?? [],
        ]);
    }

}
