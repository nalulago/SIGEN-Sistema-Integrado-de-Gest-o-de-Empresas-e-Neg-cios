<?php
declare(strict_types=1);

/**
 * Classe base dos controllers. Reúne funções usadas para carregar páginas,
 * redirecionar, receber dados e verificar permissões.
 */
abstract class Controller
{
    /** Carrega uma página interna com menu, conteúdo e rodapé. */
    protected function view(string $caminho, array $dados = []): void
    {
        $this->renderizar($caminho, $dados, 'cabecalho', 'rodape');
    }

    /** Carrega uma página pública, sem o menu do sistema. */
    protected function viewPublica(string $caminho, array $dados = []): void
    {
        $this->renderizar($caminho, $dados, 'cabecalho_publico', 'rodape_publico');
    }

    /**
     * Os dados enviados ficam disponíveis como variáveis dentro da view.
     * Os nomes com "_" são usados para evitar conflitos com essas variáveis.
     */
    private function renderizar(string $_caminho, array $_dados, string $_cabecalho, string $_rodape): void
    {
        $_arquivo = RAIZ . '/app/views/' . $_caminho . '.php';
        if (!is_file($_arquivo)) {
            throw new RuntimeException('View não encontrada: ' . $_caminho);
        }

        $mensagens = Sessao::lerFlash();
        extract($_dados, EXTR_SKIP);

        require RAIZ . '/app/views/layout/' . $_cabecalho . '.php';
        require $_arquivo;
        require RAIZ . '/app/views/layout/' . $_rodape . '.php';
    }

    /** Redireciona para outra rota e encerra a execução. */
    protected function redirecionar(string $rota, array $parametros = []): void
    {
        header('Location: ' . url($rota, $parametros));
        exit;
    }

    protected function ehPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    /**
     * Usado nas ações que alteram informações, como cadastrar, editar e cancelar.
     * Impede que essas ações sejam feitas por um acesso direto via GET.
     */
    protected function exigirPost(): void
    {
        if (!$this->ehPost()) {
            header('Allow: POST');
            Router::erro(405, 'Método não permitido', 'Esta ação só pode ser feita pelo formulário do sistema.');
            exit;
        }
    }

    /** Verifica se o usuário logado é administrador. */
    protected function exigirAdmin(): void
    {
        if (!Auth::ehAdmin()) {
            Router::erro(403, 'Acesso negado', 'Esta área é restrita a administradores.');
            exit;
        }
    }

    /** Registra o erro no log e mostra a página de registro não encontrado. */
    protected function naoEncontrado(): void
    {
        error_log('[SIGEN] registro não encontrado | empresa=' . Auth::empresaId() . ' | pedido: ' . ($_SERVER['REQUEST_URI'] ?? ''));
        Router::erro(404, 'Registro não encontrado', 'O registro solicitado não existe.', 'o id informado não existe nesta empresa');
        exit;
    }

    /** Lê um número inteiro positivo da URL. Retorna 0 se o valor for inválido. */
    protected function idDaUrl(string $chave = 'id'): int
    {
        $valor = $_GET[$chave] ?? '';
        return (is_string($valor) && preg_match('/^\d+$/', $valor)) ? (int) $valor : 0;
    }

    /** Lê um texto enviado pelo formulário e remove os espaços das pontas. */
    protected function post(string $chave): string
    {
        $valor = $_POST[$chave] ?? '';
        return is_string($valor) ? trim($valor) : '';
    }

    /** Lê um texto da URL e remove os espaços das pontas. */
    protected function consulta(string $chave): string
    {
        $valor = $_GET[$chave] ?? '';
        return is_string($valor) ? trim($valor) : '';
    }

    /** Confere se a data informada na URL está no formato AAAA-MM-DD. */
    protected function dataFiltro(string $chave): string
    {
        $texto = $this->consulta($chave);
        $data  = DateTime::createFromFormat('Y-m-d', $texto);
        return ($data !== false && $data->format('Y-m-d') === $texto) ? $texto : '';
    }
}