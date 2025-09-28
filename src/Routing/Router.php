<?php

declare(strict_types=1);

namespace Semantica\Core\Routing;

use Semantica\Core\Http\Request;
use Semantica\Core\Http\Response;

/**
 * Modern router with fluent interface
 * 
 * @author Augusto Kussema
 * @since 28 de setembro de 2025
 */
class Router
{
    private array $routes = [];
    private array $namedRoutes = [];
    private array $groupStack = [];

    /**
     * Register GET route
     */
    public function get(string $uri, mixed $action): Route
    {
        return $this->addRoute('GET', $uri, $action);
    }

    /**
     * Register POST route
     */
    public function post(string $uri, mixed $action): Route
    {
        return $this->addRoute('POST', $uri, $action);
    }

    /**
     * Register PUT route
     */
    public function put(string $uri, mixed $action): Route
    {
        return $this->addRoute('PUT', $uri, $action);
    }

    /**
     * Register DELETE route
     */
    public function delete(string $uri, mixed $action): Route
    {
        return $this->addRoute('DELETE', $uri, $action);
    }

    /**
     * Register PATCH route
     */
    public function patch(string $uri, mixed $action): Route
    {
        return $this->addRoute('PATCH', $uri, $action);
    }

    /**
     * Register OPTIONS route
     */
    public function options(string $uri, mixed $action): Route
    {
        return $this->addRoute('OPTIONS', $uri, $action);
    }

    /**
     * Register route for multiple methods
     */
    public function match(array $methods, string $uri, mixed $action): array
    {
        $routes = [];
        foreach ($methods as $method) {
            $routes[] = $this->addRoute(strtoupper($method), $uri, $action);
        }
        return $routes;
    }

    /**
     * Register route for any method
     */
    public function any(string $uri, mixed $action): array
    {
        return $this->match(['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'OPTIONS'], $uri, $action);
    }

    /**
     * Create route group
     */
    public function group(array $attributes, \Closure $callback): void
    {
        $this->groupStack[] = $attributes;
        $callback($this);
        array_pop($this->groupStack);
    }

    /**
     * Add route to collection
     */
    private function addRoute(string $method, string $uri, mixed $action): Route
    {
        $uri = $this->applyGroupPrefix($uri);
        $route = new Route($method, $uri, $action);
        
        // Apply group middleware
        if ($middleware = $this->getGroupMiddleware()) {
            $route->middleware($middleware);
        }

        $this->routes[] = $route;
        return $route;
    }

    /**
     * Apply group prefix to URI
     */
    private function applyGroupPrefix(string $uri): string
    {
        $prefix = '';
        foreach ($this->groupStack as $group) {
            if (isset($group['prefix'])) {
                $prefix .= '/' . trim($group['prefix'], '/');
            }
        }
        
        return rtrim($prefix . '/' . ltrim($uri, '/'), '/') ?: '/';
    }

    /**
     * Get group middleware
     */
    private function getGroupMiddleware(): array
    {
        $middleware = [];
        foreach ($this->groupStack as $group) {
            if (isset($group['middleware'])) {
                $middleware = array_merge($middleware, is_array($group['middleware']) ? $group['middleware'] : [$group['middleware']]);
            }
        }
        return $middleware;
    }

    /**
     * Dispatch request to route
     */
    public function dispatch(Request $request): Response
    {
        $method = $request->getMethod();
        $uri = $request->getPath();

        foreach ($this->routes as $route) {
            if ($route->matches($method, $uri)) {
                $parameters = $route->getParameters($uri);
                return $this->callRoute($route, $request, $parameters);
            }
        }

        return Response::notFound();
    }

    /**
     * Call route action
     */
    private function callRoute(Route $route, Request $request, array $parameters): Response
    {
        $action = $route->getAction();

        if (is_callable($action)) {
            $result = $action($request, ...$parameters);
        } elseif (is_string($action)) {
            $result = $this->callControllerAction($action, $request, $parameters);
        } else {
            throw new \InvalidArgumentException('Invalid route action');
        }

        if ($result instanceof Response) {
            return $result;
        }

        if (is_string($result)) {
            return new Response($result);
        }

        if (is_array($result) || is_object($result)) {
            return Response::json($result);
        }

        return new Response((string) $result);
    }

    /**
     * Call controller action
     */
    private function callControllerAction(string $action, Request $request, array $parameters): mixed
    {
        if (!str_contains($action, '@')) {
            throw new \InvalidArgumentException("Invalid controller action format: {$action}");
        }

        [$controllerClass, $method] = explode('@', $action, 2);

        // Add namespace if not present
        if (!str_contains($controllerClass, '\\')) {
            $controllerClass = 'App\\Controllers\\' . $controllerClass;
        }

        if (!class_exists($controllerClass)) {
            throw new \RuntimeException("Controller not found: {$controllerClass}");
        }

        $controller = new $controllerClass();

        if (!method_exists($controller, $method)) {
            throw new \RuntimeException("Method not found: {$controllerClass}@{$method}");
        }

        return $controller->$method($request, ...$parameters);
    }

    /**
     * Get all registered routes
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }

    /**
     * Generate URL for named route
     */
    public function url(string $name, array $parameters = []): string
    {
        foreach ($this->routes as $route) {
            if ($route->getName() === $name) {
                $uri = $route->getUri();
                
                // Replace parameters
                foreach ($parameters as $key => $value) {
                    $uri = str_replace('{' . $key . '}', (string) $value, $uri);
                }
                
                return $uri;
            }
        }

        throw new \InvalidArgumentException("Route [{$name}] not found");
    }
}