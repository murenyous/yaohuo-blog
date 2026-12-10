<?php
/**
 * 路由：单入口、正则匹配、参数注入
 */
declare(strict_types=1);

namespace App\Lib;

final class Router
{
    public static function dispatch(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'HEAD') {
            $method = 'GET';
        }

        // 所有 POST 请求统一校验 CSRF
        if ($method === 'POST') {
            Csrf::check();
        }

        /** @var array<int, array{0:string,1:string,2:string}> $routes */
        $routes = require YH_ROOT . '/app/routes.php';
        $path = current_path();

        foreach ($routes as $route) {
            [$routeMethod, $pattern, $handler] = $route;
            if (strtoupper($routeMethod) !== $method) {
                continue;
            }
            $regex = self::compile($pattern);
            if ($regex === null || !preg_match($regex, $path, $matches)) {
                continue;
            }
            $params = [];
            foreach ($matches as $k => $v) {
                if (is_string($k)) {
                    $params[$k] = rawurldecode((string) $v);
                }
            }
            self::invoke($handler, $params);
            return;
        }

        abort(404);
    }

    /** 把 /post/{id}.html 编译为正则 */
    public static function compile(string $pattern): ?string
    {
        $keys = [];
        $tmp = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $m) use (&$keys): string {
            $keys[] = $m[1];
            return '%%P' . (count($keys) - 1) . '%%';
        }, $pattern);

        $quoted = preg_quote((string) $tmp, '#');
        foreach ($keys as $i => $key) {
            $quoted = str_replace('%%P' . $i . '%%', '(?P<' . $key . '>[^/]+)', $quoted);
        }
        return '#^' . $quoted . '$#u';
    }

    private static function invoke(string $handler, array $params): void
    {
        if (!str_contains($handler, '@')) {
            throw new \RuntimeException('非法路由处理器: ' . $handler);
        }
        [$class, $action] = explode('@', $handler, 2);
        $fqcn = 'App\\Controllers\\' . $class;
        if (!class_exists($fqcn)) {
            throw new \RuntimeException('控制器不存在: ' . $fqcn);
        }
        $controller = new $fqcn();
        if (!method_exists($controller, $action)) {
            throw new \RuntimeException('方法不存在: ' . $fqcn . '::' . $action);
        }
        $controller->{$action}(...array_values($params));
    }
}
