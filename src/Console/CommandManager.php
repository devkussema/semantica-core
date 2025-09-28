<?php

declare(strict_types=1);

namespace Semantica\Core\Console;

/**
 * Gerenciador de comandos CLI
 * 
 * @author Augusto Kussema
 * @since 28 de setembro de 2025
 */
class CommandManager
{
    private array $commands = [];

    /**
     * Registra um comando
     * 
     * @param string $name Nome do comando
     * @param CommandInterface $command Instância do comando
     * @return void
     */
    public function register(string $name, CommandInterface $command): void
    {
        $this->commands[$name] = $command;
    }

    /**
     * Executa um comando
     * 
     * @param array $argv Argumentos da linha de comando
     * @return int Código de saída
     */
    public function run(array $argv): int
    {
        array_shift($argv); // Remove o nome do script

        if (empty($argv)) {
            $this->showHelp();
            return 0;
        }

        $commandName = array_shift($argv);

        if (!isset($this->commands[$commandName])) {
            echo "Comando '{$commandName}' não encontrado.\n";
            $this->showHelp();
            return 1;
        }

        try {
            return $this->commands[$commandName]->execute($argv);
        } catch (\Exception $e) {
            echo "Erro ao executar comando: " . $e->getMessage() . "\n";
            return 1;
        }
    }

    /**
     * Mostra a ajuda com todos os comandos disponíveis
     * 
     * @return void
     */
    private function showHelp(): void
    {
        echo "Framework Semântica - Comandos disponíveis:\n\n";
        
        foreach ($this->commands as $name => $command) {
            echo "  {$name} - {$command->getDescription()}\n";
        }
        
        echo "\n";
    }

    /**
     * Lista todos os comandos registrados
     * 
     * @return array
     */
    public function getCommands(): array
    {
        return array_keys($this->commands);
    }
}