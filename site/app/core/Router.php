<?php
declare(strict_types=1);

final class Router
{
    private array $routes = [];

    public function get(string $pattern, $handler): void { $this->add('GET', $pattern, $handler); }
    public function post(string $pattern, $handler): void { $this->add('POST', $pattern, $handler); }
    public function any(string $pattern, $handler): void { $this->add('GET|POST', $pattern, $handler); }

    public function add(string $methods, string $pattern, $handler): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)(?::([^}]+))?\}#', '(?P<$1>$2)', str_replace('(?P<', '(?P<', $pattern)) . '$#u';
        $regex = preg_replace('#\(\?P<(\w+)>\)#', '(?P<$1>[^/]+)', $regex);
        foreach (explode('|', $methods) as $m) $this->routes[$m][] = [$regex, $handler];
    }

    public function dispatch(string $method, string $path): void
    {
        $path = '/' . trim(rawurldecode($path), '/');
        if ($method === 'HEAD') $method = 'GET';
        foreach ($this->routes[$method] ?? [] as [$regex, $handler]) {
            if (preg_match($regex, $path, $m)) {
                $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
                if ($method === 'POST') Csrf::verify();
                $this->call($handler, $params);
                return;
            }
        }
        // Method not allowed?
        foreach ($this->routes as $mth => $list) {
            if ($mth === $method) continue;
            foreach ($list as [$regex]) if (preg_match($regex, $path)) abort(405);
        }
        abort(404);
    }

    private function call($handler, array $params): void
    {
        if (is_callable($handler)) { $handler(...$params); return; }
        [$class, $method] = explode('@', $handler);
        $obj = new $class();
        $obj->$method(...array_values($params));
    }
}
