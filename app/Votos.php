<?php
declare(strict_types=1);

namespace Melhores;

use PDO;
use PDOException;

/** Já existe voto registrado (nome ou WhatsApp repetido). */
class VotoDuplicado extends \RuntimeException
{
}

/** Essa pessoa (nome da lista) já votou. */
final class NomeJaVotou extends VotoDuplicado
{
}

/** O WhatsApp já foi usado por outro voto. Como o nome ainda não votou, é número de outra pessoa. */
final class WhatsappJaUsado extends VotoDuplicado
{
}

/** Guarda e lê os votos. Tudo que identifica alguém ou revela escolhas vai cifrado. */
final class Votos
{
    public function __construct(private readonly PDO $db, private readonly Cifra $cifra)
    {
    }

    /** O nome (como está na lista de membros) já tem voto registrado? */
    public function nomeJaVotou(string $nome): bool
    {
        foreach ($this->db->query('SELECT id, dados FROM votos') as $l) {
            $v = json_decode($this->cifra->decifrar($l['dados'], 'votos.' . $l['id']), true, 8, JSON_THROW_ON_ERROR);
            if (($v['nome'] ?? null) === $nome) return true;
        }
        return false;
    }

    /** Esse WhatsApp (já normalizado) já foi usado em algum voto? */
    public function whatsappJaUsado(string $whatsapp): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM votos WHERE eleitor = ?');
        $st->execute([$this->impressaoWhatsapp($whatsapp)]);
        return $st->fetchColumn() !== false;
    }

    /**
     * Grava o voto. A conferência de nome e a gravação rodam na mesma transação, então dois envios
     * ao mesmo tempo não passam os dois. O UNIQUE do WhatsApp continua como última barreira.
     *
     * @param array{nome:string,whatsapp:string,respostas:array<string,string>} $voto
     * @throws NomeJaVotou
     * @throws WhatsappJaUsado
     */
    public function salvar(array $voto): void
    {
        $id = self::uuid();
        $dados = $this->cifra->cifrar(json_encode($voto, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), "votos.$id");
        $criado = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.v\Z');
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            if ($this->nomeJaVotou($voto['nome'])) throw new NomeJaVotou();
            if ($this->whatsappJaUsado($voto['whatsapp'])) throw new WhatsappJaUsado();
            $this->db->prepare('INSERT INTO votos (id, criado_em, eleitor, dados) VALUES (?, ?, ?, ?)')
                ->execute([$id, $criado, $this->impressaoWhatsapp($voto['whatsapp']), $dados]);
            $this->db->exec('COMMIT');
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->exec('ROLLBACK');
            if ($e instanceof PDOException && stripos($e->getMessage(), 'UNIQUE') !== false) throw new WhatsappJaUsado();
            throw $e;
        }
    }

    private function impressaoWhatsapp(string $whatsapp): string
    {
        return $this->cifra->impressao(Telefone::apenasDigitos($whatsapp));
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
