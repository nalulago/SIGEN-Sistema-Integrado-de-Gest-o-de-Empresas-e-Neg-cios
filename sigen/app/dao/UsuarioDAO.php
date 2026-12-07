<?php
declare(strict_types=1);

/**
 * Classe responsável pelas consultas e operações com usuários.
 * - Os métodos de instância trabalham apenas com os usuários da empresa informada.
 * - Os métodos estáticos fazem consultas gerais, usadas no login e na verificação
 *   de e-mails, que precisam ser únicos no sistema.
 */
class UsuarioDAO extends TenantDAO
{
    // Consultas que não dependem de uma empresa específica.

    /** Busca o usuário pelo e-mail para realizar o login. */
    public static function buscarParaLogin(string $email): ?Usuario
    {
        $st = Conexao::obter()->prepare('SELECT * FROM usuarios WHERE email = :email');
        $st->execute([':email' => $email]);
        $linha = $st->fetch();
        return $linha ? new Usuario($linha) : null;
    }

    /** Busca os dados do usuário e o nome da empresa para atualizar a sessão. */
    public static function buscarParaSessao(int $usuarioId): ?array
    {
        $st = Conexao::obter()->prepare(
            'SELECT u.id, u.nome, u.email, u.perfil, u.ativo, u.empresa_id, e.nome AS empresa_nome
             FROM usuarios u
             INNER JOIN empresas e ON e.id = u.empresa_id
             WHERE u.id = :id'
        );
        $st->execute([':id' => $usuarioId]);
        $linha = $st->fetch();
        return $linha ?: null;
    }

    /** Verifica se o e-mail já está cadastrado, podendo ignorar um usuário específico. */
    public static function emailEmUso(string $email, int $ignorarId = 0): bool
    {
        $st = Conexao::obter()->prepare('SELECT COUNT(*) FROM usuarios WHERE email = :email AND id <> :id');
        $st->execute([':email' => $email, ':id' => $ignorarId]);
        return (int) $st->fetchColumn() > 0;
    }

    // Consultas e alterações dos usuários da empresa.

    public function buscarPorId(int $id): ?Usuario
    {
        $st = $this->pdo->prepare('SELECT * FROM usuarios WHERE id = :id AND empresa_id = :empresa_id');
        $st->execute([':id' => $id, ':empresa_id' => $this->empresaId]);
        $linha = $st->fetch();
        return $linha ? new Usuario($linha) : null;
    }

    /** Lista os usuários da empresa sem mostrar o hash da senha. */
    public function listar(string $busca = ''): array
    {
        $sql = 'SELECT id, nome, email, perfil, ativo, criado_em FROM usuarios WHERE empresa_id = :empresa_id';
        $params = [':empresa_id' => $this->empresaId];

        if ($busca !== '') {
            // São usados nomes diferentes para os parâmetros da busca.
            $sql .= ' AND (nome LIKE :b1 OR email LIKE :b2)';
            $params[':b1'] = like_seguro($busca);
            $params[':b2'] = like_seguro($busca);
        }

        $sql .= ' ORDER BY nome';
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function inserir(Usuario $u): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO usuarios (empresa_id, nome, email, senha_hash, perfil, ativo)
             VALUES (:empresa_id, :nome, :email, :senha_hash, :perfil, :ativo)'
        );
        $st->execute([
            ':empresa_id' => $this->empresaId,   // usa a empresa da sessão
            ':nome'       => $u->nome,
            ':email'      => $u->email,
            ':senha_hash' => $u->senha_hash,
            ':perfil'     => $u->perfil,
            ':ativo'      => (int) $u->ativo,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /** Atualiza os dados do usuário. A senha só é alterada se um novo hash for informado. */
    public function atualizar(Usuario $u, ?string $novoHash): void
    {
        $sql = 'UPDATE usuarios SET nome = :nome, email = :email, perfil = :perfil';
        $params = [
            ':nome'       => $u->nome,
            ':email'      => $u->email,
            ':perfil'     => $u->perfil,
            ':id'         => (int) $u->id,
            ':empresa_id' => $this->empresaId,
        ];

        if ($novoHash !== null) {
            $sql .= ', senha_hash = :senha_hash';
            $params[':senha_hash'] = $novoHash;
        }

        $st = $this->pdo->prepare($sql . ' WHERE id = :id AND empresa_id = :empresa_id');
        $st->execute($params);
    }

    public function alterarAtivo(int $id, int $ativo): void
    {
        $st = $this->pdo->prepare('UPDATE usuarios SET ativo = :ativo WHERE id = :id AND empresa_id = :empresa_id');
        $st->execute([':ativo' => $ativo, ':id' => $id, ':empresa_id' => $this->empresaId]);
    }

    /** Conta os administradores ativos da empresa. */
    public function contarAdminsAtivos(): int
    {
        $st = $this->pdo->prepare(
            "SELECT COUNT(*) FROM usuarios WHERE perfil = 'admin' AND ativo = 1 AND empresa_id = :empresa_id"
        );
        $st->execute([':empresa_id' => $this->empresaId]);
        return (int) $st->fetchColumn();
    }
}