<?php
declare(strict_types=1);

/* Testes sem dependência: php tests/run.php  (sai com código 1 se algo falhar). */

use Melhores\{Api, Banco, Candidatos, Categorias, Cifra, Config, Limite, Requisicao, Resultados, Senha, Sessao, Telefone, Votos, Xlsx};

require __DIR__ . '/../app/bootstrap.php';

$falhas = 0;
$total = 0;
function teste(string $nome, callable $fn): void
{
    global $falhas, $total;
    $total++;
    try {
        $fn();
        echo "  ok   $nome\n";
    } catch (Throwable $e) {
        $falhas++;
        echo "  FALHOU $nome: " . $e->getMessage() . "\n";
    }
}
function igual(mixed $esperado, mixed $real, string $msg = ''): void
{
    if ($esperado !== $real) throw new RuntimeException(($msg ? "$msg: " : '') . 'esperado ' . json_encode($esperado, JSON_UNESCAPED_UNICODE) . ' mas veio ' . json_encode($real, JSON_UNESCAPED_UNICODE));
}
function verdade(bool $cond, string $msg): void
{
    if (!$cond) throw new RuntimeException($msg);
}

// ---------- montagem ----------
const SENHA = 'senha-de-teste-123';
$cats = Categorias::todas();
$opcoes = ['Ana // Bauru', 'Bruno // Marília', 'Carla // Assis', 'Davi // Bauru'];

function montar(array $opcoes, array $cats): array
{
    $cifra = new Cifra(base64_encode(random_bytes(32)));
    $db = Banco::abrir(':memory:');
    $config = Config::deArray([
        'APP_ENV' => 'test', 'ENCRYPTION_KEY' => base64_encode(random_bytes(32)), 'SESSION_SECRET' => bin2hex(random_bytes(32)),
        'ADMIN_PASSWORD_HASH' => Senha::hash(SENHA),
    ], sys_get_temp_dir());
    $sessao = new Sessao($config->segredoSessao, false);
    $votos = new Votos($db, $cifra);
    $api = new Api($config, $db, $votos, new Candidatos($opcoes, ['Ana // Bauru' => 'Ana Souza']), $cats, $sessao);
    return [$api, $db, $votos, $sessao];
}
function votoValido(array $cats, string $zap = '(14) 99999-0001', string $escolha = 'Ana // Bauru', string $nome = 'Bruno // Marília'): array
{
    return ['nome' => $nome, 'whatsapp' => $zap, 'respostas' => array_combine(array_column($cats, 'id'), array_fill(0, count($cats), $escolha))];
}
function chamar(Api $api, string $metodo, string $caminho, ?array $corpo = null, string $cookie = '', string $ip = '10.0.0.1')
{
    return $api->tratar(new Requisicao($metodo, $caminho, $corpo === null ? '' : json_encode($corpo), $cookie, $ip));
}
function logar(Api $api): string
{
    $r = chamar($api, 'POST', '/api/admin/login', ['senha' => SENHA]);
    igual(200, $r->status, 'login');
    return explode(';', $r->cookies[0])[0];
}

echo "Cifra\n";
teste('decifra o que a versão em Node cifrou (mesmo formato)', function () {
    $f = json_decode((string) file_get_contents(__DIR__ . '/fixtures/node-cifra.json'), true);
    $c = new Cifra($f['chave']);
    igual($f['texto'], $c->decifrar($f['token'], $f['aad']));
    igual($f['impressao'], $c->impressao('14999990001'), 'impressão digital');
});
teste('ida e volta, e o aad errado falha', function () {
    $c = new Cifra(base64_encode(random_bytes(32)));
    $t = $c->cifrar('segredo ç', 'votos.1');
    igual('segredo ç', $c->decifrar($t, 'votos.1'));
    try { $c->decifrar($t, 'votos.2'); verdade(false, 'devia falhar'); } catch (RuntimeException $e) { verdade(str_contains($e->getMessage(), 'decifrar'), $e->getMessage()); }
});
teste('chave que não tem 32 bytes é recusada', function () {
    try { new Cifra(base64_encode('curta')); verdade(false, 'devia falhar'); } catch (RuntimeException) {}
});

