<?php
declare(strict_types=1);

/**
 * DAO responsável pelos dados das empresas.
 * Não usa TenantDAO porque também cuida do cadastro e da identificação
 * das empresas. Nos métodos de alteração, o chamador deve passar o ID
 * da empresa da sessão, usando Auth::empresaId().
 */
class EmpresaDAO
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Conexao::obter();
    }

    public function buscarPorId(int $id): ?Empresa
    {
        $st = $this->pdo->prepare('SELECT * FROM empresas WHERE id = :id');
        $st->execute([':id' => $id]);
        $linha = $st->fetch();
        return $linha ? new Empresa($linha) : null;
    }

    /** Verifica se o CNPJ já está cadastrado em outra empresa. */
    public function cnpjEmUso(string $cnpj, int $ignorarEmpresaId = 0): bool
    {
        $st = $this->pdo->prepare('SELECT COUNT(*) FROM empresas WHERE cnpj = :cnpj AND id <> :id');
        $st->execute([':cnpj' => $cnpj, ':id' => $ignorarEmpresaId]);
        return (int) $st->fetchColumn() > 0;
    }

    /**
     * Cadastra a empresa e seu primeiro administrador juntos.
     * Se ocorrer algum erro, nenhum dos dois cadastros é salvo.
     * O banco também verifica se o e-mail ou CNPJ já estão cadastrados.
     *
     * @return array{empresa_id:int, usuario_id:int}
     * @throws RegraNegocioException quando o e-mail ou CNPJ já estiverem cadastrados
     */
    public function cadastrarComAdministrador(Empresa $empresa, Usuario $admin): array
    {
        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare('INSERT INTO empresas (nome, cnpj) VALUES (:nome, :cnpj)');
            $st->execute([':nome' => $empresa->nome, ':cnpj' => $empresa->cnpj]);
            $empresaId = (int) $this->pdo->lastInsertId();

            $st = $this->pdo->prepare(
                "INSERT INTO usuarios (empresa_id, nome, email, senha_hash, perfil, ativo)
                 VALUES (:empresa_id, :nome, :email, :senha_hash, 'admin', 1)"
            );
            $st->execute([
                ':empresa_id' => $empresaId,
                ':nome'       => $admin->nome,
                ':email'      => $admin->email,
                ':senha_hash' => $admin->senha_hash,
            ]);
            $usuarioId = (int) $this->pdo->lastInsertId();

            $this->pdo->commit();
            return ['empresa_id' => $empresaId, 'usuario_id' => $usuarioId];
        } catch (Throwable $erro) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            // 1062 indica que um valor que deveria ser único já está cadastrado.
            if ($erro instanceof PDOException && (int) ($erro->errorInfo[1] ?? 0) === 1062) {
                if (str_contains($erro->getMessage(), 'uq_empresas_cnpj')) {
                    throw new RegraNegocioException('Já existe uma empresa cadastrada com este CNPJ.', 'cnpj');
                }
                throw new RegraNegocioException('Este e-mail já está cadastrado.', 'email');
            }
            throw $erro;
        }
    }

    /** Atualiza o nome e o CNPJ da empresa da sessão. */
    public function atualizar(Empresa $empresa): void
    {
        $st = $this->pdo->prepare('UPDATE empresas SET nome = :nome, cnpj = :cnpj WHERE id = :id');
        $st->execute([':nome' => $empresa->nome, ':cnpj' => $empresa->cnpj, ':id' => (int) $empresa->id]);
    }
}