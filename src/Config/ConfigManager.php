<?php

declare(strict_types=1);

namespace Semantica\Core\Config;

/**
 * Gerenciador de configurações da aplicação
 * 
 * Carrega configurações de arquivos e variáveis de ambiente
 * 
 * @author Augusto Kussema
 * @since 28 de setembro de 2025
 */
class ConfigManager
{
    private array $configuracoes = [];

    /**
     * Construtor do gerenciador de configuração
     * 
     * @param string $basePath Caminho base da aplicação
     */
    public function __construct(private string $basePath)
    {
        $this->carregarConfiguracoes();
    }

    /**
     * Carrega todas as configurações
     * 
     * @return void
     */
    private function carregarConfiguracoes(): void
    {
        $this->carregarVariaveisAmbiente();
        $this->carregarArquivosConfiguracao();
    }

    /**
     * Carrega variáveis de ambiente do arquivo .env
     * 
     * @return void
     */
    private function carregarVariaveisAmbiente(): void
    {
        $arquivoEnv = $this->basePath . '/.env';
        
        if (!file_exists($arquivoEnv)) {
            return;
        }

        $linhas = file($arquivoEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($linhas as $linha) {
            if (strpos(trim($linha), '#') === 0) {
                continue; // Pula comentários
            }

            if (strpos($linha, '=') !== false) {
                [$chave, $valor] = explode('=', $linha, 2);
                $_ENV[trim($chave)] = trim($valor, '"\'');
            }
        }
    }

    /**
     * Carrega arquivos de configuração da pasta config/
     * 
     * @return void
     */
    private function carregarArquivosConfiguracao(): void
    {
        $caminhoConfig = $this->basePath . '/config';
        
        if (!is_dir($caminhoConfig)) {
            return;
        }

        $arquivos = glob($caminhoConfig . '/*.php');
        
        foreach ($arquivos as $arquivo) {
            $nome = basename($arquivo, '.php');
            $configuracao = require $arquivo;
            
            if (is_array($configuracao)) {
                $this->configuracoes[$nome] = $configuracao;
            }
        }
    }

    /**
     * Obtém um valor de configuração
     * 
     * @param string $chave Chave da configuração (ex: 'app.debug' ou 'database.host')
     * @param mixed $padrao Valor padrão se a chave não existir
     * @return mixed
     */
    public function get(string $chave, mixed $padrao = null): mixed
    {
        // Verifica primeiro nas variáveis de ambiente
        $chaveEnv = strtoupper(str_replace('.', '_', $chave));
        if (isset($_ENV[$chaveEnv])) {
            return $this->converterTipo($_ENV[$chaveEnv]);
        }

        // Depois nos arquivos de configuração
        $partes = explode('.', $chave);
        $valor = $this->configuracoes;

        foreach ($partes as $parte) {
            if (is_array($valor) && array_key_exists($parte, $valor)) {
                $valor = $valor[$parte];
            } else {
                return $padrao;
            }
        }

        return $valor;
    }

    /**
     * Define um valor de configuração
     * 
     * @param string $chave Chave da configuração
     * @param mixed $valor Valor da configuração
     * @return void
     */
    public function set(string $chave, mixed $valor): void
    {
        $partes = explode('.', $chave);
        $referencia = &$this->configuracoes;

        foreach ($partes as $i => $parte) {
            if ($i === count($partes) - 1) {
                $referencia[$parte] = $valor;
            } else {
                if (!isset($referencia[$parte]) || !is_array($referencia[$parte])) {
                    $referencia[$parte] = [];
                }
                $referencia = &$referencia[$parte];
            }
        }
    }

    /**
     * Verifica se uma configuração existe
     * 
     * @param string $chave Chave da configuração
     * @return bool
     */
    public function has(string $chave): bool
    {
        return $this->get($chave) !== null;
    }

    /**
     * Obtém todas as configurações
     * 
     * @return array
     */
    public function all(): array
    {
        return $this->configuracoes;
    }

    /**
     * Converte string para tipo apropriado
     * 
     * @param string $valor Valor a ser convertido
     * @return mixed
     */
    private function converterTipo(string $valor): mixed
    {
        return match (strtolower($valor)) {
            'true', '1', 'yes', 'on' => true,
            'false', '0', 'no', 'off' => false,
            'null', 'nil' => null,
            default => is_numeric($valor) ? (int) $valor : $valor
        };
    }
}