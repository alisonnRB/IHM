<?php

declare(strict_types=1);

/*
 * Inicialização comum (HTTP, chat e CLI): autoload, fuso horário,
 * erros como exceções e o container de dependências.
 */

use App\Core\Container;
use App\Support\Config;

require dirname(__DIR__) . '/vendor/autoload.php';

date_default_timezone_set(Config::get('APP_TIMEZONE', 'America/Sao_Paulo'));

// Avisos viram exceções: nenhum erro silencioso corrompe dados
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

return new Container();
