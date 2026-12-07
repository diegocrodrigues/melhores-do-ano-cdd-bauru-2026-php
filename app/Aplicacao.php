<?php
declare(strict_types=1);

namespace Melhores;

use Throwable;

/** Liga o PHP (globais, cabeçalhos, arquivos) à Api. Usado só por public/index.php. */
final class Aplicacao
{
    public static function executar(string $publico): void
    {
        try {
            $config = Config::carregar(RAIZ);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            self::falha(500, 'Servidor sem configuração. Veja o log de erros.');
            return;
        }
        self::cabecalhosSeguros($config);

        $caminho = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
        $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        if ($caminho === '/api' || str_starts_with($caminho, '/api/')) {
            try {
                $cifra = new Cifra($config->chave);
                $db = Banco::abrir($config->arquivoBanco);
                $api = new Api(
                    $config, $db, new Votos($db, $cifra),
                    Candidatos::carregar(RAIZ . '/data/membros.enc.json', $cifra),
                    Categorias::todas(), new Sessao($config->segredoSessao, $config->producao()),
                );
                $corpo = $metodo === 'POST' ? (string) file_get_contents('php://input', false, null, 0, 20 * 1024 + 1) : '';
                $r = $api->tratar(new Requisicao($metodo, $caminho, $corpo, $_SERVER['HTTP_COOKIE'] ?? '', self::ip($config)));
            } catch (Throwable $e) {
                error_log((string) $e); // o detalhe fica no log, nunca na resposta
                $r = Resposta::erro(500, 'Algo deu errado. Tenta de novo.');
            }
            self::enviar($r);
            return;
        }

        // Qualquer outro caminho é uma tela do React (o roteador do front decide qual).
        $index = $publico . '/index.html';
        if (!in_array($metodo, ['GET', 'HEAD'], true) || !is_file($index)) {
            self::falha(404, 'Não encontrado.');
            return;
        }
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        if ($metodo === 'GET') readfile($index);
    }

    private static function enviar(Resposta $r): void
    {
        http_response_code($r->status);
        foreach ($r->cabecalhos as $k => $v) header("$k: $v");
        foreach ($r->cookies as $c) header('Set-Cookie: ' . $c, false);
        echo $r->corpo;
    }

    private static function falha(int $status, string $msg): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => $msg], JSON_UNESCAPED_UNICODE);
    }

    private static function cabecalhosSeguros(Config $c): void
    {
        header_remove('X-Powered-By');
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Cross-Origin-Resource-Policy: same-origin');
        if ($c->producao()) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    /** IP do visitante. Com TRUST_PROXY=n, pega o n-ésimo da direita no X-Forwarded-For (o que o proxy mais próximo anotou). */
    private static function ip(Config $c): string
    {
        $direto = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        if ($c->trustProxy < 1 || empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return $direto;
        $lista = array_values(array_filter(array_map('trim', explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']))));
        $ip = $lista[count($lista) - $c->trustProxy] ?? $direto;
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : $direto;
    }
}
