<?php

declare(strict_types=1);

/*
 * Migrations do banco.
 *   php bin/migrate.php            aplica as pendentes
 *   php bin/migrate.php --wait=60  idem, aguardando o MySQL ficar disponível
 *   php bin/migrate.php status     lista aplicadas / pendentes
 *   php bin/migrate.php rollback [--step=N]
 *   php bin/migrate.php fresh      APAGA todas as tabelas e recria (demonstração pública)
 */

use App\Core\Database;
use App\Database\Migrator;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$container = require dirname(__DIR__) . '/src/bootstrap.php';

$command = 'migrate';
$wait = 0;
$steps = 1;
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--wait=(\d+)$/', $arg, $m)) {
        $wait = (int) $m[1];
    } elseif (preg_match('/^--step=(\d+)$/', $arg, $m)) {
        $steps = max(1, (int) $m[1]);
    } elseif (in_array($arg, ['migrate', 'status', 'rollback', 'fresh'], true)) {
        $command = $arg;
    } else {
        fwrite(STDERR, "Argumento desconhecido: {$arg}\n");
        exit(2);
    }
}

$database = $container->get(Database::class);
$deadline = time() + $wait;
while (true) {
    try {
        $database->reconnect();
        break;
    } catch (PDOException $e) {
        if (time() >= $deadline) {
            fwrite(STDERR, 'Banco indisponível: ' . $e->getMessage() . PHP_EOL);
            exit(1);
        }
        fwrite(STDOUT, "Aguardando o banco de dados...\n");
        sleep(2);
    }
}

$migrator = $container->get(Migrator::class);
$log = static fn (string $msg) => fwrite(STDOUT, $msg . PHP_EOL);

switch ($command) {
    case 'status':
        foreach ($migrator->status() as $name => $ran) {
            fwrite(STDOUT, ($ran ? '[x] ' : '[ ] ') . $name . PHP_EOL);
        }
        break;
    case 'fresh':
        $done = $migrator->fresh($log);
        fwrite(STDOUT, 'Banco recriado: ' . count($done) . " migration(s) aplicada(s).\n");
        break;
    case 'rollback':
        $done = $migrator->rollback($steps, $log);
        fwrite(STDOUT, $done === [] ? "Nada para reverter.\n" : count($done) . " migration(s) revertida(s).\n");
        break;
    default:
        $done = $migrator->migrate($log);
        fwrite(STDOUT, $done === [] ? "Banco atualizado: nenhuma migration pendente.\n" : count($done) . " migration(s) aplicada(s).\n");
}
