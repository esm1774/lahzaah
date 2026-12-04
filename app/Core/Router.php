<?php

declare(strict_types=1);

namespace Lahdha\Core;

/**
 * موجّه بسيط يدعم المعاملات {param} وسلاسل Middleware قبل كل مسار.
 */
final class Router
{
    /**
     * @var array<int, array{
     *     method: string,
     *     regex: string,
     *     handler: callable|array{0: class-string, 1: string},
     *     params: array<int, string>,
     *     middleware: array<int, class-string<MiddlewareInterface>>
     * }>
     */
    private static array $routes = [];

    /** @param array<int, class-string<MiddlewareInterface>> $middleware */
    public static function get(string $path, callable|array $handler, array $middleware = []): void
    {
        self::add('GET', $path, $handler, $middleware);
    }

    /** @param array<int, class-string<MiddlewareInterface>> $middleware */
    public static function post(string $path, callable|array $handler, array $middleware = []): void
    {
        self::add('POST', $path, $handler, $middleware);
    }

    /** @param array<int, class-string<MiddlewareInterface>> $middleware */
    private static function add(string $method, string $path, callable|array $handler, array $middleware): void
    {
        $params = [];
        $regex = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            static function (array $m) use (&$params): string {
                $params[] = $m[1];
                return '([^/]+)';
            },
            $path
        );

        self::$routes[] = [
            'method'     => $method,
            'regex'      => '#^' . $regex . '/?$#u',
            'handler'    => $handler,
            'params'     => $params,
            'middleware' => $middleware,
        ];
    }

    public static function dispatch(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $path = current_path();

        foreach (self::$routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }

            foreach ($route['middleware'] as $middlewareClass) {
                $middleware = new $middlewareClass();
                $middleware->handle();
            }

            $args = [];
            foreach ($route['params'] as $i => $name) {
                $args[$name] = rawurldecode($matches[$i + 1]);
            }

            $handler = $route['handler'];
            if (is_array($handler)) {
                [$class, $action] = $handler;
                $controller = new $class();
                $controller->$action($args);
            } else {
                $handler($args);
            }
            return;
        }

        http_response_code(404);
        View::render('errors/404', ['pageTitle' => 'الصفحة غير موجودة'], null);
    }
}
