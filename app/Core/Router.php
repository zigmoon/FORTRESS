<?php

declare(strict_types=1);

namespace Fortress\Core;

final class Router
{
    /** @var list<array{method: string, pattern: string, regex: string, handler: callable, middleware: list<string>}> */
    private array $routes = [];

    /** @param callable|array{0: class-string, 1: string} $handler @param list<string> $middleware */
    public function add(string $method, string $pattern, callable|array $handler, array $middleware = []): void
    {
        $method = strtoupper($method);
        $normalized = '/' . trim($pattern, '/');
        if ($normalized === '//') {
            $normalized = '/';
        }

        $regex = '#^' . self::compile($normalized) . '$#';

        $this->routes[] = [
            'method' => $method,
            'pattern' => $normalized,
            'regex' => $regex,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    /**
     * Compile a route pattern into a regular expression.
     *
     * Literal segments are quoted, so a dot in `/sitemap.xml` can only ever match
     * a dot, and a plugin cannot smuggle regex syntax into the router through a
     * route path. `{name}` placeholders become named groups.
     */
    private static function compile(string $pattern): string
    {
        $parts = preg_split('/(\{[A-Za-z_][A-Za-z0-9_]*\})/', $pattern, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!is_array($parts)) {
            return preg_quote($pattern, '#');
        }

        $regex = '';
        $seen = [];
        foreach ($parts as $part) {
            if (preg_match('/^\{([A-Za-z_][A-Za-z0-9_]*)\}$/', $part, $match) === 1) {
                $name = $match[1];
                if (isset($seen[$name])) {
                    throw new \InvalidArgumentException('Duplicate route parameter: ' . $name);
                }
                $seen[$name] = true;
                $regex .= '(?P<' . $name . '>[^/]+)';
                continue;
            }
            $regex .= preg_quote($part, '#');
        }

        return $regex;
    }

    public function dispatch(Request $request): Response
    {
        $method = $request->method;
        if ($method === 'HEAD') {
            $method = 'GET';
        }
        $allowed = [];

        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $request->path, $matches) !== 1) {
                continue;
            }
            $allowed[] = $route['method'];
            if ($route['method'] !== $method) {
                continue;
            }

            foreach ($route['middleware'] as $middleware) {
                $response = $this->applyMiddleware($middleware, $request);
                if ($response !== null) {
                    return $response;
                }
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = $value;
                }
            }

            $result = $this->call($route['handler'], $request, $params);
            if ($result instanceof Response) {
                return $result;
            }
            if (is_string($result)) {
                return Response::html($result);
            }
            throw new \RuntimeException('Route handler returned an unsupported value.');
        }

        $allowed = array_values(array_unique($allowed));
        if ($allowed !== []) {
            throw new HttpException(405, '', ['Allow' => implode(', ', $allowed)]);
        }
        throw new HttpException(404);
    }

    private function applyMiddleware(string $name, Request $request): ?Response
    {
        switch ($name) {
            case 'auth':
                if (!Auth::check()) {
                    if ($request->wantsJson()) {
                        return Response::json(['error' => ['code' => 'unauthorized', 'message' => 'Authentication required.']], 401);
                    }
                    $next = $request->path;
                    return Response::redirect(url('/admin/login?next=' . rawurlencode($next)), 302);
                }
                Auth::enforceTwoFactor($request);
                return null;

            case 'admin':
                if (!Auth::check()) {
                    if ($request->wantsJson()) {
                        return Response::json(['error' => ['code' => 'unauthorized', 'message' => 'Authentication required.']], 401);
                    }
                    return Response::redirect(url('/admin/login?next=' . rawurlencode($request->path)), 302);
                }
                Auth::enforceTwoFactor($request);
                if (!Auth::isAdmin()) {
                    throw new HttpException(403);
                }
                return null;

            case 'guest':
                if (Auth::check()) {
                    return Response::redirect(url('/admin'));
                }
                return null;

            case 'csrf':
                if (in_array($request->method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                    Csrf::verify($request);
                }
                return null;

            default:
                throw new \RuntimeException('Unknown middleware: ' . $name);
        }
    }

    /** @param callable|array{0: class-string, 1: string} $handler */
    private function call(callable|array $handler, Request $request, array $params): mixed
    {
        if (is_array($handler)) {
            [$class, $method] = $handler;
            $instance = new $class($request);
            return $instance->{$method}($params);
        }
        return $handler($request, $params);
    }
}
