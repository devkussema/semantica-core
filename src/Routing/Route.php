<?php

declare(strict_types=1);

namespace Semantica\Core\Routing;

/**
 * Route class for better OOP routing
 * 
 * @author Augusto Kussema
 * @since 28 de setembro de 2025
 */
class Route
{
    private array $middleware = [];
    private ?string $name = null;
    private array $wheres = [];

    public function __construct(
        private string $method,
        private string $uri,
        private mixed $action
    ) {}

    /**
     * Set route name
     */
    public function name(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    /**
     * Add middleware
     */
    public function middleware(string|array $middleware): self
    {
        $this->middleware = array_merge($this->middleware, is_array($middleware) ? $middleware : [$middleware]);
        return $this;
    }

    /**
     * Add parameter constraint
     */
    public function where(string $parameter, string $pattern): self
    {
        $this->wheres[$parameter] = $pattern;
        return $this;
    }

    /**
     * Get route method
     */
    public function getMethod(): string
    {
        return $this->method;
    }

    /**
     * Get route URI
     */
    public function getUri(): string
    {
        return $this->uri;
    }

    /**
     * Get route action
     */
    public function getAction(): mixed
    {
        return $this->action;
    }

    /**
     * Get route name
     */
    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * Get middleware
     */
    public function getMiddleware(): array
    {
        return $this->middleware;
    }

    /**
     * Get where constraints
     */
    public function getWheres(): array
    {
        return $this->wheres;
    }

    /**
     * Check if route matches request
     */
    public function matches(string $method, string $uri): bool
    {
        if ($this->method !== $method) {
            return false;
        }

        $pattern = $this->compilePattern();
        return (bool) preg_match($pattern, $uri);
    }

    /**
     * Get route parameters from URI
     */
    public function getParameters(string $uri): array
    {
        $pattern = $this->compilePattern();
        preg_match($pattern, $uri, $matches);
        array_shift($matches); // Remove full match
        return $matches;
    }

    /**
     * Compile route pattern to regex
     */
    private function compilePattern(): string
    {
        $pattern = $this->uri;
        
        // Replace parameter placeholders with regex groups
        $pattern = preg_replace_callback('/\{([^}]+)\}/', function ($matches) {
            $parameter = $matches[1];
            $constraint = $this->wheres[$parameter] ?? '[^/]+';
            return "($constraint)";
        }, $pattern);

        return '#^' . $pattern . '$#';
    }
}