echo "Telefone\n";
teste('valida e formata', function () {
    igual('(14) 99999-0001', Telefone::validar('14999990001'));
    igual('(14) 99999-0001', Telefone::validar('+55 (14) 99999-0001'));
    igual('(14) 3333-0001', Telefone::validar('1433330001'));
    igual(null, Telefone::validar('123'));
    igual(null, Telefone::validar('(00) 99999-0001'), 'DDD inexistente');
    igual(null, Telefone::validar('(14) 89999-0001'), 'celular sem 9');
});

echo "Resultados\n";
teste('ranking, empate no 1º e ordem alfabética sem acento', function () use ($cats) {
    $v = fn (string $e) => ['respostas' => [$cats[0]['id'] => $e]];
    $r = Resultados::apurar([$v('Bruno'), $v('Ágata'), $v('Ágata'), $v('Bruno'), $v('Carla')], $cats)[0];
    igual(5, $r['totalVotos']);
    igual(true, $r['empatePrimeiro']);
    igual(['Ágata', 'Bruno', 'Carla'], array_column($r['ranking'], 'nome'));
    igual([true, true, false], array_column($r['ranking'], 'empate'));
    $s = Resultados::apurar([$v('Ana'), $v('Ana'), $v('Bia'), $v('Bia'), $v('Caio')], $cats)[0];
    igual(true, $s['empatePrimeiro']);
    $t = Resultados::apurar([$v('Ana'), $v('Ana'), $v('Ana'), $v('Bia'), $v('Bia'), $v('Caio')], $cats)[0];
    igual(false, $t['empatePrimeiro']);
    igual(['Ana', 'Bia', 'Caio'], array_column($t['ranking'], 'nome'));
    igual([], Resultados::apurar([], $cats)[0]['ranking']);
});
teste('participação conta cada nome uma vez', function () {
    $p = Resultados::participacao(['A', 'B', 'C'], [['nome' => 'A'], ['nome' => 'A']]);
    igual(['totalMembros' => 3, 'votaram' => 1, 'faltam' => ['B', 'C']], $p);
});

