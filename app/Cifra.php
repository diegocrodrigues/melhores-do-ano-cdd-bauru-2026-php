<?php
declare(strict_types=1);

namespace Melhores;

use RuntimeException;

/**
 * AES-256-GCM. Formato: v1.<iv>.<tag>.<cifrado> (base64url), o mesmo da versão em Node,
 * então a lista de membros e a chave de lá continuam valendo aqui.
 * O $aad amarra o texto ao lugar de onde veio (ex.: "votos.<id>").
 */
final class Cifra
{
    private readonly string $chave;

    public function __construct(string $chaveBase64)
    {
        $chave = base64_decode($chaveBase64, true);
        if ($chave === false || strlen($chave) !== 32) {
            throw new RuntimeException('ENCRYPTION_KEY precisa ter 32 bytes em base64 (php bin/cli.php gen-key).');
        }
        $this->chave = $chave;
    }

    public static function b64u(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    public static function deB64u(string $texto): string
    {
        $r = base64_decode(strtr($texto, '-_', '+/'), true);
        if ($r === false) throw new RuntimeException('Valor criptografado inválido.');
        return $r;
    }

    public function cifrar(string $texto, string $aad): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $corpo = openssl_encrypt($texto, 'aes-256-gcm', $this->chave, OPENSSL_RAW_DATA, $iv, $tag, $aad, 16);
        if ($corpo === false) throw new RuntimeException('Falha ao cifrar.');
        return 'v1.' . self::b64u($iv) . '.' . self::b64u($tag) . '.' . self::b64u($corpo);
    }

    public function decifrar(string $token, string $aad): string
    {
        $p = explode('.', $token);
        if (count($p) !== 4 || $p[0] !== 'v1' || $p[1] === '' || $p[2] === '') throw new RuntimeException('Valor criptografado inválido.');
        $texto = openssl_decrypt(self::deB64u($p[3]), 'aes-256-gcm', $this->chave, OPENSSL_RAW_DATA, self::deB64u($p[1]), self::deB64u($p[2]), $aad);
        if ($texto === false) throw new RuntimeException('Não foi possível decifrar (chave errada ou dado alterado).');
        return $texto;
    }

    /** Impressão digital estável (não reversível) de um valor, pra detectar repetição sem guardar o valor. */
    public function impressao(string $valor): string
    {
        return self::b64u(hash_hmac('sha256', $valor, $this->chave, true));
    }
}
