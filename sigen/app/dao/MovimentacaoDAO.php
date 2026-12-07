<?php
declare(strict_types=1);

class MovimentacaoDAO extends TenantDAO
{
    /**
     * Salva uma movimentação no histórico.
     * A transação fica por conta de quem chama este método, como ProdutoDAO,
     * VendaDAO ou movimentarManual.
     */
    public function inserir(Movimentacao $m): int
    {
        $colunas = 'empresa_id, produto_id, usuario_id, venda_id, tipo, origem, quantidade, saldo_anterior, saldo_posterior, observacao';
        $marcas  = ':empresa_id, :produto_id, :usuario_id, :venda_id, :tipo, :origem, :quantidade, :saldo_anterior, :saldo_posterior, :observacao';
        $params  = [
            ':empresa_id'      => $this->empresaId,
            ':produto_id'      => (int) $m->produto_id,
            ':usuario_id'      => (int) $m->usuario_id,
            ':venda_id'        => $m->venda_id === null ? null : (int) $m->venda_id,
            ':tipo'            => $m->tipo,
            ':origem'          => $m->origem,
            ':quantidade'      => (int) $m->quantidade,
            ':saldo_anterior'  => (int) $m->saldo_anterior,
            ':saldo_posterior' => (int) $m->saldo_posterior,
            ':observacao'      => $m->observacao,
        ];

        // Se não for informada uma data, o banco usa a data e hora atuais.
        if ($m->data_movimentacao !== null) {
            $colunas .= ', data_movimentacao';
            $marcas  .= ', :data_movimentacao';
            $params[':data_movimentacao'] = $m->data_movimentacao;
        }

        $st = $this->pdo->prepare("INSERT INTO movimentacoes ($colunas) VALUES ($marcas)");
        $st->execute($params);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Registra uma entrada, saída ou ajuste de estoque.
     * Na entrada e na saída, $valor é a quantidade movimentada.
     * No ajuste, $valor é o novo saldo do estoque.
     *
     * O produto é bloqueado durante a operação para evitar alterações
     * simultâneas. A atualização do estoque e o registro no histórico
     * são feitos juntos. Se ocorrer um erro, as alterações são desfeitas.
     *
     * @throws RegraNegocioException se a operação não for permitida
     */
    public function movimentarManual(int $produtoId, string $tipo, int $valor, ?string $observacao, ?string $data, int $usuarioId): int
    {
        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare(
                'SELECT id, nome, estoque_atual, ativo FROM produtos WHERE id = :id AND empresa_id = :empresa_id FOR UPDATE'
            );
            $st->execute([':id' => $produtoId, ':empresa_id' => $this->empresaId]);
            $produto = $st->fetch();
            $st->closeCursor();

            if (!$produto) {
                throw new RegraNegocioException('Produto não encontrado.');
            }
            if ((int) $produto['ativo'] !== 1) {
                throw new RegraNegocioException('Produto inativo não pode ser movimentado. Reative-o primeiro.');
            }

            $anterior = (int) $produto['estoque_atual'];

            if ($tipo === 'entrada') {
                $quantidade = $valor;
                $posterior  = $anterior + $valor;
            } elseif ($tipo === 'saida') {
                if ($valor > $anterior) {
                    throw new RegraNegocioException("Estoque insuficiente: o saldo atual de \"{$produto['nome']}\" é $anterior.");
                }
                $quantidade = $valor;
                $posterior  = $anterior - $valor;
            } elseif ($tipo === 'ajuste') {
                if ($valor === $anterior) {
                    throw new RegraNegocioException("O saldo informado é igual ao saldo atual ($anterior). Nada a ajustar.");
                }
                $quantidade = abs($valor - $anterior);
                $posterior  = $valor;
            } else {
                throw new RegraNegocioException('Tipo de movimentação inválido.');
            }

            $atualiza = $this->pdo->prepare('UPDATE produtos SET estoque_atual = :novo WHERE id = :id AND empresa_id = :empresa_id');
            $atualiza->execute([':novo' => $posterior, ':id' => $produtoId, ':empresa_id' => $this->empresaId]);

            $id = $this->inserir(new Movimentacao([
                'produto_id'        => $produtoId,
                'usuario_id'        => $usuarioId,
                'tipo'              => $tipo,
                'origem'            => 'manual',
                'quantidade'        => $quantidade,
                'saldo_anterior'    => $anterior,
                'saldo_posterior'   => $posterior,
                'observacao'        => $observacao,
                'data_movimentacao' => $data,
            ]));

            $this->pdo->commit();
            return $id;
        } catch (Throwable $erro) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $erro;
        }
    }

    public function existe(int $id): bool
    {
        $st = $this->pdo->prepare('SELECT COUNT(*) FROM movimentacoes WHERE id = :id AND empresa_id = :empresa_id');
        $st->execute([':id' => $id, ':empresa_id' => $this->empresaId]);
        return (int) $st->fetchColumn() > 0;
    }

    /**
     * Lista o histórico com os dados do produto e de quem fez a movimentação.
     * Filtros disponíveis: produto, tipo e período (data inicial e final).
     */
    public function listar(array $filtros = []): array
    {
        $sql = 'SELECT m.*, p.codigo AS produto_codigo, p.nome AS produto_nome, u.nome AS usuario_nome,
                       v.numero AS venda_numero
                FROM movimentacoes m
                INNER JOIN produtos p ON p.id = m.produto_id AND p.empresa_id = m.empresa_id
                INNER JOIN usuarios u ON u.id = m.usuario_id AND u.empresa_id = m.empresa_id
                LEFT JOIN vendas v ON v.id = m.venda_id AND v.empresa_id = m.empresa_id
                WHERE m.empresa_id = :empresa_id';
        $params = [':empresa_id' => $this->empresaId];

        if ((int) ($filtros['produto_id'] ?? 0) > 0) {
            $sql .= ' AND m.produto_id = :produto_id';
            $params[':produto_id'] = (int) $filtros['produto_id'];
        }
        if (($filtros['tipo'] ?? '') !== '') {
            $sql .= ' AND m.tipo = :tipo';
            $params[':tipo'] = $filtros['tipo'];
        }
        if (($filtros['data_inicio'] ?? '') !== '') {
            $sql .= ' AND m.data_movimentacao >= :inicio';
            $params[':inicio'] = $filtros['data_inicio'] . ' 00:00:00';
        }
        if (($filtros['data_fim'] ?? '') !== '') {
            $sql .= ' AND m.data_movimentacao < :fim';
            $params[':fim'] = (new DateTime($filtros['data_fim']))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
        }

        $sql .= ' ORDER BY m.id DESC LIMIT 300';
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Mostra as últimas movimentações da empresa no painel. */
    public function recentes(int $limite = 6): array
    {
        $st = $this->pdo->prepare(
            'SELECT m.id, m.tipo, m.origem, m.quantidade, m.data_movimentacao, m.venda_id,
                    p.codigo AS produto_codigo, p.nome AS produto_nome, u.nome AS usuario_nome
             FROM movimentacoes m
             INNER JOIN produtos p ON p.id = m.produto_id AND p.empresa_id = m.empresa_id
             INNER JOIN usuarios u ON u.id = m.usuario_id AND u.empresa_id = m.empresa_id
             WHERE m.empresa_id = :empresa_id
             ORDER BY m.id DESC
             LIMIT ' . (int) $limite
        );
        $st->execute([':empresa_id' => $this->empresaId]);
        return $st->fetchAll();
    }
}