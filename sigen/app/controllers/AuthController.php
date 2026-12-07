<?php
declare(strict_types=1);

class AuthController extends Controller
{
    /** Mostra a tela de login e verifica os dados informados. */
    public function acaoLogin(): void
    {
        if (Auth::logado()) {
            $this->redirecionar('dashboard/index');
        }

        if (!$this->ehPost()) {
            $this->viewPublica('auth/login', ['titulo' => 'Entrar', 'email' => '', 'erro' => '']);
            return;
        }

        $email = mb_strtolower($this->post('email'));
        $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';   // Não usar trim na senha

        $v = new Validador($_POST);
        $v->obrigatorio('email', 'E-mail')->obrigatorio('senha', 'Senha');
        if (!$v->valido()) {
            $this->viewPublica('auth/login', ['titulo' => 'Entrar', 'email' => $email, 'erro' => 'Informe o e-mail e a senha.']);
            return;
        }

        $usuario = UsuarioDAO::buscarParaLogin($email);
        $senhaCorreta = $usuario !== null && password_verify($senha, $usuario->senha_hash);

        // Mostra a mesma mensagem caso o e-mail ou a senha estejam errados.
        if (!$senhaCorreta) {
            $this->viewPublica('auth/login', ['titulo' => 'Entrar', 'email' => $email, 'erro' => 'E-mail ou senha incorretos.']);
            return;
        }

        if ((int) $usuario->ativo !== 1) {
            $this->viewPublica('auth/login', [
                'titulo' => 'Entrar',
                'email'  => $email,
                'erro'   => 'Este usuário está inativo. Procure um administrador.',
            ]);
            return;
        }

        Auth::entrar($usuario);
        Sessao::flash('sucesso', 'Bem-vindo(a), ' . $usuario->nome . '.');
        $this->redirecionar('dashboard/index');
    }

    /**
     * Faz o cadastro de uma nova empresa junto com seu primeiro administrador.
     * Os dois cadastros são feitos na mesma transação.
     */
    public function acaoCadastro(): void
    {
        if (Auth::logado()) {
            $this->redirecionar('dashboard/index');
        }

        if (!$this->ehPost()) {
            $this->formularioCadastro([], []);
            return;
        }

        $v = new Validador($_POST);
        $v->obrigatorio('empresa_nome', 'Nome da empresa')->tamanho('empresa_nome', 'Nome da empresa', 2, 120);
        $v->cnpj('cnpj', 'CNPJ');
        $v->obrigatorio('nome', 'Nome do responsável')->tamanho('nome', 'Nome do responsável', 2, 100);
        $v->obrigatorio('email', 'E-mail')->tamanho('email', 'E-mail', 5, 120)->email('email', 'E-mail');
        $v->senha('senha', 'confirmacao', true);

        $email = mb_strtolower($v->valor('email'));
        $cnpj  = $v->valor('cnpj') !== '' ? Validador::normalizarCnpj($v->valor('cnpj')) : null;

        // Confere se o e-mail ou CNPJ já estão cadastrados.
        if (!isset($v->erros()['email']) && UsuarioDAO::emailEmUso($email)) {
            $v->erro('email', 'Este e-mail já está cadastrado.');
        }
        if ($cnpj !== null && (new EmpresaDAO())->cnpjEmUso($cnpj)) {
            $v->erro('cnpj', 'Já existe uma empresa cadastrada com este CNPJ.');
        }

        $dados = [
            'empresa_nome' => $v->valor('empresa_nome'),
            'cnpj'         => $v->valor('cnpj'),
            'nome'         => $v->valor('nome'),
            'email'        => $v->valor('email'),
        ];

        if (!$v->valido()) {
            $this->formularioCadastro($dados, $v->erros());
            return;
        }

        try {
            $ids = (new EmpresaDAO())->cadastrarComAdministrador(
                new Empresa(['nome' => $v->valor('empresa_nome'), 'cnpj' => $cnpj]),
                new Usuario([
                    'nome'       => $v->valor('nome'),
                    'email'      => $email,
                    'senha_hash' => password_hash((string) $_POST['senha'], PASSWORD_DEFAULT),
                ])
            );
        } catch (RegraNegocioException $erro) {
            $campo = $erro->campo() !== '' ? $erro->campo() : 'email';
            $v->erro($campo, $erro->getMessage());
            $this->formularioCadastro($dados, $v->erros());
            return;
        }

        // Faz login automaticamente depois do cadastro da empresa.
        Auth::entrar(new Usuario(['id' => $ids['usuario_id']]));
        Sessao::flash('sucesso', 'Empresa cadastrada com sucesso. Você é o administrador: cadastre seus funcionários em Usuários.');
        $this->redirecionar('dashboard/index');
    }

    private function formularioCadastro(array $dados, array $erros): void
    {
        $this->viewPublica('auth/cadastro', ['titulo' => 'Cadastrar empresa', 'dados' => $dados, 'erros' => $erros]);
    }

    /** Encerra a sessão do usuário. */
    public function acaoSair(): void
    {
        $this->exigirPost();
        Auth::sair();
        Sessao::iniciar();   // Inicia outra sessão para mostrar a mensagem
        Sessao::regenerar();
        Sessao::flash('sucesso', 'Você saiu do sistema.');
        $this->redirecionar('auth/login');
    }
}