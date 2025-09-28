<?php

declare(strict_types=1);

namespace Semantica\Core\Http;

/**
 * Classe para representar uma resposta HTTP
 * 
 * @author Augusto Kussema
 * @since 28 de setembro de 2025
 */
class Response
{
    private string $content = '';
    private int $statusCode = 200;
    private array $headers = [];

    private const STATUS_TEXTS = [
        200 => 'OK',
        201 => 'Created',
        204 => 'No Content',
        301 => 'Moved Permanently',
        302 => 'Found',
        400 => 'Bad Request',
        401 => 'Unauthorized',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        500 => 'Internal Server Error',
        503 => 'Service Unavailable',
    ];

    /**
     * Construtor da resposta
     * 
     * @param string $content Conteúdo da resposta
     * @param int $statusCode Código de status HTTP
     * @param array $headers Headers da resposta
     */
    public function __construct(string $content = '', int $statusCode = 200, array $headers = [])
    {
        $this->content = $content;
        $this->statusCode = $statusCode;
        $this->headers = $headers;
    }

    /**
     * Define o conteúdo da resposta
     * 
     * @param string $content Conteúdo
     * @return self
     */
    public function setContent(string $content): self
    {
        $this->content = $content;
        return $this;
    }

    /**
     * Obtém o conteúdo da resposta
     * 
     * @return string
     */
    public function getContent(): string
    {
        return $this->content;
    }

    /**
     * Define o código de status HTTP
     * 
     * @param int $statusCode Código de status
     * @return self
     */
    public function setStatusCode(int $statusCode): self
    {
        $this->statusCode = $statusCode;
        return $this;
    }

    /**
     * Obtém o código de status HTTP
     * 
     * @return int
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Define um header
     * 
     * @param string $name Nome do header
     * @param string $value Valor do header
     * @return self
     */
    public function setHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    /**
     * Obtém um header
     * 
     * @param string $name Nome do header
     * @return string|null
     */
    public function getHeader(string $name): ?string
    {
        return $this->headers[$name] ?? null;
    }

    /**
     * Define múltiplos headers
     * 
     * @param array $headers Array de headers
     * @return self
     */
    public function setHeaders(array $headers): self
    {
        $this->headers = array_merge($this->headers, $headers);
        return $this;
    }

    /**
     * Obtém todos os headers
     * 
     * @return array
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * Envia a resposta
     * 
     * @return void
     */
    public function send(): void
    {
        $this->sendHeaders();
        $this->sendContent();
    }

    /**
     * Envia os headers HTTP
     * 
     * @return void
     */
    protected function sendHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        // Envia status code
        $statusText = self::STATUS_TEXTS[$this->statusCode] ?? 'Unknown';
        header("HTTP/1.1 {$this->statusCode} {$statusText}");

        // Envia headers personalizados
        foreach ($this->headers as $name => $value) {
            header("{$name}: {$value}");
        }
    }

    /**
     * Envia o conteúdo da resposta
     * 
     * @return void
     */
    protected function sendContent(): void
    {
        echo $this->content;
    }

    /**
     * Cria uma resposta JSON
     * 
     * @param mixed $data Dados para JSON
     * @param int $statusCode Código de status
     * @param array $headers Headers adicionais
     * @return static
     */
    public static function json(mixed $data, int $statusCode = 200, array $headers = []): static
    {
        $headers['Content-Type'] = 'application/json';
        
        return new static(
            json_encode($data, JSON_UNESCAPED_UNICODE),
            $statusCode,
            $headers
        );
    }

    /**
     * Cria uma resposta de redirecionamento
     * 
     * @param string $url URL de destino
     * @param int $statusCode Código de status (301 ou 302)
     * @return static
     */
    public static function redirect(string $url, int $statusCode = 302): static
    {
        return new static('', $statusCode, ['Location' => $url]);
    }

    /**
     * Cria uma resposta de erro 404
     * 
     * @param string $message Mensagem de erro
     * @return static
     */
    public static function notFound(string $message = 'Página não encontrada'): static
    {
        return new static($message, 404);
    }

    /**
     * Cria uma resposta de erro 500
     * 
     * @param string $message Mensagem de erro
     * @return static
     */
    public static function serverError(string $message = 'Erro interno do servidor'): static
    {
        return new static($message, 500);
    }
}