<?php
declare(strict_types=1);

namespace Melhores;

final class Resposta
{
    /** @param array<string,string> $cabecalhos @param list<string> $cookies */
    public function __construct(
        public readonly int $status,
        public readonly string $corpo,
        public readonly array $cabecalhos = [],
        public readonly array $cookies = [],
    ) {
    }

    public static function json(int $status, mixed $dados, array $cookies = []): self
    {
        return new self($status, json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), ['Content-Type' => 'application/json; charset=utf-8'], $cookies);
    }

    public static function erro(int $status, string $mensagem, array $extra = []): self
    {
        return self::json($status, ['error' => $mensagem] + $extra);
    }
}
