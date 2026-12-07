<?php
declare(strict_types=1);

class CategoriaDAO extends TenantDAO
{
    public function buscarPorId(int $id): ?Categoria
    {
        $st = $this->pdo->prepare('SELECT * FROM categorias WHERE id = :id AND empresa_id = :empresa_id');
        $st->execute([':id' => $id, ':empresa_id' => $this->empresaId]);
        $linha = $st->fetch();
        return $linha ? new Categoria($linha) : null;
    }

    public function nomeEmUso(string $nome, int $ignorarId = 0): bool
    {
        $st = $this->pdo->prepare(
            'SELECT COUNT(*) FROM categorias WHERE nome = :nome AND id <> :id AND empresa_id = :empresa_id'
        );
        $st->execute([':nome' => $nome, ':id' => $ignorarId, ':empresa_id' => $this->empresaId]);
        return (int) $st->fetchColumn() > 0;
    }

    /**
     * Lista as categorias e a quantidade de produtos em cada uma.
     * $status pode ser vazio (todas), 'ativas' ou 'inativas'.
     */
    public function listar(string $busca = '', string $status = ''): array
    {
        $sql = 'SELECT c.id, c.nome, c.descricao, c.ativo, COUNT(p.id) AS total_produtos
                FROM categorias c
                LEFT JOIN produtos p ON p.categoria_id = c.id AND p.empresa_id = c.empresa_id
                WHERE c.empresa_id = :empresa_id';
        $params = [':empresa_id' => $this->empresaId];

        if ($busca !== '') {
            $sql .= ' AND c.nome LIKE :busca';
            $params[':busca'] = like_seguro($busca);
        }
        if ($status === 'ativas') {
            $sql .= ' AND c.ativo = 1';
        } elseif ($status === 'inativas') {
            $sql .= ' AND c.ativo = 0';
        }

        $sql .= ' GROUP BY c.id, c.nome, c.descricao, c.ativo ORDER BY c.nome';
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Lista as categorias ativas para usar nos campos de seleção. */
    public function listarAtivas(): array
    {
        $st = $this->pdo->prepare('SELECT id, nome FROM categorias WHERE ativo = 1 AND empresa_id = :empresa_id ORDER BY nome');
        $st->execute([':empresa_id' => $this->empresaId]);
        return $st->fetchAll();
    }

    /** Lista todas as categorias, inclusive as inativas, para o filtro de produtos. */
    public function listarTodas(): array
    {
        $st = $this->pdo->prepare('SELECT id, nome, ativo FROM categorias WHERE empresa_id = :empresa_id ORDER BY nome');
        $st->execute([':empresa_id' => $this->empresaId]);
        return $st->fetchAll();
    }

    public function inserir(Categoria $c): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO categorias (empresa_id, nome, descricao, ativo) VALUES (:empresa_id, :nome, :descricao, 1)'
        );
        $st->execute([':empresa_id' => $this->empresaId, ':nome' => $c->nome, ':descricao' => $c->descricao]);
        return (int) $this->pdo->lastInsertId();
    }

    public function atualizar(Categoria $c): void
    {
        $st = $this->pdo->prepare(
            'UPDATE categorias SET nome = :nome, descricao = :descricao WHERE id = :id AND empresa_id = :empresa_id'
        );
        $st->execute([
            ':nome'       => $c->nome,
            ':descricao'  => $c->descricao,
            ':id'         => (int) $c->id,
            ':empresa_id' => $this->empresaId,
        ]);
    }

    public function alterarAtivo(int $id, int $ativo): void
    {
        $st = $this->pdo->prepare('UPDATE categorias SET ativo = :ativo WHERE id = :id AND empresa_id = :empresa_id');
        $st->execute([':ativo' => $ativo, ':id' => $id, ':empresa_id' => $this->empresaId]);
    }
}