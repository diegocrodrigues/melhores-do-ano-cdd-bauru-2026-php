<?php
declare(strict_types=1);

namespace Melhores;

use RuntimeException;

/** Configuração vinda do arquivo .env (na raiz do projeto, fora da pasta pública) ou do ambiente. */
final class Config
{
    public function __construct(
        public readonly string $ambiente,
        public readonly int $trustProxy,
        public readonly string $chave,
        public readonly string $segredoSessao,
        public readonly string $hashSenha,
        public readonly string $arquivoBanco,
    ) {
    }

    /** @param array<string,string> $env */
    public static function deArray(array $env, string $raiz): self
    {
        $erros = [];
        $ambiente = ($env['APP_ENV'] ?? '') ?: 'development';
        if (!in_array($ambiente, ['development', 'production', 'test'], true)) $erros[] = 'APP_ENV: use development ou production';
        $proxy = ($env['TRUST_PROXY'] ?? '') === '' ? 0 : (int) $env['TRUST_PROXY'];
        if ($proxy < 0 || $proxy > 5) $erros[] = 'TRUST_PROXY: use de 0 a 5';
        $chave = $env['ENCRYPTION_KEY'] ?? '';
        if (strlen($chave) < 40) $erros[] = 'ENCRYPTION_KEY ausente: rode php bin/cli.php gen-key';
        $hash = $env['ADMIN_PASSWORD_HASH'] ?? '';
        if (!str_starts_with($hash, '$')) $erros[] = 'ADMIN_PASSWORD_HASH ausente: rode php bin/cli.php hash-password "senha"';
        $segredo = $env['SESSION_SECRET'] ?? '';
        if (strlen($segredo) < 32) $erros[] = 'SESSION_SECRET ausente (32+ caracteres): rode php bin/cli.php gen-secret';
        if ($erros) throw new RuntimeException("Configuração inválida (veja .env.example):\n  - " . implode("\n  - ", $erros));

        $banco = ($env['DB_FILE'] ?? '') ?: 'storage/votos.db';
        if (!preg_match('#^(/|[A-Za-z]:[\\\\/])#', $banco)) $banco = $raiz . '/' . $banco;
        return new self($ambiente, $proxy, $chave, $segredo, $hash, $banco);
    }

    public static function carregar(string $raiz): self
    {
        $env = getenv() ?: [];
        $arquivo = $raiz . '/.env';
        if (is_file($arquivo)) $env = array_merge($env, self::lerEnv((string) file_get_contents($arquivo)));
        return self::deArray($env, $raiz);
    }

    /** Lê linhas CHAVE=valor (sem interpretar $ nem aspas internas; um par de aspas ao redor é removido). */
    public static function lerEnv(string $texto): array
    {
        $saida = [];
        foreach (preg_split('/\R/', $texto) ?: [] as $linha) {
            $linha = trim($linha);
            if ($linha === '' || $linha[0] === '#' || !str_contains($linha, '=')) continue;
            [$k, $v] = explode('=', $linha, 2);
            $v = trim($v);
            if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && $v[0] === $v[-1]) $v = substr($v, 1, -1);
            $saida[trim($k)] = $v;
        }
        return $saida;
    }

    public function producao(): bool
    {
        return $this->ambiente === 'production';
    }
}
