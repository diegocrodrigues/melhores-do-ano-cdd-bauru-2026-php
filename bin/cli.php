<?php
declare(strict_types=1);

/* Ferramentas (rode com: php bin/cli.php <comando>):
 *   setup "<senha-do-admin>"         cria o .env com chave, segredo e hash (não sobrescreve)
 *   gen-key | gen-secret             gera uma chave AES-256 / um segredo de sessão
 *   hash-password "<senha>"          gera o ADMIN_PASSWORD_HASH
 *   membros-cifrar <in.json> [out]   cifra a lista de membros (padrão: data/membros.enc.json)
 *   membros-decifrar [arquivo]       mostra a lista decifrada
 */

use Melhores\Candidatos;
use Melhores\Cifra;
use Melhores\Config;
use Melhores\Senha;

require __DIR__ . '/../app/bootstrap.php';

$arg = array_slice($argv, 1);
$cmd = $arg[0] ?? '';
$a = $arg[1] ?? null;
$b = $arg[2] ?? null;

$senhaOk = static function (?string $s): string {
    if ($s === null || strlen($s) < 8) throw new RuntimeException('Passe uma senha de 8+ caracteres.');
    return $s;
};
$cifra = static function (): Cifra {
    $env = is_file(RAIZ . '/.env') ? Config::lerEnv((string) file_get_contents(RAIZ . '/.env')) : [];
    return new Cifra(getenv('ENCRYPTION_KEY') ?: ($env['ENCRYPTION_KEY'] ?? ''));
};

try {
    switch ($cmd) {
        case 'gen-key': echo base64_encode(random_bytes(32)), "\n"; break;
        case 'gen-secret': echo Cifra::b64u(random_bytes(48)), "\n"; break;
        case 'hash-password': echo Senha::hash($senhaOk($a)), "\n"; break;
        case 'setup':
            if (is_file(RAIZ . '/.env')) throw new RuntimeException('.env já existe. Apague-o antes se quiser recriar (as chaves antigas serão perdidas!).');
            $linhas = [
                'APP_ENV=development',
                'ENCRYPTION_KEY=' . base64_encode(random_bytes(32)),
                'SESSION_SECRET=' . Cifra::b64u(random_bytes(48)),
                'ADMIN_PASSWORD_HASH=' . Senha::hash($senhaOk($a)),
            ];
            file_put_contents(RAIZ . '/.env', implode("\n", $linhas) . "\n");
            chmod(RAIZ . '/.env', 0600);
            echo ".env criado. Guarde a ENCRYPTION_KEY num gerenciador de senhas.\n";
            break;
        case 'membros-cifrar':
            if ($a === null) throw new RuntimeException('Uso: membros-cifrar <lista.json> [saida]');
            $texto = (string) file_get_contents($a);
            json_decode($texto, true, 16, JSON_THROW_ON_ERROR);
            file_put_contents($b ?? RAIZ . '/data/membros.enc.json', $cifra()->cifrar($texto, Candidatos::AAD) . "\n");
            echo "lista cifrada\n";
            break;
        case 'membros-decifrar':
            echo $cifra()->decifrar(trim((string) file_get_contents($a ?? RAIZ . '/data/membros.enc.json')), Candidatos::AAD), "\n";
            break;
        default: echo "Comandos: setup | gen-key | gen-secret | hash-password | membros-cifrar | membros-decifrar\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
