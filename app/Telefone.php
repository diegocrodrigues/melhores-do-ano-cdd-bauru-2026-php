<?php
declare(strict_types=1);

namespace Melhores;

/** Mesmas regras do shared/telefone.ts (usado no front). */
final class Telefone
{
    private const DDDS = '11 12 13 14 15 16 17 18 19 21 22 24 27 28 31 32 33 34 35 37 38 41 42 43 44 45 46 47 48 49 '
        . '51 53 54 55 61 62 63 64 65 66 67 68 69 71 73 74 75 77 79 81 82 83 84 85 86 87 88 89 '
        . '91 92 93 94 95 96 97 98 99';

    public static function apenasDigitos(string $s): string
    {
        return preg_replace('/\D/', '', $s) ?? '';
    }

    public static function formatar(string $raw): string
    {
        $d = self::apenasDigitos($raw);
        if (strlen($d) > 11 && str_starts_with($d, '55')) $d = substr($d, 2);
        $d = substr($d, 0, 11);
        $n = strlen($d);
        if ($n === 0) return '';
        if ($n <= 2) return '(' . $d;
        if ($n <= 6) return '(' . substr($d, 0, 2) . ') ' . substr($d, 2);
        if ($n <= 10) return '(' . substr($d, 0, 2) . ') ' . substr($d, 2, 4) . '-' . substr($d, 6);
        return '(' . substr($d, 0, 2) . ') ' . substr($d, 2, 5) . '-' . substr($d, 7);
    }

    /** Devolve o telefone formatado, ou null se não for um número brasileiro válido. */
    public static function validar(string $raw): ?string
    {
        $d = self::apenasDigitos($raw);
        if (strlen($d) > 11 && str_starts_with($d, '55')) $d = substr($d, 2);
        $n = strlen($d);
        if ($n < 10 || $n > 11 || !in_array(substr($d, 0, 2), explode(' ', self::DDDS), true) || ($n === 11 && $d[2] !== '9')) return null;
        return self::formatar($d);
    }
}
