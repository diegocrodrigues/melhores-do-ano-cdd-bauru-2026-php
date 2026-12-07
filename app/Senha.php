<?php
declare(strict_types=1);

namespace Melhores;

/** Hash da senha do admin (bcrypt do PHP). O hash vai no .env como ADMIN_PASSWORD_HASH. */
final class Senha
{
    public static function hash(string $senha): string
    {
        return password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function confere(string $senha, string $hash): bool
    {
        return password_verify($senha, $hash);
    }
}
