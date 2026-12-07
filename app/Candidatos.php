<?php
declare(strict_types=1);

namespace Melhores;

/** A lista de membros fica cifrada no repositório (data/membros.enc.json) e só abre com a chave. */
final class Candidatos
{
    public const AAD = 'seed:membros';

    /** @param list<string> $opcoes @param array<string,string> $aliases */
    public function __construct(public readonly array $opcoes, public readonly array $aliases)
    {
    }

    public static function carregar(string $arquivo, Cifra $cifra): self
    {
        $c = json_decode($cifra->decifrar(trim((string) file_get_contents($arquivo)), self::AAD), true, 16, JSON_THROW_ON_ERROR);
        return new self(array_values($c['options']), $c['aliases'] ?? []);
    }

    /** @return array{opcoes:list<string>,aliases:object} */
    public function paraJson(): array
    {
        return ['opcoes' => $this->opcoes, 'aliases' => (object) $this->aliases];
    }
}
