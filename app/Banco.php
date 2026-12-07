<?php
declare(strict_types=1);

namespace Melhores;

use PDO;

final class Banco
{
    /** Abre o SQLite (arquivo, ou ":memory:" nos testes) e garante as tabelas. */
    public static function abrir(string $arquivo): PDO
    {
        if ($arquivo !== ':memory:' && !is_dir(dirname($arquivo))) mkdir(dirname($arquivo), 0750, true);
        $novo = $arquivo === ':memory:' || !is_file($arquivo);
        $db = new PDO('sqlite:' . $arquivo, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $db->exec('PRAGMA busy_timeout = 5000');
        $db->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS votos (
              id        TEXT PRIMARY KEY,
              criado_em TEXT NOT NULL,
              eleitor   TEXT NOT NULL UNIQUE, -- impressão digital do WhatsApp (1 voto por número)
              dados     TEXT NOT NULL         -- nome, WhatsApp e escolhas, cifrados (AES-256-GCM)
            );
            CREATE TABLE IF NOT EXISTS limites (
              chave  TEXT PRIMARY KEY,
              inicio INTEGER NOT NULL,
              n      INTEGER NOT NULL
            );
            SQL);
        if ($novo && $arquivo !== ':memory:') chmod($arquivo, 0600);
        return $db;
    }
}
