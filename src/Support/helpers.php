<?php

declare(strict_types=1);

/**
 * Helper functions - Similar ao Laravel
 * 
 * @author Augusto Kussema
 * @since 28 de setembro de 2025
 */

use Semantica\Core\Application;

if (!function_exists('app')) {
    /**
     * Get the application instance
     */
    function app(?string $abstract = null): mixed
    {
        $app = Application::getInstance();
        
        if ($abstract === null) {
            return $app;
        }
        
        return $app->make($abstract);
    }
}

if (!function_exists('env')) {
    /**
     * Get environment value
     */
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? getenv($key);
        
        if ($value === false) {
            return $default;
        }
        
        return match (strtolower($value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'empty', '(empty)' => '',
            'null', '(null)' => null,
            default => $value
        };
    }
}

if (!function_exists('config')) {
    /**
     * Get configuration value
     */
    function config(string $key, mixed $default = null): mixed
    {
        return app()->getConfig()->get($key, $default);
    }
}

if (!function_exists('base_path')) {
    /**
     * Get base path of application
     */
    function base_path(string $path = ''): string
    {
        $basePath = app()->getBasePath();
        return $path ? $basePath . DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : $basePath;
    }
}

if (!function_exists('app_path')) {
    /**
     * Get app path
     */
    function app_path(string $path = ''): string
    {
        return base_path('app' . ($path ? DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : ''));
    }
}

if (!function_exists('config_path')) {
    /**
     * Get config path
     */
    function config_path(string $path = ''): string
    {
        return base_path('config' . ($path ? DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : ''));
    }
}

if (!function_exists('storage_path')) {
    /**
     * Get storage path
     */
    function storage_path(string $path = ''): string
    {
        return base_path('storage' . ($path ? DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : ''));
    }
}

if (!function_exists('public_path')) {
    /**
     * Get public path
     */
    function public_path(string $path = ''): string
    {
        return base_path('public' . ($path ? DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : ''));
    }
}

if (!function_exists('template_path')) {
    /**
     * Get templates path
     */
    function template_path(string $path = ''): string
    {
        return base_path('templates' . ($path ? DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : ''));
    }
}

if (!function_exists('routes_path')) {
    /**
     * Get routes path
     */
    function routes_path(string $path = ''): string
    {
        return base_path('routes' . ($path ? DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : ''));
    }
}

if (!function_exists('database_path')) {
    /**
     * Get database path
     */
    function database_path(string $path = ''): string
    {
        return base_path('database' . ($path ? DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : ''));
    }
}

if (!function_exists('view')) {
    /**
     * Render a template
     */
    function view(string $template, array $data = []): string
    {
        return app()->getTemplate()->renderWithLayout($template, $data);
    }
}

if (!function_exists('response')) {
    /**
     * Create a response
     */
    function response(mixed $content = '', int $status = 200, array $headers = []): \Semantica\Core\Http\Response
    {
        if (is_array($content) || is_object($content)) {
            return \Semantica\Core\Http\Response::json($content, $status, $headers);
        }
        
        return new \Semantica\Core\Http\Response((string) $content, $status, $headers);
    }
}

if (!function_exists('redirect')) {
    /**
     * Create a redirect response
     */
    function redirect(string $url, int $status = 302): \Semantica\Core\Http\Response
    {
        return \Semantica\Core\Http\Response::redirect($url, $status);
    }
}

if (!function_exists('abort')) {
    /**
     * Abort with HTTP status
     */
    function abort(int $code, string $message = ''): never
    {
        $response = new \Semantica\Core\Http\Response($message ?: 'HTTP Error', $code);
        $response->send();
        exit();
    }
}

if (!function_exists('dd')) {
    /**
     * Dump and die (debug helper)
     */
    function dd(...$vars): never
    {
        foreach ($vars as $var) {
            var_dump($var);
        }
        exit(1);
    }
}

if (!function_exists('logger')) {
    /**
     * Log a message
     */
    function logger(string $message, string $level = 'info'): void
    {
        $logFile = storage_path('logs/app.log');
        $logDir = dirname($logFile);
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] {$level}: {$message}" . PHP_EOL;
        
        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
}