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
namespace Modules\Customers\Services;

use App\Models\CustomerAccessLog;
use Illuminate\Support\Facades\Auth;

class CustomerAuditService
{

    /**
     * Registra o acesso aos dados de um cliente (LGPD)
     * @param int $customerId
     * @param string $action view|export|anonymize
     * @return void
     */
    public function log(int $customerId, string $action): void
    {

        CustomerAccessLog::query()->create([
            'user_id' => (int) Auth::guard('web')->id(),
            'customer_id' => $customerId,
            'action' => $action,
            'ip' => request()->ip(),
        ]);

    }

}
