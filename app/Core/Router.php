<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Small router: Router::get('/universities/{slug}', [Controller::class, 'show'], ['auth']).
 * Middleware names are resolved by Middleware::run().
 */
final class Router
{
    private array $routes = [];
    private string $prefix = '';
    private array $groupMiddleware = [];

    public function get(string $path, array|callable $handler, array $middleware = []): self
    {
        return $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array|callable $handler, array $middleware = []): self
    {
        return $this->add('POST', $path, $handler, $middleware);
    }

    public function group(string $prefix, array $middleware, callable $define): void
    {
        [$oldPrefix, $oldMw] = [$this->prefix, $this->groupMiddleware];
        $this->prefix = $oldPrefix . '/' . trim($prefix, '/');
        $this->groupMiddleware = [...$oldMw, ...$middleware];
        $define($this);
        [$this->prefix, $this->groupMiddleware] = [$oldPrefix, $oldMw];
    }

    private function add(string $method, string $path, array|callable $handler, array $middleware): self
    {
        $full = '/' . trim((string) preg_replace('#/+#', '/', $this->prefix . '/' . $path), '/');
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[a-z0-9\-]+)', $full) . '$#i';
        $this->routes[] = [$method, $regex, $handler, [...$this->groupMiddleware, ...$middleware]];
        return $this;
    }

    public function dispatch(Request $request): Response
    {
        $allowed = [];
        foreach ($this->routes as [$method, $regex, $handler, $middleware]) {
            if (!preg_match($regex, $request->path, $m)) {
                continue;
            }
            if ($method !== $request->method) {
                $allowed[] = $method;
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);

            $blocked = Middleware::run($middleware, $request);
            if ($blocked !== null) {
                return $blocked;
            }

            if (is_array($handler)) {
                [$class, $action] = $handler;
                $result = (new $class())->$action($request, ...array_values($params));
            } else {
                $result = $handler($request, ...array_values($params));
            }
            return $result instanceof Response ? $result : Response::html((string) $result);
        }

        if ($allowed) {
            return (new Response('Method not allowed', 405))->header('Allow', implode(', ', array_unique($allowed)));
        }
        return ErrorPages::notFound($request);
    }
}
