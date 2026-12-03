<?php

declare(strict_types=1);

/*
 * Servidor WebSocket do chat. Escuta apenas em 127.0.0.1; o Apache faz o proxy de /ws.
 */

use App\Chat\ChatServer;
use App\Chat\OriginGuard;
use App\Support\Config;
use Ratchet\Http\HttpServer;
use Ratchet\Server\IoServer;
use Ratchet\WebSocket\WsServer;

$container = require dirname(__DIR__) . '/src/bootstrap.php';

// Processo de longa duração: avisos internos do Ratchet não devem derrubar o event loop
restore_error_handler();
// Ratchet 0.4 ainda emite avisos de depreciação no PHP 8.2
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

// Mesma origem sempre aceita (ver OriginGuard); CORS_ALLOWED_ORIGINS libera origens extras
$allowedOrigins = Config::list('CORS_ALLOWED_ORIGINS');

$host = Config::get('CHAT_HOST', '127.0.0.1');
$port = (int) Config::get('CHAT_PORT', '8090');

$server = IoServer::factory(
    new HttpServer(new OriginGuard(new WsServer($container->get(ChatServer::class)), $allowedOrigins)),
    $port,
    $host
);

fwrite(STDOUT, "Chat escutando em {$host}:{$port}" . PHP_EOL);
$server->run();
