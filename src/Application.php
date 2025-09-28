<?php

declare(strict_types=1);

namespace Semantica\Core;

use Semantica\Core\Database\DatabaseManager;
use Semantica\Core\Template\TemplateManager;
use Semantica\Core\Routing\Router;
use Semantica\Core\Http\Request;
use Semantica\Core\Http\Response;
use Semantica\Core\Config\ConfigManager;
use Semantica\Core\Container\Container;

/**
 * Main application class for Semantica Framework
 * 
 * Responsible for initializing and managing all framework components
 * 
 * @author Augusto Kussema
 * @since 28 de setembro de 2025
 */
class Application extends Container
{
    private ConfigManager $config;
    private DatabaseManager $database;
    private TemplateManager $template;
    private Router $router;
    private static ?Application $instance = null;
    private array $providers = [];
    private bool $booted = false;

    /**
     * Application constructor
     * 
     * @param string $basePath Base path of the application
     */
    public function __construct(private string $basePath)
    {
        self::$instance = $this;
        $this->registerBaseBindings();
        $this->initializeComponents();
    }

    /**
     * Obtém a instância única da aplicação
     * 
     * @return Application
     */
    public static function getInstance(): Application
    {
        if (self::$instance === null) {
            throw new \RuntimeException('Aplicação não foi inicializada');
        }
        
        return self::$instance;
    }

    /**
     * Register base bindings
     */
    private function registerBaseBindings(): void
    {
        $this->instance('app', $this);
        $this->instance(Application::class, $this);
    }

    /**
     * Initialize all framework components
     */
    private function initializeComponents(): void
    {
        $this->config = new ConfigManager($this->basePath);
        $this->database = new DatabaseManager($this->config);
        $this->template = new TemplateManager($this->basePath, $this->config);
        $this->router = new Router();
        
        // Bind components to container
        $this->instance('config', $this->config);
        $this->instance('db', $this->database);
        $this->instance('template', $this->template);
        $this->instance('router', $this->router);
    }

    /**
     * Run the application
     */
    public function run(): void
    {
        try {
            $request = Request::createFromGlobals();
            $response = $this->router->dispatch($request);
            $response->send();
        } catch (\Throwable $e) {
            $this->handleError($e);
        }
    }

    /**
     * Boot the application
     */
    public function boot(): void
    {
        if ($this->booted) {
            return;
        }

        foreach ($this->providers as $provider) {
            if (method_exists($provider, 'boot')) {
                $provider->boot();
            }
        }

        $this->booted = true;
    }

    /**
     * Handle application errors
     */
    private function handleError(\Throwable $error): void
    {
        $response = new Response();
        
        if ($this->config->get('app.debug', false)) {
            $response->setContent($error->getMessage() . "\n" . $error->getTraceAsString());
        } else {
            $response->setContent('Internal Server Error');
        }
        
        $response->setStatusCode(500);
        $response->send();
    }

    /**
     * Obtém o gerenciador de configuração
     * 
     * @return ConfigManager
     */
    public function getConfig(): ConfigManager
    {
        return $this->config;
    }

    /**
     * Obtém o gerenciador de banco de dados
     * 
     * @return DatabaseManager
     */
    public function getDatabase(): DatabaseManager
    {
        return $this->database;
    }

    /**
     * Obtém o gerenciador de templates
     * 
     * @return TemplateManager
     */
    public function getTemplate(): TemplateManager
    {
        return $this->template;
    }

    /**
     * Obtém o roteador
     * 
     * @return Router
     */
    public function getRouter(): Router
    {
        return $this->router;
    }

    /**
     * Obtém o caminho base da aplicação
     * 
     * @return string
     */
    public function getBasePath(): string
    {
        return $this->basePath;
    }
}