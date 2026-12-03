<?php

declare(strict_types=1);

/*
 * Front controller: toda requisição da API passa por aqui (FallbackResource do Apache).
 */

use App\Core\Application;
use App\Core\Request;
use App\Core\Router;

$container = require dirname(__DIR__) . '/src/bootstrap.php';

$router = new Router();
(require dirname(__DIR__) . '/routes/api.php')($router);

$request = Request::fromGlobals();
Application::sendHeaders($request);

(new Application($container, $router))->handle($request)->send();
