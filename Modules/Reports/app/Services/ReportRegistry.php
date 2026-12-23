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
namespace Modules\Reports\Services;

use Modules\Reports\Contracts\ReportInterface;

class ReportRegistry
{

    /**
     * Relatórios registrados
     * @var array<string, ReportInterface>
     */
    protected array $reports = [];

    /**
     * Registra um relatório
     * @param \Modules\Reports\Contracts\ReportInterface $report
     * @return $this
     */
    public function register(ReportInterface $report): static
    {
        $this->reports[$report->code()] = $report;

        return $this;
    }

    /**
     * Retorna todos os relatórios
     * @return array<string, ReportInterface>
     */
    public function all(): array
    {
        return $this->reports;
    }

    /**
     * Opções para select (code => title)
     * @return array
     */
    public function options(): array
    {
        return array_map(
            fn(ReportInterface $report) => $report->title(),
            $this->reports
        );
    }

    /**
     * Retorna um relatório pelo código
     * @param string $code
     * @return \Modules\Reports\Contracts\ReportInterface|null
     */
    public function get(string $code): ?ReportInterface
    {
        return $this->reports[$code] ?? null;
    }

}
