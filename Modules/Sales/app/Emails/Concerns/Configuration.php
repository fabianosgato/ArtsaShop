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
namespace Modules\Sales\Emails\Concerns;

trait Configuration
{

    /**
     * Retorna os e-mails de cópia (BCC) dos e-mails transacionais.
     * Configurado em config/mail.php (MAIL_SALES_BCC)
     * @return array
     */
    public function getEmails(): array
    {

        $bcc = config('mail.sales_bcc', []);

        return array_values(array_filter(
            is_array($bcc) ? $bcc : [$bcc]
        ));

    }

}
