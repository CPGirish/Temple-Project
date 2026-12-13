<?php
declare(strict_types=1);

namespace App\Helpers;

final class Router
{
    /** @var array<string, array<string, array{handler: callable, middleware: array}>> */
    private array $routes = [];

    public function get(string $path, callable $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, callable $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    private function add(string $method, string $path, callable $handler, array $middleware): void
    {
        $normalized = '/' . trim($path, '/');
        $normalized = $normalized === '//' ? '/' : $normalized;
        $this->routes[$method][$normalized] = [
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(string $method, string $path): void
    {
        $method = strtoupper($method);
        $normalized = '/' . trim($path, '/');
        $normalized = $normalized === '//' ? '/' : $normalized;

        if (!isset($this->routes[$method][$normalized])) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => 'Page Not Found']);
            return;
        }

        $route = $this->routes[$method][$normalized];

        foreach ($route['middleware'] as $mw) {
            $result = $mw();
            if ($result === false) {
                return;
            }
        }

        ($route['handler'])();
    }
}
