<?php
declare(strict_types=1);

class ProdutoDAO extends TenantDAO
{
    public function buscarPorId(int $id): ?Produto
    {
        $st = $this->pdo->prepare('SELECT * FROM produtos WHERE id = :id AND empresa_id = :empresa_id');
        $st->execute([':id' => $id, ':empresa_id' => $this->empresaId]);
        $linha = $st->fetch();
        return $linha ? new Produto($linha) : null;
    }

    /** Verifica se o código já está sendo usado por outro produto da empresa. */
    public function codigoEmUso(string $codigo, int $ignorarId = 0): bool
    {
        $st = $this->pdo->prepare(
            'SELECT COUNT(*) FROM produtos WHERE codigo = :codigo AND id <> :id AND empresa_id = :empresa_id'
        );
        $st->execute([':codigo' => $codigo, ':id' => $ignorarId, ':empresa_id' => $this->empresaId]);
        return (int) $st->fetchColumn() > 0;
    }

    /**
     * Lista os produtos com o nome da categoria.
     * Filtros: nome ou código, categoria e status (ativos ou inativos).
     */
    public function listar(array $filtros = []): array
    {
        $sql = 'SELECT p.*, c.nome AS categoria_nome
                FROM produtos p
                INNER JOIN categorias c ON c.id = p.categoria_id AND c.empresa_id = p.empresa_id
                WHERE p.empresa_id = :empresa_id';
        $params = [':empresa_id' => $this->empresaId];

        if (($filtros['busca'] ?? '') !== '') {
            $sql .= ' AND (p.nome LIKE :b1 OR p.codigo LIKE :b2)';
            $params[':b1'] = like_seguro($filtros['busca']);
            $params[':b2'] = like_seguro($filtros['busca']);
        }
        if ((int) ($filtros['categoria_id'] ?? 0) > 0) {
            $sql .= ' AND p.categoria_id = :categoria_id';
            $params[':categoria_id'] = (int) $filtros['categoria_id'];
        }
        if (($filtros['status'] ?? '') === 'ativos') {
            $sql .= ' AND p.ativo = 1';
        } elseif (($filtros['status'] ?? '') === 'inativos') {
            $sql .= ' AND p.ativo = 0';
        }

        $sql .= ' ORDER BY p.nome LIMIT 500';
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Lista os produtos ativos para selecionar na tela de estoque. */
    public function listarAtivos(): array
    {
        $st = $this->pdo->prepare(
            'SELECT id, codigo, nome, estoque_atual FROM produtos WHERE ativo = 1 AND empresa_id = :empresa_id ORDER BY nome'
        );
        $st->execute([':empresa_id' => $this->empresaId]);
        return $st->fetchAll();
    }

    /** Lista os produtos para usar no filtro do histórico de movimentações. */
    public function listarTodosResumido(): array
    {
        $st = $this->pdo->prepare('SELECT id, codigo, nome FROM produtos WHERE empresa_id = :empresa_id ORDER BY nome');
        $st->execute([':empresa_id' => $this->empresaId]);
        return $st->fetchAll();
    }

    /** Busca produtos ativos pelo nome ou código para realizar uma venda. */
    public function buscarParaVenda(string $busca): array
    {
        $sql = 'SELECT id, codigo, nome, imagem, preco_venda, estoque_atual FROM produtos WHERE ativo = 1 AND empresa_id = :empresa_id';
        $params = [':empresa_id' => $this->empresaId];

        if ($busca !== '') {
            $sql .= ' AND (nome LIKE :b1 OR codigo LIKE :b2)';
            $params[':b1'] = like_seguro($busca);
            $params[':b2'] = like_seguro($busca);
        }

        $sql .= ' ORDER BY nome LIMIT 30';
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Busca os dados atualizados dos produtos do carrinho, usando o ID como índice. */
    public function buscarPorIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $st = $this->pdo->prepare(
            "SELECT id, codigo, nome, imagem, preco_venda, estoque_atual, ativo FROM produtos WHERE empresa_id = ? AND id IN ($marcas)"
        );
        $st->execute(array_merge([$this->empresaId], array_values($ids)));

        $resultado = [];
        foreach ($st->fetchAll() as $linha) {
            $resultado[(int) $linha['id']] = $linha;
        }
        return $resultado;
    }

    /**
     * Cadastra o produto e, se houver estoque inicial, registra a entrada no histórico.
     * As duas operações são feitas juntas: se uma falhar, nenhuma é salva.
     */
    public function inserirComEstoqueInicial(Produto $p, int $usuarioId): int
    {
        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare(
                'INSERT INTO produtos (empresa_id, categoria_id, codigo, nome, descricao, imagem, preco_custo, preco_venda, estoque_atual, estoque_minimo, ativo)
                 VALUES (:empresa_id, :categoria_id, :codigo, :nome, :descricao, :imagem, :preco_custo, :preco_venda, :estoque_atual, :estoque_minimo, 1)'
            );
            $st->execute([
                ':empresa_id'     => $this->empresaId,
                ':categoria_id'   => (int) $p->categoria_id,
                ':codigo'         => $p->codigo,
                ':nome'           => $p->nome,
                ':descricao'      => $p->descricao,
                ':imagem'         => $p->imagem,
                ':preco_custo'    => $p->preco_custo,
                ':preco_venda'    => $p->preco_venda,
                ':estoque_atual'  => (int) $p->estoque_atual,
                ':estoque_minimo' => (int) $p->estoque_minimo,
            ]);
            $id = (int) $this->pdo->lastInsertId();

            if ((int) $p->estoque_atual > 0) {
                (new MovimentacaoDAO($this->empresaId))->inserir(new Movimentacao([
                    'produto_id'      => $id,
                    'usuario_id'      => $usuarioId,
                    'tipo'            => 'entrada',
                    'origem'          => 'manual',
                    'quantidade'      => (int) $p->estoque_atual,
                    'saldo_anterior'  => 0,
                    'saldo_posterior' => (int) $p->estoque_atual,
                    'observacao'      => 'Estoque inicial',
                ]));
            }

            $this->pdo->commit();
            return $id;
        } catch (Throwable $erro) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $erro;
        }
    }

    /**
     * Atualiza os dados do produto, mas não altera o estoque.
     *
     * Se a imagem for alterada, busca o nome da imagem antiga e o retorna.
     * O arquivo antigo deve ser apagado somente depois que a alteração no banco
     * for confirmada.
     *
     * @return string|null nome da imagem antiga, caso tenha sido trocada ou removida
     */
    public function atualizar(Produto $p, bool $alterarImagem = false, ?string $novaImagem = null): ?string
    {
        $this->pdo->beginTransaction();
        try {
            $antiga = null;
            $sql = 'UPDATE produtos
                    SET categoria_id = :categoria_id, codigo = :codigo, nome = :nome, descricao = :descricao,
                        preco_custo = :preco_custo, preco_venda = :preco_venda, estoque_minimo = :estoque_minimo';
            $params = [
                ':categoria_id'   => (int) $p->categoria_id,
                ':codigo'         => $p->codigo,
                ':nome'           => $p->nome,
                ':descricao'      => $p->descricao,
                ':preco_custo'    => $p->preco_custo,
                ':preco_venda'    => $p->preco_venda,
                ':estoque_minimo' => (int) $p->estoque_minimo,
                ':id'             => (int) $p->id,
                ':empresa_id'     => $this->empresaId,
            ];

            if ($alterarImagem) {
                $st = $this->pdo->prepare('SELECT imagem FROM produtos WHERE id = :id AND empresa_id = :empresa_id FOR UPDATE');
                $st->execute([':id' => (int) $p->id, ':empresa_id' => $this->empresaId]);
                $valor = $st->fetchColumn();
                $st->closeCursor();
                $antiga = ($valor === false || $valor === null || $valor === '') ? null : (string) $valor;

                $sql .= ', imagem = :imagem';
                $params[':imagem'] = $novaImagem;
            }

            $st = $this->pdo->prepare($sql . ' WHERE id = :id AND empresa_id = :empresa_id');
            $st->execute($params);

            $this->pdo->commit();
            return $antiga;
        } catch (Throwable $erro) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $erro;
        }
    }

    public function alterarAtivo(int $id, int $ativo): void
    {
        $st = $this->pdo->prepare('UPDATE produtos SET ativo = :ativo WHERE id = :id AND empresa_id = :empresa_id');
        $st->execute([':ativo' => $ativo, ':id' => $id, ':empresa_id' => $this->empresaId]);
    }

    /** Mostra quantos produtos estão ativos, inativos ou com estoque baixo. */
    public function resumo(): array
    {
        $st = $this->pdo->prepare(
            'SELECT COALESCE(SUM(ativo = 1), 0) AS ativos,
                    COALESCE(SUM(ativo = 0), 0) AS inativos,
                    COALESCE(SUM(ativo = 1 AND estoque_atual <= estoque_minimo), 0) AS estoque_baixo
             FROM produtos
             WHERE empresa_id = :empresa_id'
        );
        $st->execute([':empresa_id' => $this->empresaId]);
        $linha = $st->fetch();

        return [
            'ativos'        => (int) $linha['ativos'],
            'inativos'      => (int) $linha['inativos'],
            'estoque_baixo' => (int) $linha['estoque_baixo'],
        ];
    }

    /** Lista produtos ativos com estoque no mínimo ou abaixo dele, começando pelos mais críticos. */
    public function listarEstoqueBaixo(int $limite = 8): array
    {
        $st = $this->pdo->prepare(
            'SELECT id, codigo, nome, imagem, estoque_atual, estoque_minimo
             FROM produtos
             WHERE empresa_id = :empresa_id AND ativo = 1 AND estoque_atual <= estoque_minimo
             ORDER BY (CAST(estoque_atual AS SIGNED) - CAST(estoque_minimo AS SIGNED)) ASC, nome
             LIMIT ' . (int) $limite
        );
        $st->execute([':empresa_id' => $this->empresaId]);
        return $st->fetchAll();
    }

    /** Busca os dados do produto junto com o nome da categoria. */
    public function buscarDetalhe(int $id): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT p.*, c.nome AS categoria_nome, c.ativo AS categoria_ativa
             FROM produtos p
             INNER JOIN categorias c ON c.id = p.categoria_id AND c.empresa_id = p.empresa_id
             WHERE p.id = :id AND p.empresa_id = :empresa_id'
        );
        $st->execute([':id' => $id, ':empresa_id' => $this->empresaId]);
        $linha = $st->fetch();
        return $linha ?: null;
    }

    /** Retorna a quantidade de produtos ativos em cada categoria para o gráfico. */
    public function produtosPorCategoria(): array
    {
        $st = $this->pdo->prepare(
            'SELECT c.nome, COUNT(p.id) AS total
             FROM categorias c
             INNER JOIN produtos p ON p.categoria_id = c.id AND p.empresa_id = c.empresa_id AND p.ativo = 1
             WHERE c.empresa_id = :empresa_id
             GROUP BY c.id, c.nome
             ORDER BY total DESC, c.nome'
        );
        $st->execute([':empresa_id' => $this->empresaId]);

        $resultado = [];
        foreach ($st->fetchAll() as $linha) {
            $resultado[] = ['nome' => $linha['nome'], 'total' => (int) $linha['total']];
        }
        return $resultado;
    }

    /**
     * Mostra a situação do estoque dos produtos ativos:
     * zerado, baixo (até o mínimo) ou normal (acima do mínimo).
     */
    public function situacaoEstoque(): array
    {
        $st = $this->pdo->prepare(
            'SELECT COALESCE(SUM(estoque_atual = 0), 0) AS zerado,
                    COALESCE(SUM(estoque_atual > 0 AND estoque_atual <= estoque_minimo), 0) AS baixo,
                    COALESCE(SUM(estoque_atual > estoque_minimo AND estoque_atual > 0), 0) AS normal
             FROM produtos
             WHERE empresa_id = :empresa_id AND ativo = 1'
        );
        $st->execute([':empresa_id' => $this->empresaId]);
        $linha = $st->fetch();

        return [
            'normal' => (int) $linha['normal'],
            'baixo'  => (int) $linha['baixo'],
            'zerado' => (int) $linha['zerado'],
        ];
    }
}