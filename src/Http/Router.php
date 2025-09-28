<?php

declare(strict_types=1);

namespace Semantica\Core\Http;

/**
 * Roteador simples para o framework
 * 
 * @author Augusto Kussema
 * @since 28 de setembro de 2025
 */
class Router
{
    private array $routes = [];

    /**
     * Adiciona uma rota GET
     * 
     * @param string $path Caminho da rota
     * @param callable|string $handler Manipulador da rota
     * @return void
     */
    public function get(string $path, callable|string $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    /**
     * Adiciona uma rota POST
     * 
     * @param string $path Caminho da rota
     * @param callable|string $handler Manipulador da rota
     * @return void
     */
    public function post(string $path, callable|string $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    /**
     * Adiciona uma rota PUT
     * 
     * @param string $path Caminho da rota
     * @param callable|string $handler Manipulador da rota
     * @return void
     */
    public function put(string $path, callable|string $handler): void
    {
        $this->addRoute('PUT', $path, $handler);
    }

    /**
     * Adiciona uma rota DELETE
     * 
     * @param string $path Caminho da rota
     * @param callable|string $handler Manipulador da rota
     * @return void
     */
    public function delete(string $path, callable|string $handler): void
    {
        $this->addRoute('DELETE', $path, $handler);
    }

    /**
     * Adiciona uma rota genérica
     * 
     * @param string $method Método HTTP
     * @param string $path Caminho da rota
     * @param callable|string $handler Manipulador da rota
     * @return void
     */
    private function addRoute(string $method, string $path, callable|string $handler): void
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $this->compilePath($path),
            'original_path' => $path,
            'handler' => $handler
        ];
    }

    /**
     * Compila um caminho de rota para regex
     * 
     * @param string $path Caminho original
     * @return string
     */
    private function compilePath(string $path): string
    {
        // Converte parâmetros {id} para grupos de captura
        $pattern = preg_replace('/\{([^}]+)\}/', '([^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    /**
     * Despacha uma requisição
     * 
     * @param Request $request Requisição HTTP
     * @return Response
     */
    public function dispatch(Request $request): Response
    {
        $method = $request->getMethod();
        $path = $request->getPath();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['path'], $path, $matches)) {
                array_shift($matches); // Remove a correspondência completa
                return $this->callHandler($route['handler'], $request, $matches);
            }
        }

        return Response::notFound();
    }

    /**
     * Chama o manipulador da rota
     * 
     * @param callable|string $handler Manipulador
     * @param Request $request Requisição
     * @param array $params Parâmetros da rota
     * @return Response
     */
    private function callHandler(callable|string $handler, Request $request, array $params): Response
    {
        if (is_callable($handler)) {
            $result = $handler($request, ...$params);
        } elseif (is_string($handler)) {
            $result = $this->callControllerAction($handler, $request, $params);
        } else {
            throw new \InvalidArgumentException('Manipulador de rota inválido');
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
     * Chama uma ação de controlador
     * 
     * @param string $handler String no formato 'Controller@action'
     * @param Request $request Requisição
     * @param array $params Parâmetros
     * @return mixed
     */
    private function callControllerAction(string $handler, Request $request, array $params): mixed
    {
        if (!str_contains($handler, '@')) {
            throw new \InvalidArgumentException("Formato de controlador inválido: {$handler}");
        }

        [$controllerClass, $action] = explode('@', $handler, 2);

        // Adiciona namespace se não estiver presente
        if (!str_contains($controllerClass, '\\')) {
            $controllerClass = 'App\\Controllers\\' . $controllerClass;
        }

        if (!class_exists($controllerClass)) {
            throw new \RuntimeException("Controlador não encontrado: {$controllerClass}");
        }

        $controller = new $controllerClass();

        if (!method_exists($controller, $action)) {
            throw new \RuntimeException("Ação não encontrada: {$controllerClass}@{$action}");
        }

        return $controller->$action($request, ...$params);
    }

    /**
     * Lista todas as rotas registradas
     * 
     * @return array
     */
    public function getRoutes(): array
    {
        return array_map(function ($route) {
            return [
                'method' => $route['method'],
                'path' => $route['original_path'],
                'handler' => is_string($route['handler']) ? $route['handler'] : 'Closure'
            ];
        }, $this->routes);
    }
}