<?php

declare(strict_types=1);

// Ensure no HTML is outputted for errors
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);

set_exception_handler(function ($e) {
    header('Content-Type: application/json', true, 500);
    echo json_encode([
        'error' => 'Error Interno del Servidor',
        'message' => $e->getMessage()
    ]);
    exit;
});

require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;
use FastRoute\RouteCollector;
use function FastRoute\simpleDispatcher;
use App\Middleware\JwtMiddleware;

// Load environment variables
try {
    $dotenv = Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
} catch (\Exception $e) {
    // Fallback or handle missing .env in production
}

// Boot Database
require_once __DIR__ . '/../config/database.php';

// Build DI Container
$container = require_once __DIR__ . '/../config/container.php';

// Dispatcher
$dispatcher = simpleDispatcher(require_once __DIR__ . '/../src/Routes/api.php');

// Fetch method and URI from somewhere
$httpMethod = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'];

// Strip query string (?foo=bar) and decode URI
if (false !== $pos = strpos($uri, '?')) {
    $uri = substr($uri, 0, $pos);
}
$uri = rawurldecode($uri);

$routeInfo = $dispatcher->dispatch($httpMethod, $uri);

switch ($routeInfo[0]) {
    case FastRoute\Dispatcher::NOT_FOUND:
        header('Content-Type: application/json', true, 404);
        echo json_encode(['error' => 'No Encontrado']);
        break;
    case FastRoute\Dispatcher::METHOD_NOT_ALLOWED:
        header('Content-Type: application/json', true, 405);
        echo json_encode(['error' => 'Método No Permitido']);
        break;
    case FastRoute\Dispatcher::FOUND:
        $handler = $routeInfo[1];
        $vars = $routeInfo[2];

        // Middleware logic
        $protectedRoutes = [
            '/api/merchants',
            '/api/keys'
        ];

        $isProtected = false;
        foreach ($protectedRoutes as $protected) {
            if (str_starts_with($uri, $protected) && $uri !== '/api/keys/validate') {
                $isProtected = true;
                break;
            }
        }

        if ($isProtected) {
            $jwtMiddleware = new JwtMiddleware();
            $jwtMiddleware->handle(function($decoded) use ($container, $handler, $vars) {
                $controller = $container->get($handler[0]);
                call_user_func_array([$controller, $handler[1]], $vars);
            });
        } else {
            $controller = $container->get($handler[0]);
            call_user_func_array([$controller, $handler[1]], $vars);
        }
        break;
}