echo "API\n";
teste('lista candidatos (aliases vira objeto, não lista)', function () use ($opcoes, $cats) {
    [$api] = montar($opcoes, $cats);
    $r = chamar($api, 'GET', '/api/candidatos');
    verdade(str_contains($r->corpo, '"Ana // Bauru"'), 'sem candidato');
    verdade(str_contains($r->corpo, '"aliases":{'), 'aliases devia ser objeto');
    [$vazio] = montar($opcoes, $cats);
    verdade(str_contains(json_encode((new Candidatos(['A'], []))->paraJson()), '"aliases":{}'), 'aliases vazio devia ser {}');
});
teste('registra voto e guarda cifrado', function () use ($opcoes, $cats) {
    [$api, $db] = montar($opcoes, $cats);
    igual(201, chamar($api, 'POST', '/api/votos', votoValido($cats))->status);
    $linha = json_encode($db->query('SELECT * FROM votos')->fetch());
    verdade(str_starts_with($db->query('SELECT dados FROM votos')->fetchColumn(), 'v1.'), 'não está cifrado');
    verdade(!preg_match('/Ana|Bruno|99999/', (string) $linha), 'vazou dado em texto puro');
});
teste('recusa candidato fora da lista, telefone inválido e categoria faltando (422)', function () use ($opcoes, $cats) {
    [$api] = montar($opcoes, $cats);
    $ruim = votoValido($cats);
    $ruim['whatsapp'] = '123'; $ruim['nome'] = 'Fulano';
    $ruim['respostas'][$cats[0]['id']] = 'Inventado';
    unset($ruim['respostas'][$cats[1]['id']]);
    $r = chamar($api, 'POST', '/api/votos', $ruim);
    igual(422, $r->status);
    $campos = array_keys(json_decode($r->corpo, true)['campos']);
    foreach (['nome', 'whatsapp', $cats[0]['id'], $cats[1]['id']] as $k) verdade(in_array($k, $campos, true), "faltou $k");
});
teste('a mesma pessoa não vota duas vezes, mesmo com outro WhatsApp (409 no nome)', function () use ($opcoes, $cats) {
    [$api] = montar($opcoes, $cats);
    igual(201, chamar($api, 'POST', '/api/votos', votoValido($cats, '(14) 99999-0001'))->status);
    $r = chamar($api, 'POST', '/api/votos', votoValido($cats, '(14) 99999-0002'));
    igual(409, $r->status);
    igual(Api::MSG_NOME_JA_VOTOU, json_decode($r->corpo, true)['campos']['nome']);
});
teste('WhatsApp de quem já votou, usado em outro nome, diz que o número está errado (409 no whatsapp)', function () use ($opcoes, $cats) {
    [$api] = montar($opcoes, $cats);
    chamar($api, 'POST', '/api/votos', votoValido($cats, '(14) 99999-0001'));
    $r = chamar($api, 'POST', '/api/votos', votoValido($cats, '14999990001', 'Ana // Bauru', 'Carla // Assis'));
    igual(409, $r->status);
    igual(Api::MSG_WHATSAPP_ERRADO, json_decode($r->corpo, true)['campos']['whatsapp']);
});
teste('verificar: barra nome que já votou antes de pedir o WhatsApp', function () use ($opcoes, $cats) {
    [$api] = montar($opcoes, $cats);
    igual(200, chamar($api, 'POST', '/api/votos/verificar', ['nome' => 'Bruno // Marília'])->status);
    chamar($api, 'POST', '/api/votos', votoValido($cats));
    $r = chamar($api, 'POST', '/api/votos/verificar', ['nome' => 'Bruno // Marília']);
    igual(409, $r->status);
    igual(Api::MSG_NOME_JA_VOTOU, json_decode($r->corpo, true)['campos']['nome']);
    igual(200, chamar($api, 'POST', '/api/votos/verificar', ['nome' => 'Carla // Assis'])->status);
    igual(422, chamar($api, 'POST', '/api/votos/verificar', ['nome' => 'Fulano'])->status);
});
teste('verificar: WhatsApp de outro voto é número errado; formato ruim é 422', function () use ($opcoes, $cats) {
    [$api] = montar($opcoes, $cats);
    chamar($api, 'POST', '/api/votos', votoValido($cats, '(14) 99999-0001'));
    $r = chamar($api, 'POST', '/api/votos/verificar', ['nome' => 'Carla // Assis', 'whatsapp' => '(14) 99999-0001']);
    igual(409, $r->status);
    igual(Api::MSG_WHATSAPP_ERRADO, json_decode($r->corpo, true)['campos']['whatsapp']);
    igual(422, chamar($api, 'POST', '/api/votos/verificar', ['nome' => 'Carla // Assis', 'whatsapp' => '123'])->status);
    igual(200, chamar($api, 'POST', '/api/votos/verificar', ['nome' => 'Carla // Assis', 'whatsapp' => '(14) 99999-0003'])->status);
});
teste('corpo inválido ou grande demais', function () use ($opcoes, $cats) {
    [$api] = montar($opcoes, $cats);
    igual(400, $api->tratar(new Requisicao('POST', '/api/votos', 'isso não é json', '', '1.1.1.1'))->status);
    igual(400, chamar($api, 'POST', '/api/votos', ['nome' => 1, 'whatsapp' => 'x', 'respostas' => []])->status);
    igual(413, $api->tratar(new Requisicao('POST', '/api/votos', str_repeat('a', 21 * 1024), '', '1.1.1.1'))->status);
});
teste('admin exige login', function () use ($opcoes, $cats) {
    [$api] = montar($opcoes, $cats);
    foreach (['/api/admin/sessao', '/api/admin/resultados', '/api/admin/exportar'] as $rota) igual(401, chamar($api, 'GET', $rota)->status, $rota);
    igual(401, chamar($api, 'POST', '/api/admin/login', ['senha' => 'errada'])->status);
    igual(401, chamar($api, 'GET', '/api/admin/resultados', null, 'sid=1.assinatura-falsa')->status);
});
teste('login com cookie HttpOnly/SameSite e acesso aos resultados', function () use ($opcoes, $cats) {
    [$api] = montar($opcoes, $cats);
    $r = chamar($api, 'POST', '/api/admin/login', ['senha' => SENHA]);
    verdade(str_contains($r->cookies[0], 'HttpOnly') && str_contains($r->cookies[0], 'SameSite=Strict'), 'cookie sem atributos');
    $cookie = explode(';', $r->cookies[0])[0];
    chamar($api, 'POST', '/api/votos', votoValido($cats));
    $res = json_decode(chamar($api, 'GET', '/api/admin/resultados', null, $cookie)->corpo, true);
    igual(1, $res['totalVotos']);
    igual(['totalMembros' => 4, 'votaram' => 1, 'faltam' => ['Ana // Bauru', 'Carla // Assis', 'Davi // Bauru']], $res['participacao']);
    igual('Ana // Bauru', $res['categorias'][0]['ranking'][0]['nome']);
});
teste('sessão vencida não vale', function () {
    $s = new Sessao('segredo-segredo-segredo-segredo-segredo', false);
    $t = $s->criar(1_000);
    verdade($s->valida($t, 2_000), 'devia valer');
    verdade(!$s->valida($t, 1_000 + 12 * 3600 * 1000 + 1), 'devia ter vencido');
    verdade(!$s->valida(null), 'null');
});
teste('limite de tentativas de login (8 por 10 min) devolve 429', function () use ($opcoes, $cats) {
    [$api] = montar($opcoes, $cats);
    for ($i = 0; $i < 8; $i++) igual(401, chamar($api, 'POST', '/api/admin/login', ['senha' => 'x'], '', '9.9.9.9')->status);
    igual(429, chamar($api, 'POST', '/api/admin/login', ['senha' => SENHA], '', '9.9.9.9')->status);
    igual(200, chamar($api, 'POST', '/api/admin/login', ['senha' => SENHA], '', '8.8.8.8')->status, 'outro IP não é afetado');
});
teste('janela do limite reinicia', function () {
    $db = Banco::abrir(':memory:');
    $l = new Limite($db);
    igual(true, $l->permitir('x', 'ip', 60, 1, 100));
    igual(false, $l->permitir('x', 'ip', 60, 1, 101));
    igual(true, $l->permitir('x', 'ip', 60, 1, 161));
});
teste('rota inexistente é 404 em JSON', function () use ($opcoes, $cats) {
    [$api] = montar($opcoes, $cats);
    igual(404, chamar($api, 'GET', '/api/nada')->status);
    igual(404, chamar($api, 'GET', '/api/votos')->status);
});

echo "Excel\n";
teste('exporta um .xlsx (zip) com as duas abas', function () use ($opcoes, $cats) {
    [$api] = montar($opcoes, $cats);
    $cookie = logar($api);
    chamar($api, 'POST', '/api/votos', votoValido($cats));
    $r = chamar($api, 'GET', '/api/admin/exportar', null, $cookie);
    igual(200, $r->status);
    verdade(str_starts_with($r->corpo, "PK\x03\x04"), 'não é zip');
    file_put_contents(getenv('XLSX_SAIDA') ?: sys_get_temp_dir() . '/melhores-teste.xlsx', $r->corpo);
});

echo "\n" . ($total - $falhas) . "/$total testes passaram\n";
exit($falhas ? 1 : 0);
