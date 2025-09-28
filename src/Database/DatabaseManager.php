<?php

declare(strict_types=1);

namespace Semantica\Core\Database;

use Semantica\Core\Config\ConfigManager;
use PDO;
use PDOException;

/**
 * Gerenciador de múltiplas conexões de banco de dados
 * 
 * Suporta conexões simultâneas com diferentes SGBDs
 * usando PDO e configuração externa
 * 
 * @author Augusto Kussema
 * @since 28 de setembro de 2025
 */
class DatabaseManager
{
    private array $conexoes = [];
    private string $conexaoPadrao;

    /**
     * Construtor do gerenciador de banco de dados
     * 
     * @param ConfigManager $config Gerenciador de configuração
     */
    public function __construct(private ConfigManager $config)
    {
        $this->conexaoPadrao = $this->config->get('database.padrao', 'principal');
        $this->inicializarConexoes();
    }

    /**
     * Inicializa as conexões configuradas
     * 
     * @return void
     */
    private function inicializarConexoes(): void
    {
        $configuracoes = $this->config->get('database.conexoes', []);
        
        foreach ($configuracoes as $nome => $config) {
            $this->adicionarConexao($nome, $config);
        }
    }

    /**
     * Adiciona uma nova conexão
     * 
     * @param string $nome Nome da conexão
     * @param array $config Configuração da conexão
     * @return void
     */
    public function adicionarConexao(string $nome, array $config): void
    {
        $this->conexoes[$nome] = [
            'config' => $config,
            'instancia' => null,
            'ativa' => false
        ];
    }

    /**
     * Obtém uma conexão pelo nome
     * 
     * @param string|null $nome Nome da conexão (null para padrão)
     * @return PDO
     */
    public function getConexao(?string $nome = null): PDO
    {
        $nome = $nome ?? $this->conexaoPadrao;
        
        if (!isset($this->conexoes[$nome])) {
            throw new \InvalidArgumentException("Conexão '{$nome}' não foi configurada");
        }

        if ($this->conexoes[$nome]['instancia'] === null) {
            $this->conexoes[$nome]['instancia'] = $this->criarConexao($this->conexoes[$nome]['config']);
            $this->conexoes[$nome]['ativa'] = true;
        }

        return $this->conexoes[$nome]['instancia'];
    }

    /**
     * Cria uma nova instância de conexão PDO
     * 
     * @param array $config Configuração da conexão
     * @return PDO
     */
    private function criarConexao(array $config): PDO
    {
        $dsn = $this->construirDsn($config);
        $opcoes = $this->obterOpcoesPdo($config);

        try {
            $pdo = new PDO(
                $dsn,
                $config['usuario'] ?? '',
                $config['senha'] ?? '',
                $opcoes
            );
            
            // Configurações adicionais
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
            return $pdo;
        } catch (PDOException $e) {
            throw new \RuntimeException("Falha ao conectar com o banco de dados: " . $e->getMessage());
        }
    }

    /**
     * Constrói a DSN para a conexão
     * 
     * @param array $config Configuração da conexão
     * @return string
     */
    private function construirDsn(array $config): string
    {
        $driver = $config['driver'] ?? 'mysql';
        
        return match ($driver) {
            'mysql' => sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $config['host'] ?? 'localhost',
                $config['porta'] ?? 3306,
                $config['database'],
                $config['charset'] ?? 'utf8mb4'
            ),
            'pgsql' => sprintf(
                'pgsql:host=%s;port=%d;dbname=%s',
                $config['host'] ?? 'localhost',
                $config['porta'] ?? 5432,
                $config['database']
            ),
            'sqlite' => sprintf(
                'sqlite:%s',
                $config['database']
            ),
            default => throw new \InvalidArgumentException("Driver '{$driver}' não suportado")
        };
    }

    /**
     * Obtém as opções do PDO
     * 
     * @param array $config Configuração da conexão
     * @return array
     */
    private function obterOpcoesPdo(array $config): array
    {
        return array_merge([
            PDO::ATTR_TIMEOUT => 30,
            PDO::ATTR_PERSISTENT => false,
        ], $config['opcoes'] ?? []);
    }

    /**
     * Executa uma query e retorna os resultados
     * 
     * @param string $sql Query SQL
     * @param array $parametros Parâmetros da query
     * @param string|null $conexao Nome da conexão
     * @return array
     */
    public function buscar(string $sql, array $parametros = [], ?string $conexao = null): array
    {
        $pdo = $this->getConexao($conexao);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($parametros);
        
        return $stmt->fetchAll();
    }

    /**
     * Executa uma query e retorna o primeiro resultado
     * 
     * @param string $sql Query SQL
     * @param array $parametros Parâmetros da query
     * @param string|null $conexao Nome da conexão
     * @return array|null
     */
    public function buscarUm(string $sql, array $parametros = [], ?string $conexao = null): ?array
    {
        $resultado = $this->buscar($sql, $parametros, $conexao);
        return $resultado[0] ?? null;
    }

    /**
     * Executa uma query de inserção/atualização/exclusão
     * 
     * @param string $sql Query SQL
     * @param array $parametros Parâmetros da query
     * @param string|null $conexao Nome da conexão
     * @return int Número de linhas afetadas
     */
    public function executar(string $sql, array $parametros = [], ?string $conexao = null): int
    {
        $pdo = $this->getConexao($conexao);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($parametros);
        
        return $stmt->rowCount();
    }

    /**
     * Inicia uma transação
     * 
     * @param string|null $conexao Nome da conexão
     * @return bool
     */
    public function iniciarTransacao(?string $conexao = null): bool
    {
        return $this->getConexao($conexao)->beginTransaction();
    }

    /**
     * Confirma uma transação
     * 
     * @param string|null $conexao Nome da conexão
     * @return bool
     */
    public function confirmarTransacao(?string $conexao = null): bool
    {
        return $this->getConexao($conexao)->commit();
    }

    /**
     * Desfaz uma transação
     * 
     * @param string|null $conexao Nome da conexão
     * @return bool
     */
    public function desfazerTransacao(?string $conexao = null): bool
    {
        return $this->getConexao($conexao)->rollBack();
    }

    /**
     * Lista todas as conexões configuradas
     * 
     * @return array
     */
    public function listarConexoes(): array
    {
        return array_keys($this->conexoes);
    }

    /**
     * Verifica se uma conexão está ativa
     * 
     * @param string $nome Nome da conexão
     * @return bool
     */
    public function conexaoAtiva(string $nome): bool
    {
        return $this->conexoes[$nome]['ativa'] ?? false;
    }

    /**
     * Fecha uma conexão específica
     * 
     * @param string $nome Nome da conexão
     * @return void
     */
    public function fecharConexao(string $nome): void
    {
        if (isset($this->conexoes[$nome])) {
            $this->conexoes[$nome]['instancia'] = null;
            $this->conexoes[$nome]['ativa'] = false;
        }
    }

    /**
     * Fecha todas as conexões
     * 
     * @return void
     */
    public function fecharTodasConexoes(): void
    {
        foreach (array_keys($this->conexoes) as $nome) {
            $this->fecharConexao($nome);
        }
    }
}