<?php
declare(strict_types=1);

namespace Melhores;

use PDO;

/** Rotas /api/*. Recebe uma Requisicao e devolve uma Resposta, sem tocar em globais do PHP. */
final class Api
{
    private const MAX_CORPO = 20 * 1024;
    public const MSG_NOME_JA_VOTOU = 'Essa pessoa já votou... Se for um engano, chama o Dieguito.';
    public const MSG_WHATSAPP_ERRADO = 'Esse número já votou... se for engano, chama o Dieguito';

    /** @param list<array{id:string,titulo:string,descricao:string}> $categorias */
    public function __construct(
        private readonly Config $config,
        private readonly PDO $db,
        private readonly Votos $votos,
        private readonly Candidatos $candidatos,
        private readonly array $categorias,
        private readonly Sessao $sessao,
    ) {
    }

    public function tratar(Requisicao $q): Resposta
    {
        $r = $this->rotear($q);
        return new Resposta($r->status, $r->corpo, $r->cabecalhos + ['Cache-Control' => 'no-store'], $r->cookies);
    }

    private function rotear(Requisicao $q): Resposta
    {
        $limite = new Limite($this->db);
        if (!$limite->permitir('api', $q->ip, 60, 300)) return Resposta::erro(429, 'Muitas requisições. Aguarda um pouco.');
        if (strlen($q->corpo) > self::MAX_CORPO) return Resposta::erro(413, 'Requisição inválida.');

        $rota = $q->metodo . ' ' . rtrim($q->caminho, '/');
        switch ($rota) {
            case 'GET /api/health':
                return Resposta::json(200, ['ok' => true]);
            case 'GET /api/candidatos':
                return Resposta::json(200, $this->candidatos->paraJson());
            case 'POST /api/votos':
                if (!$limite->permitir('votos', $q->ip, 60, 20)) return Resposta::erro(429, 'Muitas tentativas. Aguarda um pouco.');
                return $this->votar($q);
            case 'POST /api/votos/verificar':
                if (!$limite->permitir('verificar', $q->ip, 60, 60)) return Resposta::erro(429, 'Muitas tentativas. Aguarda um pouco.');
                return $this->verificar($q);
            case 'POST /api/admin/login':
                if (!$limite->permitir('login', $q->ip, 600, 8)) return Resposta::erro(429, 'Muitas tentativas. Aguarda um pouco e tenta de novo.');
                return $this->entrar($q);
            case 'POST /api/admin/logout':
                return Resposta::json(200, ['ok' => true], [$this->sessao->cookie('', 0)]);
            case 'GET /api/admin/sessao':
                return $this->sessao->valida($q->cookieSid()) ? Resposta::json(200, ['ok' => true]) : Resposta::erro(401, 'Faça login.');
            case 'GET /api/admin/resultados':
                if (!$this->sessao->valida($q->cookieSid())) return Resposta::erro(401, 'Faça login.');
                $todos = $this->votos->listar();
                return Resposta::json(200, [
                    'totalVotos' => count($todos),
                    'participacao' => Resultados::participacao($this->candidatos->opcoes, $todos),
                    'categorias' => Resultados::apurar($todos, $this->categorias),
                ]);
            case 'GET /api/admin/exportar':
                if (!$this->sessao->valida($q->cookieSid())) return Resposta::erro(401, 'Faça login.');
                $todos = $this->votos->listar();
                $arquivo = Exportar::planilha($todos, Resultados::apurar($todos, $this->categorias), $this->categorias);
                return new Resposta(200, $arquivo, [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'Content-Disposition' => 'attachment; filename="melhores-do-ano.xlsx"',
                ]);
        }
        return Resposta::erro(404, 'Rota não encontrada.');
    }

