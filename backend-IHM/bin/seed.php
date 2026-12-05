<?php

declare(strict_types=1);

/*
 * Popula a rede com usuários, livros e publicações FICTÍCIOS para testes.
 *   php bin/seed.php              cria os dados de demonstração
 *   php bin/seed.php --if-empty   não faz nada se eles já existirem
 *   php bin/seed.php --wait=120   aguarda o banco (usado na inicialização)
 *
 * Branch de deploy: as contas usam o login local da API (e-mail @demo.ihm) com a senha
 * definida em database/seeders/demo-data.php.
 */

use App\Core\Database;
use App\Database\DemoSeeder;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$container = require dirname(__DIR__) . '/src/bootstrap.php';

$ifEmpty = false;
$wait = 0;
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--if-empty') {
        $ifEmpty = true;
    } elseif (preg_match('/^--wait=(\d+)$/', $arg, $m)) {
        $wait = (int) $m[1];
    } else {
        fwrite(STDERR, "Argumento desconhecido: {$arg}\n");
        exit(2);
    }
}

$log = static fn (string $msg) => fwrite(STDOUT, "[seed] {$msg}" . PHP_EOL);
$deadline = time() + $wait;

$database = $container->get(Database::class);

// Banco com as migrations aplicadas
while (true) {
    try {
        $database->reconnect()->query('SELECT 1 FROM credenciais LIMIT 1');
        break;
    } catch (PDOException $e) {
        $motivo = 'banco indisponível';
    }
    if (time() >= $deadline) {
        fwrite(STDERR, "[seed] Não foi possível popular: {$motivo}.\n");
        exit(1);
    }
    $log("Aguardando ({$motivo})...");
    sleep(3);
}

$seeder = $container->get(DemoSeeder::class);
if ($seeder->alreadySeeded()) {
    $log('Dados de demonstração já existem.');
    exit($ifEmpty ? 0 : 1);
}

$root = dirname(__DIR__) . '/database/seeders';
$seeder->run("{$root}/demo-data.php", "{$root}/assets", $log);
$log('Pronto! Entre com qualquer conta @' . DemoSeeder::EMAIL_DOMAIN . ' (veja o README).');
