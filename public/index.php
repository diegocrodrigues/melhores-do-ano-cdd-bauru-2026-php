<?php
declare(strict_types=1);

// No servidor embutido do PHP (php -S, só em desenvolvimento), deixa os arquivos estáticos passarem.
if (PHP_SAPI === 'cli-server') {
    $arquivo = __DIR__ . (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (is_file($arquivo) && basename($arquivo) !== 'index.php') return false;
}

// Avisos na tela pra quem sobe numa hospedagem compartilhada (versão do PHP e extensões).
$faltando = array_filter(['pdo_sqlite', 'openssl', 'mbstring'], static fn (string $e): bool => !extension_loaded($e));
if (PHP_VERSION_ID < 80100 || $faltando) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo PHP_VERSION_ID < 80100 ? 'Precisa de PHP 8.1 ou mais novo (agora: ' . PHP_VERSION . ").\n" : '';
    echo $faltando ? 'Falta ativar a extensão PHP: ' . implode(', ', $faltando) . ".\n" : '';
    exit;
}

require __DIR__ . '/../app/bootstrap.php';
Melhores\Aplicacao::executar(__DIR__);