    private function votar(Requisicao $q): Resposta
    {
        $b = json_decode($q->corpo, true);
        if (!is_array($b) || !is_string($b['nome'] ?? null) || !is_string($b['whatsapp'] ?? null) || !is_array($b['respostas'] ?? null)
            || strlen($b['nome']) > 200 || strlen($b['whatsapp']) > 30) {
            return Resposta::erro(400, 'Dados inválidos.');
        }
        foreach ($b['respostas'] as $k => $v) {
            if (!is_string($v) || strlen($v) > 200 || strlen((string) $k) > 40) return Resposta::erro(400, 'Dados inválidos.');
        }
        $r = $this->conferir($b['nome'], $b['whatsapp'], $b['respostas']);
        if (isset($r['campos'])) return Resposta::erro(422, 'Confere as respostas.', ['campos' => (object) $r['campos']]);
        try {
            $this->votos->salvar($r['voto']);
        } catch (NomeJaVotou) {
            return Resposta::erro(409, self::MSG_NOME_JA_VOTOU, ['campos' => (object) ['nome' => self::MSG_NOME_JA_VOTOU]]);
        } catch (WhatsappJaUsado) {
            return Resposta::erro(409, self::MSG_WHATSAPP_ERRADO, ['campos' => (object) ['whatsapp' => self::MSG_WHATSAPP_ERRADO]]);
        }
        return Resposta::json(201, ['ok' => true]);
    }

    /**
     * Confere antes do fim do formulário, pra não deixar a pessoa votar em tudo pra só então barrar.
     * Primeiro o nome (já votou?). Com o WhatsApp junto, confere o formato e se o número é de outro voto.
     */
    private function verificar(Requisicao $q): Resposta
    {
        $b = json_decode($q->corpo, true);
        if (!is_array($b) || !is_string($b['nome'] ?? null) || strlen($b['nome']) > 200
            || (isset($b['whatsapp']) && (!is_string($b['whatsapp']) || strlen($b['whatsapp']) > 30))) {
            return Resposta::erro(400, 'Dados inválidos.');
        }
        $nome = trim($b['nome']);
        if (!in_array($nome, $this->candidatos->opcoes, true)) return Resposta::erro(422, 'Confere as respostas.', ['campos' => (object) ['nome' => 'Escolhe o seu nome na lista']]);
        if ($this->votos->nomeJaVotou($nome)) return Resposta::erro(409, self::MSG_NOME_JA_VOTOU, ['campos' => (object) ['nome' => self::MSG_NOME_JA_VOTOU]]);
        if (isset($b['whatsapp'])) {
            $tel = Telefone::validar($b['whatsapp']);
            if ($tel === null) return Resposta::erro(422, 'Confere as respostas.', ['campos' => (object) ['whatsapp' => 'Confere o telefone: DDD + número, tipo (14) 99999-9999']]);
            if ($this->votos->whatsappJaUsado($tel)) return Resposta::erro(409, self::MSG_WHATSAPP_ERRADO, ['campos' => (object) ['whatsapp' => self::MSG_WHATSAPP_ERRADO]]);
        }
        return Resposta::json(200, ['ok' => true]);
    }

    /**
     * Confere o voto contra a lista de candidatos. Devolve o voto limpo ou os erros por pergunta.
     *
     * @param array<string,string> $respostas
     * @return array{voto?:array{nome:string,whatsapp:string,respostas:array<string,string>},campos?:array<string,string>}
     */
    public function conferir(string $nome, string $whatsapp, array $respostas): array
    {
        $campos = [];
        $nome = trim($nome);
        if (!in_array($nome, $this->candidatos->opcoes, true)) $campos['nome'] = 'Escolhe o seu nome na lista';
        $tel = Telefone::validar($whatsapp);
        if ($tel === null) $campos['whatsapp'] = 'Confere o telefone: DDD + número, tipo (14) 99999-9999';
        $limpas = [];
        foreach ($this->categorias as $cat) {
            $r = trim($respostas[$cat['id']] ?? '');
            if (in_array($r, $this->candidatos->opcoes, true)) $limpas[$cat['id']] = $r;
            else $campos[$cat['id']] = 'Escolhe uma das opções da lista';
        }
        return $campos || $tel === null ? ['campos' => $campos] : ['voto' => ['nome' => $nome, 'whatsapp' => $tel, 'respostas' => $limpas]];
    }

    private function entrar(Requisicao $q): Resposta
    {
        $b = json_decode($q->corpo, true);
        $senha = is_array($b) && is_string($b['senha'] ?? null) ? substr($b['senha'], 0, 200) : '';
        if ($senha === '' || !Senha::confere($senha, $this->config->hashSenha)) return Resposta::erro(401, 'Senha incorreta.');
        return Resposta::json(200, ['ok' => true], [$this->sessao->cookie($this->sessao->criar())]);
    }
}
