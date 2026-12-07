<?php
declare(strict_types=1);

/** Gerencia os usuários. Acesso permitido apenas para administradores. */
class UsuarioController extends Controller
{
    public function __construct()
    {
        $this->exigirAdmin();
    }

    public function acaoIndex(): void
    {
        $busca = $this->consulta('busca');
        $this->view('usuarios/index', [
            'titulo'   => 'Usuários',
            'usuarios' => (new UsuarioDAO(Auth::empresaId()))->listar($busca),
            'busca'    => $busca,
        ]);
    }

    public function acaoNovo(): void
    {
        $this->formulario('Novo usuário', url('usuarios/salvar'), ['perfil' => 'operador'], [], false);
    }

    public function acaoSalvar(): void
    {
        $this->exigirPost();

        $v = $this->validar(0, true);
        if (!$v->valido()) {
            $this->formulario('Novo usuário', url('usuarios/salvar'), $this->dadosDoFormulario($v), $v->erros(), false);
            return;
        }

        (new UsuarioDAO(Auth::empresaId()))->inserir(new Usuario([
            'nome'       => $v->valor('nome'),
            'email'      => mb_strtolower($v->valor('email')),
            'senha_hash' => password_hash((string) $_POST['senha'], PASSWORD_DEFAULT),
            'perfil'     => $v->valor('perfil'),
            'ativo'      => 1,
        ]));

        Sessao::flash('sucesso', 'Usuário cadastrado com sucesso.');
        $this->redirecionar('usuarios/index');
    }

    public function acaoEditar(): void
    {
        $usuario = (new UsuarioDAO(Auth::empresaId()))->buscarPorId($this->idDaUrl());
        if ($usuario === null) {
            $this->naoEncontrado();
        }

        $this->formulario(
            'Editar usuário',
            url('usuarios/atualizar', ['id' => $usuario->id]),
            ['nome' => $usuario->nome, 'email' => $usuario->email, 'perfil' => $usuario->perfil],
            [],
            true
        );
    }

    public function acaoAtualizar(): void
    {
        $this->exigirPost();

        $dao = new UsuarioDAO(Auth::empresaId());
        $usuario = $dao->buscarPorId($this->idDaUrl());
        if ($usuario === null) {
            $this->naoEncontrado();
        }

        $v = $this->validar((int) $usuario->id, false);

        // Precisa existir pelo menos um administrador ativo no sistema.
        if ($usuario->ehAdmin() && (int) $usuario->ativo === 1
            && $v->valor('perfil') === 'operador' && $dao->contarAdminsAtivos() <= 1) {
            $v->erro('perfil', 'O sistema precisa de pelo menos um administrador ativo.');
        }

        if (!$v->valido()) {
            $this->formulario(
                'Editar usuário',
                url('usuarios/atualizar', ['id' => $usuario->id]),
                $this->dadosDoFormulario($v),
                $v->erros(),
                true
            );
            return;
        }

        $usuario->nome   = $v->valor('nome');
        $usuario->email  = mb_strtolower($v->valor('email'));
        $usuario->perfil = $v->valor('perfil');

        $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';
        $dao->atualizar($usuario, $senha !== '' ? password_hash($senha, PASSWORD_DEFAULT) : null);

        Sessao::flash('sucesso', 'Usuário atualizado com sucesso.');
        $this->redirecionar('usuarios/index');
    }

    /** Inativa ou reativa usuários. Eles não são excluídos para manter o histórico. */
    public function acaoStatus(): void
    {
        $this->exigirPost();

        $dao = new UsuarioDAO(Auth::empresaId());
        $usuario = $dao->buscarPorId($this->idDaUrl());
        if ($usuario === null) {
            $this->naoEncontrado();
        }

        $ativo = $this->post('ativo') === '1' ? 1 : 0;

        if ($ativo === 0 && (int) $usuario->id === Auth::id()) {
            Sessao::flash('erro', 'Você não pode inativar a sua própria conta.');
        } elseif ($ativo === 0 && $usuario->ehAdmin() && (int) $usuario->ativo === 1 && $dao->contarAdminsAtivos() <= 1) {
            Sessao::flash('erro', 'O sistema precisa de pelo menos um administrador ativo.');
        } else {
            $dao->alterarAtivo((int) $usuario->id, $ativo);
            Sessao::flash('sucesso', $ativo === 1 ? 'Usuário reativado.' : 'Usuário inativado.');
        }

        $this->redirecionar('usuarios/index');
    }

    private function formulario(string $titulo, string $acao, array $dados, array $erros, bool $edicao): void
    {
        $this->view('usuarios/form', [
            'titulo' => $titulo,
            'acao'   => $acao,
            'dados'  => $dados,
            'erros'  => $erros,
            'edicao' => $edicao,
        ]);
    }

    private function dadosDoFormulario(Validador $v): array
    {
        return ['nome' => $v->valor('nome'), 'email' => $v->valor('email'), 'perfil' => $v->valor('perfil')];
    }

    private function validar(int $idAtual, bool $senhaObrigatoria): Validador
    {
        $v = new Validador($_POST);
        $v->obrigatorio('nome', 'Nome')->tamanho('nome', 'Nome', 2, 100);
        $v->obrigatorio('email', 'E-mail')->tamanho('email', 'E-mail', 5, 120)->email('email', 'E-mail');
        $v->obrigatorio('perfil', 'Perfil')->opcoes('perfil', 'Perfil', ['admin', 'operador']);

        if (!isset($v->erros()['email']) && UsuarioDAO::emailEmUso(mb_strtolower($v->valor('email')), $idAtual)) {
            $v->erro('email', 'Este e-mail já está cadastrado.');
        }

        $senha        = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';
        $confirmacao  = is_string($_POST['confirmacao'] ?? null) ? $_POST['confirmacao'] : '';

        if ($senha === '') {
            if ($senhaObrigatoria) {
                $v->erro('senha', 'A senha é obrigatória.');
            }
        } elseif (mb_strlen($senha, 'UTF-8') < 8) {
            $v->erro('senha', 'A senha deve ter pelo menos 8 caracteres.');
        } elseif (strlen($senha) > 72) {
            $v->erro('senha', 'A senha deve ter no máximo 72 caracteres.');
        } elseif ($senha !== $confirmacao) {
            $v->erro('confirmacao', 'A confirmação não confere com a senha.');
        }

        return $v;
    }
}