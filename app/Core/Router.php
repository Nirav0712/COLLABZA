<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Lightweight route dispatcher supporting dynamic parameters and middleware.
 */
final class Router
{
    /** @var array<int, array<string, mixed>> */
    private array $routes = [];

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     * @param array<int, callable|class-string> $middleware
     */
    public function get(string $pattern, $handler, array $middleware = []): void
    {
        $this->add('GET', $pattern, $handler, $middleware);
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     * @param array<int, callable|class-string> $middleware
     */
    public function post(string $pattern, $handler, array $middleware = []): void
    {
        $this->add('POST', $pattern, $handler, $middleware);
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     * @param array<int, callable|class-string> $middleware
     */
    public function add(string $method, string $pattern, $handler, array $middleware = []): void
    {
        $normalized = '/' . trim($pattern, '/');
        if ($normalized === '//') {
            $normalized = '/';
        }

        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $normalized);
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $normalized,
            'regex' => '#^' . $regex . '$#',
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $request->path();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['regex'], $path, $matches) !== 1) {
                continue;
            }

            $params = [];
            foreach ($matches as $key => $val) {
                if (is_string($key)) {
                    $params[$key] = $val;
                }
            }

            foreach ($route['middleware'] as $mw) {
                if (is_string($mw) && class_exists($mw)) {
                    $instance = new $mw();
                    $instance->handle($request);
                } elseif (is_callable($mw)) {
                    $mw($request);
                }
            }

            $handler = $route['handler'];
            if (is_array($handler) && count($handler) === 2) {
                [$class, $action] = $handler;
                $controller = new $class();
                $controller->$action($request, $params);
                return;
            }

            if (is_callable($handler)) {
                $handler($request, $params);
                return;
            }
        }

        Response::html(
            View::renderSafeError(404, 'Page Not Found', 'The requested resource could not be found.'),
            404
        );
    }
}
