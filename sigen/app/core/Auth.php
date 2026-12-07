<?php
declare(strict_types=1);

/**
 * Cuida do login, logout e dos dados do usuário e da empresa na sessão.
 * As informações são atualizadas pelo banco a cada página, sem guardar a senha.
 * A empresa do usuário também é sempre conferida pelo banco.
 */
class Auth
{
    public static function usuario(): ?array
    {
        $usuario = Sessao::obter('usuario');
        return is_array($usuario) ? $usuario : null;
    }

    public static function logado(): bool
    {
        return self::usuario() !== null;
    }

    public static function id(): int
    {
        return (int) (self::usuario()['id'] ?? 0);
    }

    /** Retorna o ID da empresa do usuário logado. */
    public static function empresaId(): int
    {
        return (int) (self::usuario()['empresa_id'] ?? 0);
    }

    public static function empresaNome(): string
    {
        return (string) (self::usuario()['empresa_nome'] ?? '');
    }

    public static function ehAdmin(): bool
    {
        return (self::usuario()['perfil'] ?? '') === 'admin';
    }

    /** Inicia a sessão e atualiza os tokens de segurança. */
    public static function entrar(Usuario $usuario): void
    {
        $dados = UsuarioDAO::buscarParaSessao((int) $usuario->id);
        if ($dados === null || (int) $dados['ativo'] !== 1) {
            throw new RuntimeException('Usuário ou empresa não encontrados ao iniciar a sessão.');
        }

        Sessao::regenerar();
        Csrf::renovar();
        Carrinho::limpar();   // evita aproveitar um carrinho de uma sessão anterior
        self::guardar($dados);
    }

    public static function sair(): void
    {
        Sessao::destruir();
    }

    /**
     * Confere no banco se o usuário continua ativo e atualiza seus dados na sessão.
     * Se o usuário for desativado, o acesso é encerrado.
     */
    public static function revalidar(): bool
    {
        if (!self::logado()) {
            return false;
        }

        $dados = UsuarioDAO::buscarParaSessao(self::id());
        if ($dados === null || (int) $dados['ativo'] !== 1) {
            Sessao::remover('usuario');
            return false;
        }

        self::guardar($dados);
        return true;
    }

    private static function guardar(array $dados): void
    {
        Sessao::definir('usuario', [
            'id'           => (int) $dados['id'],
            'nome'         => $dados['nome'],
            'email'        => $dados['email'],
            'perfil'       => $dados['perfil'],
            'empresa_id'   => (int) $dados['empresa_id'],
            'empresa_nome' => $dados['empresa_nome'],
        ]);
    }
}