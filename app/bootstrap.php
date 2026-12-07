<?php
declare(strict_types=1);

// Carrega as classes do namespace Melhores (uma por arquivo, em app/).
spl_autoload_register(static function (string $classe): void {
    if (!str_starts_with($classe, 'Melhores\\')) return;
    $arquivo = __DIR__ . '/' . substr($classe, 9) . '.php';
    if (is_file($arquivo)) require $arquivo;
});

const RAIZ = __DIR__ . '/..';
