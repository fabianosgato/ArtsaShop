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
namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Modules\Reports\Services\SalesReportService;

class Dashboard extends Controller
{

    public function __construct(
        protected SalesReportService $salesReportService
    )
    {
    }

    public function index()
    {
        return view('wsdadm.dashboard', $this->salesReportService->dashboard());
    }

    public function manual()
    {
        return view('wsdadm.manual');
    }

}
