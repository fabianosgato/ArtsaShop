<?php

namespace App\Support;

class Documents
{
    /**
     * Remove a máscara do documento
     * @param string|null $value
     * @return string
     */
    public static function digits(?string $value): string
    {
        return preg_replace('/\D/', '', (string) $value);
    }

    /**
     * Valida um CPF (dígitos verificadores)
     * @param string|null $cpf
     * @return bool
     */
    public static function isValidCpf(?string $cpf): bool
    {
        $cpf = self::digits($cpf);

        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {

            $sum = 0;

            for ($i = 0; $i < $t; $i++) {
                $sum += (int) $cpf[$i] * (($t + 1) - $i);
            }

            $digit = ((10 * $sum) % 11) % 10;

            if ((int) $cpf[$t] !== $digit) {
                return false;
            }
        }

        return true;
    }

    /**
     * Valida um CNPJ (dígitos verificadores)
     * @param string|null $cnpj
     * @return bool
     */
    public static function isValidCnpj(?string $cnpj): bool
    {
        $cnpj = self::digits($cnpj);

        if (strlen($cnpj) !== 14 || preg_match('/^(\d)\1{13}$/', $cnpj)) {
            return false;
        }

        $weights = [
            [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
            [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
        ];

        foreach ($weights as $position => $weight) {

            $sum = 0;

            foreach ($weight as $i => $w) {
                $sum += (int) $cnpj[$i] * $w;
            }

            $digit = $sum % 11 < 2 ? 0 : 11 - ($sum % 11);

            if ((int) $cnpj[12 + $position] !== $digit) {
                return false;
            }
        }

        return true;
    }

    /**
     * Valida CPF ou CNPJ pelo tamanho
     * @param string|null $value
     * @return bool
     */
    public static function isValidCpfOrCnpj(?string $value): bool
    {
        return strlen(self::digits($value)) === 14
            ? self::isValidCnpj($value)
            : self::isValidCpf($value);
    }
}
