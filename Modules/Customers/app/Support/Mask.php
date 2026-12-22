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
namespace Modules\Customers\Support;

class Mask
{

    /**
     * Mascara o e-mail (ex.: cl***@exemplo.com)
     * @param string|null $email
     * @return string
     */
    public static function email(?string $email): string
    {

        if (empty($email) || !str_contains($email, '@')) {
            return (string) $email;
        }

        [$user, $domain] = explode('@', $email, 2);

        $visible = substr($user, 0, 2);

        return $visible . str_repeat('*', max(3, strlen($user) - 2)) . '@' . $domain;

    }

    /**
     * Mascara o documento (CPF/CNPJ), mantendo apenas os 2 últimos dígitos
     * @param string|null $document
     * @return string
     */
    public static function document(?string $document): string
    {

        $digits = preg_replace('/\D/', '', (string) $document);

        if ($digits === '') {
            return '-';
        }

        $last = substr($digits, -2);

        if (strlen($digits) === 11) {
            return "***.***.***-{$last}";
        }

        if (strlen($digits) === 14) {
            return "**.***.***/****-{$last}";
        }

        return str_repeat('*', max(0, strlen($digits) - 2)) . $last;

    }

}
