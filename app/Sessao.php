<?php
declare(strict_types=1);

namespace Melhores;

/** Sessão do admin em cookie assinado (HMAC), sem estado no servidor. Formato: <expira-em-ms>.<assinatura>. */
final class Sessao
{
    public const COOKIE = 'sid';
    private const DURACAO_S = 12 * 3600;

    public function __construct(private readonly string $segredo, private readonly bool $producao)
    {
    }

    private function assinar(string $v): string
    {
        return Cifra::b64u(hash_hmac('sha256', $v, $this->segredo, true));
    }

    public function criar(?int $agoraMs = null): string
    {
        $exp = (string) (($agoraMs ?? (int) (microtime(true) * 1000)) + self::DURACAO_S * 1000);
        return $exp . '.' . $this->assinar($exp);
    }

    public function valida(?string $token, ?int $agoraMs = null): bool
    {
        $p = explode('.', $token ?? '');
        if (count($p) !== 2 || $p[0] === '' || $p[1] === '' || !ctype_digit($p[0])) return false;
        $agora = $agoraMs ?? (int) (microtime(true) * 1000);
        return (int) $p[0] > $agora && hash_equals($this->assinar($p[0]), $p[1]);
    }

    /** Cabeçalho Set-Cookie: HttpOnly, SameSite=Strict (barra CSRF) e Secure em produção. */
    public function cookie(string $token, int $maxAgeS = self::DURACAO_S): string
    {
        return self::COOKIE . "=$token; Path=/; HttpOnly; SameSite=Strict; Max-Age=$maxAgeS" . ($this->producao ? '; Secure' : '');
    }
}
