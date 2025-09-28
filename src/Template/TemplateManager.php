<?php

declare(strict_types=1);

namespace Semantica\Core\Template;

use Semantica\Core\Config\ConfigManager;

/**
 * Gerenciador de templates dinâmico
 * 
 * Permite trocar temas/templates dinamicamente e desacopla
 * a lógica de negócio da visualização
 * 
 * @author Augusto Kussema
 * @since 28 de setembro de 2025
 */
class TemplateManager
{
    private string $temaAtivo;
    private string $caminhoTemplates;
    private array $variaveisGlobais = [];

    /**
     * Construtor do gerenciador de templates
     * 
     * @param string $basePath Caminho base da aplicação
     * @param ConfigManager $config Gerenciador de configuração
     */
    public function __construct(
        private string $basePath,
        private ConfigManager $config
    ) {
        $this->caminhoTemplates = $this->basePath . '/templates';
        $this->temaAtivo = $this->config->get('template.tema_padrao', 'default');
    }

    /**
     * Define o tema ativo
     * 
     * @param string $tema Nome do tema
     * @return self
     */
    public function setTema(string $tema): self
    {
        if (!$this->temaExiste($tema)) {
            throw new \InvalidArgumentException("Tema '{$tema}' não encontrado");
        }
        
        $this->temaAtivo = $tema;
        return $this;
    }

    /**
     * Obtém o tema ativo
     * 
     * @return string
     */
    public function getTemaAtivo(): string
    {
        return $this->temaAtivo;
    }

    /**
     * Verifica se um tema existe
     * 
     * @param string $tema Nome do tema
     * @return bool
     */
    public function temaExiste(string $tema): bool
    {
        return is_dir($this->caminhoTemplates . '/' . $tema);
    }

    /**
     * Renderiza um template
     * 
     * @param string $template Nome do template
     * @param array $dados Dados para o template
     * @return string
     */
    public function renderizar(string $template, array $dados = []): string
    {
        $caminhoTemplate = $this->obterCaminhoTemplate($template);
        
        if (!file_exists($caminhoTemplate)) {
            throw new \RuntimeException("Template '{$template}' não encontrado no tema '{$this->temaAtivo}'");
        }

        // Combina dados locais com variáveis globais
        $dadosCompletos = array_merge($this->variaveisGlobais, $dados);
        
        // Extrai variáveis para o escopo do template
        extract($dadosCompletos, EXTR_SKIP);
        
        ob_start();
        require $caminhoTemplate;
        return ob_get_clean();
    }

    /**
     * Renderiza um template com layout
     * 
     * @param string $template Nome do template
     * @param array $dados Dados para o template
     * @param string $layout Nome do layout (padrão: 'main')
     * @return string
     */
    public function renderizarComLayout(string $template, array $dados = [], string $layout = 'main'): string
    {
        $conteudo = $this->renderizar($template, $dados);
        
        $dadosLayout = array_merge($dados, [
            'conteudo' => $conteudo,
            'titulo' => $dados['titulo'] ?? 'Semântica Framework'
        ]);
        
        return $this->renderizar("layouts/{$layout}", $dadosLayout);
    }

    /**
     * Render template with layout (English method)
     * 
     * @param string $template Template name
     * @param array $data Template data
     * @param string $layout Layout name (default: 'main')
     * @return string
     */
    public function renderWithLayout(string $template, array $data = [], string $layout = 'main'): string
    {
        return $this->renderizarComLayout($template, $data, $layout);
    }

    /**
     * Define uma variável global para todos os templates
     * 
     * @param string $chave Nome da variável
     * @param mixed $valor Valor da variável
     * @return self
     */
    public function setVariavelGlobal(string $chave, mixed $valor): self
    {
        $this->variaveisGlobais[$chave] = $valor;
        return $this;
    }

    /**
     * Define múltiplas variáveis globais
     * 
     * @param array $variaveis Array associativo de variáveis
     * @return self
     */
    public function setVariaveisGlobais(array $variaveis): self
    {
        $this->variaveisGlobais = array_merge($this->variaveisGlobais, $variaveis);
        return $this;
    }

    /**
     * Obtém o caminho completo para um template
     * 
     * @param string $template Nome do template
     * @return string
     */
    private function obterCaminhoTemplate(string $template): string
    {
        $template = str_replace('.', '/', $template);
        return $this->caminhoTemplates . '/' . $this->temaAtivo . '/' . $template . '.php';
    }

    /**
     * Lista todos os temas disponíveis
     * 
     * @return array
     */
    public function listarTemas(): array
    {
        if (!is_dir($this->caminhoTemplates)) {
            return [];
        }

        $temas = [];
        $diretorios = scandir($this->caminhoTemplates);
        
        foreach ($diretorios as $diretorio) {
            if ($diretorio !== '.' && $diretorio !== '..' && is_dir($this->caminhoTemplates . '/' . $diretorio)) {
                $temas[] = $diretorio;
            }
        }
        
        return $temas;
    }

    /**
     * Inclui um parcial (partial)
     * 
     * @param string $partial Nome do parcial
     * @param array $dados Dados para o parcial
     * @return string
     */
    public function incluirParcial(string $partial, array $dados = []): string
    {
        return $this->renderizar("partials/{$partial}", $dados);
    }
}