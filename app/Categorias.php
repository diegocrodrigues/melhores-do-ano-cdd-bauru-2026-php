<?php
declare(strict_types=1);

namespace Melhores;

/** Categorias da votação, lidas de shared/categorias.json (o mesmo arquivo que o front usa). */
final class Categorias
{
    /** @return list<array{id:string,titulo:string,descricao:string}> */
    public static function todas(?string $arquivo = null): array
    {
        $arquivo ??= RAIZ . '/shared/categorias.json';
        return json_decode((string) file_get_contents($arquivo), true, 8, JSON_THROW_ON_ERROR);
    }
}
