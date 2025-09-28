<?php

declare(strict_types=1);

namespace Semantica\Core\Console;

/**
 * Interface para comandos CLI
 * 
 * @author Augusto Kussema
 * @since 28 de setembro de 2025
 */
interface CommandInterface
{
    /**
     * Executa o comando
     * 
     * @param array $args Argumentos do comando
     * @return int Código de saída (0 = sucesso, != 0 = erro)
     */
    public function execute(array $args): int;

    /**
     * Obtém a descrição do comando
     * 
     * @return string
     */
    public function getDescription(): string;
}