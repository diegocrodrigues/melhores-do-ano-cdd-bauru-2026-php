<?php
declare(strict_types=1);

namespace Melhores;

use PDO;
use PDOException;

final class VotoDuplicado extends \RuntimeException
{
}

/** Guarda e lê os votos. Tudo que identifica alguém ou revela escolhas vai cifrado. */
final class Votos
{
    public function __construct(private readonly PDO $db, private readonly Cifra $cifra)
    {
    }

    /** @param array{nome:string,whatsapp:string,respostas:array<string,string>} $voto */
    public function salvar(array $voto): void
    {
        $id = self::uuid();
        $dados = $this->cifra->cifrar(json_encode($voto, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), "votos.$id");
        $criado = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.v\Z');
        try {
            $this->db->prepare('INSERT INTO votos (id, criado_em, eleitor, dados) VALUES (?, ?, ?, ?)')
                ->execute([$id, $criado, $this->cifra->impressao(Telefone::apenasDigitos($voto['whatsapp'])), $dados]);
        } catch (PDOException $e) {
            if (stripos($e->getMessage(), 'UNIQUE') !== false) throw new VotoDuplicado();
            throw $e;
        }
    }

    /** @return list<array{id:string,criadoEm:string,nome:string,whatsapp:string,respostas:array<string,string>}> */
    public function listar(): array
    {
        $saida = [];
        foreach ($this->db->query('SELECT id, criado_em, dados FROM votos ORDER BY criado_em') as $l) {
            $v = json_decode($this->cifra->decifrar($l['dados'], 'votos.' . $l['id']), true, 8, JSON_THROW_ON_ERROR);
            $saida[] = ['id' => $l['id'], 'criadoEm' => $l['criado_em'], 'nome' => $v['nome'], 'whatsapp' => $v['whatsapp'], 'respostas' => $v['respostas']];
        }
        return $saida;
    }

    private static function uuid(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }
}
