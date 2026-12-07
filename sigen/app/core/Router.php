<?php
declare(strict_types=1);

/**
 * Recebe a rota informada na URL, verifica se ela existe
 * e chama a ação correspondente do controller.
 *
 * Exemplo: ?rota=produtos/editar -> ProdutoController::acaoEditar()
 *
 * Algumas verificações de segurança:
 * - Só permite acessar os controllers cadastrados;
 * - Só chama métodos que começam com "acao";
 * - Exige login para acessar as páginas internas;
 * - Confere o token CSRF em todas as requisições POST.
 */
class Router
{
    /** Lista dos controllers disponíveis no sistema. */
    private const CONTROLLERS = [
        'auth'          => 'AuthController',
        'dashboard'     => 'DashboardController',
        'usuarios'      => 'UsuarioController',
        'categorias'    => 'CategoriaController',
        'produtos'      => 'ProdutoController',
        'movimentacoes' => 'MovimentacaoController',
        'vendas'        => 'VendaController',
        'documentos'    => 'DocumentoController',
        'empresa'       => 'EmpresaController',
        'diagnostico'   => 'DiagnosticoController',
    ];

    /** Controllers que podem ser acessados sem login. */
    private const PUBLICOS = ['auth'];

    private const ROTA_PADRAO = 'dashboard/index';

    public function despachar(): void
    {
        $rota = $_GET['rota'] ?? self::ROTA_PADRAO;

        // Aceita apenas "nome" ou "nome/acao", só com letras minúsculas.
        if (!is_string($rota) || !preg_match('#^[a-z]+(/[a-z]+)?$#', $rota)) {
            self::naoEncontrada('formato de rota inválido');
            return;
        }

        $partes = explode('/', $rota);
        $nome   = $partes[0];
        $acao   = $partes[1] ?? 'index';

        if (!isset(self::CONTROLLERS[$nome])) {
            self::naoEncontrada("módulo \"$nome\" não existe");
            return;
        }

        // Confere se o usuário está logado e continua ativo.
        if (!in_array($nome, self::PUBLICOS, true) && !Auth::revalidar()) {
            header('Location: ' . url('auth/login'));
            return;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !Csrf::validar()) {
            self::erro(
                419,
                'Formulário expirado',
                'Não foi possível confirmar a origem do formulário. Volte à página anterior, atualize-a e tente novamente.'
            );
            return;
        }

        $classe     = self::CONTROLLERS[$nome];
        $controller = new $classe();
        $metodo     = 'acao' . ucfirst($acao);

        if (!method_exists($controller, $metodo) || !is_callable([$controller, $metodo])) {
            self::naoEncontrada("o módulo \"$nome\" não tem a ação \"$acao\"");
            return;
        }

        $controller->$metodo();
    }

    /** Retorna a lista de controllers cadastrados no sistema. */
    public static function controllers(): array
    {
        return self::CONTROLLERS;
    }

    /** Registra no log o motivo da rota não encontrada. */
    private static function naoEncontrada(string $motivo): void
    {
        error_log('[SIGEN] 404 do roteador: ' . $motivo . ' | pedido: ' . ($_SERVER['REQUEST_URI'] ?? ''));
        self::erro(404, 'Página não encontrada', 'O endereço acessado não existe.', $motivo);
    }

    /**
     * Exibe a página de erro sem precisar acessar o banco de dados.
     * O detalhe técnico só aparece quando app.debug está ativado.
     */
    public static function erro(int $codigo, string $titulo, string $mensagem, string $detalhe = ''): void
    {
        http_response_code($codigo);
        require RAIZ . '/app/views/erro.php';
    }
}