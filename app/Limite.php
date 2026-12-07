<?php
declare(strict_types=1);

namespace Melhores;

use PDO;

/** Limite de requisições por IP em janela fixa, guardado no SQLite (sobrevive a reinício, ao contrário da versão em memória). */
final class Limite
{
    public function __construct(private readonly PDO $db)
    {
    }

    /** Conta a tentativa e diz se ainda está dentro do limite. */
    public function permitir(string $escopo, string $ip, int $janelaS, int $max, ?int $agora = null): bool
    {
        $agora ??= time();
        $chave = $escopo . '|' . hash('sha256', $ip);
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $q = $this->db->prepare('SELECT inicio, n FROM limites WHERE chave = ?');
            $q->execute([$chave]);
            $l = $q->fetch();
            if (!$l || $agora - (int) $l['inicio'] >= $janelaS) {
                $this->db->prepare('INSERT OR REPLACE INTO limites (chave, inicio, n) VALUES (?, ?, 1)')->execute([$chave, $agora]);
                $n = 1;
            } else {
                $n = (int) $l['n'] + 1;
                $this->db->prepare('UPDATE limites SET n = ? WHERE chave = ?')->execute([$n, $chave]);
            }
            if (random_int(1, 50) === 1) $this->db->prepare('DELETE FROM limites WHERE inicio < ?')->execute([$agora - 3600]);
            $this->db->exec('COMMIT');
        } catch (\Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
        return $n <= $max;
    }
}
