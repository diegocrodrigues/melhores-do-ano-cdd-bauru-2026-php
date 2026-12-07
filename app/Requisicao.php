<?php
declare(strict_types=1);

namespace Melhores;

/** O que a API precisa saber de uma requisição HTTP (separado do PHP global pra poder testar). */
final class Requisicao
{
    public function __construct(
        public readonly string $metodo,
        public readonly string $caminho,
        public readonly string $corpo = '',
        public readonly string $cookie = '',
        public readonly string $ip = '0.0.0.0',
    ) {
    }

    public function cookieSid(): ?string
    {
        return preg_match('/(?:^|;\s*)' . Sessao::COOKIE . '=([^;]+)/', $this->cookie, $m) ? $m[1] : null;
    }
}
