<?php

declare(strict_types=1);

namespace Semantica\Core\Http;

/**
 * Classe para representar uma requisição HTTP
 * 
 * @author Augusto Kussema
 * @since 28 de setembro de 2025
 */
class Request
{
    private array $get;
    private array $post;
    private array $files;
    private array $cookies;
    private array $server;
    private array $headers;

    /**
     * Construtor da requisição
     * 
     * @param array $get Dados GET
     * @param array $post Dados POST
     * @param array $files Arquivos enviados
     * @param array $cookies Cookies
     * @param array $server Dados do servidor
     */
    public function __construct(
        array $get = [],
        array $post = [],
        array $files = [],
        array $cookies = [],
        array $server = []
    ) {
        $this->get = $get;
        $this->post = $post;
        $this->files = $files;
        $this->cookies = $cookies;
        $this->server = $server;
        $this->headers = $this->extrairHeaders();
    }

    /**
     * Cria uma instância a partir das variáveis globais
     * 
     * @return static
     */
    public static function createFromGlobals(): static
    {
        return new static($_GET, $_POST, $_FILES, $_COOKIE, $_SERVER);
    }

    /**
     * Obtém o método HTTP
     * 
     * @return string
     */
    public function getMethod(): string
    {
        return strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
    }

    /**
     * Obtém a URI da requisição
     * 
     * @return string
     */
    public function getUri(): string
    {
        return $this->server['REQUEST_URI'] ?? '/';
    }

    /**
     * Obtém o caminho da URI (sem query string)
     * 
     * @return string
     */
    public function getPath(): string
    {
        $uri = $this->getUri();
        return parse_url($uri, PHP_URL_PATH) ?: '/';
    }

    /**
     * Obtém um parâmetro GET
     * 
     * @param string $chave Nome do parâmetro
     * @param mixed $padrao Valor padrão
     * @return mixed
     */
    public function get(string $chave, mixed $padrao = null): mixed
    {
        return $this->get[$chave] ?? $padrao;
    }

    /**
     * Obtém um parâmetro POST
     * 
     * @param string $chave Nome do parâmetro
     * @param mixed $padrao Valor padrão
     * @return mixed
     */
    public function post(string $chave, mixed $padrao = null): mixed
    {
        return $this->post[$chave] ?? $padrao;
    }

    /**
     * Obtém um parâmetro de qualquer origem (POST, GET)
     * 
     * @param string $chave Nome do parâmetro
     * @param mixed $padrao Valor padrão
     * @return mixed
     */
    public function input(string $chave, mixed $padrao = null): mixed
    {
        return $this->post($chave) ?? $this->get($chave) ?? $padrao;
    }

    /**
     * Obtém um arquivo enviado
     * 
     * @param string $chave Nome do campo de arquivo
     * @return array|null
     */
    public function file(string $chave): ?array
    {
        return $this->files[$chave] ?? null;
    }

    /**
     * Obtém um cookie
     * 
     * @param string $chave Nome do cookie
     * @param mixed $padrao Valor padrão
     * @return mixed
     */
    public function cookie(string $chave, mixed $padrao = null): mixed
    {
        return $this->cookies[$chave] ?? $padrao;
    }

    /**
     * Obtém um header
     * 
     * @param string $chave Nome do header
     * @param mixed $padrao Valor padrão
     * @return mixed
     */
    public function header(string $chave, mixed $padrao = null): mixed
    {
        $chave = strtolower($chave);
        return $this->headers[$chave] ?? $padrao;
    }

    /**
     * Verifica se é uma requisição AJAX
     * 
     * @return bool
     */
    public function isAjax(): bool
    {
        return $this->header('x-requested-with') === 'XMLHttpRequest';
    }

    /**
     * Verifica se é uma requisição JSON
     * 
     * @return bool
     */
    public function isJson(): bool
    {
        return str_contains($this->header('content-type', ''), 'application/json');
    }

    /**
     * Obtém o IP do cliente
     * 
     * @return string
     */
    public function getClientIp(): string
    {
        return $this->server['HTTP_X_FORWARDED_FOR'] 
            ?? $this->server['HTTP_CLIENT_IP'] 
            ?? $this->server['REMOTE_ADDR'] 
            ?? '0.0.0.0';
    }

    /**
     * Obtém o User-Agent
     * 
     * @return string
     */
    public function getUserAgent(): string
    {
        return $this->server['HTTP_USER_AGENT'] ?? '';
    }

    /**
     * Extrai headers da requisição
     * 
     * @return array
     */
    private function extrairHeaders(): array
    {
        $headers = [];
        
        foreach ($this->server as $chave => $valor) {
            if (str_starts_with($chave, 'HTTP_')) {
                $header = strtolower(str_replace('_', '-', substr($chave, 5)));
                $headers[$header] = $valor;
            }
        }
        
        return $headers;
    }

    /**
     * Obtém todos os dados da requisição
     * 
     * @return array
     */
    public function all(): array
    {
        return array_merge($this->get, $this->post);
    }
}