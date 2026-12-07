<?php
declare(strict_types=1);

class VendaDAO extends TenantDAO
{
    /**
     * Finaliza a venda em uma única transação:
     *   1. Reserva o próximo número de venda da empresa. Se algo der errado,
     *      o número não é perdido.
     *   2. Verifica os produtos, o estoque e se estão ativos.
     *   3. Salva a venda e seus itens usando os preços do banco de dados.
     *   4. Atualiza o estoque e registra a saída de cada produto.
     *
     * Se ocorrer algum erro, todas as alterações são desfeitas.
     *
     * A chave UNIQUE (venda_id, produto_id, origem) no banco também evita
     * que o mesmo produto tenha duas baixas na mesma venda.
     *
     * @param array<int,int> $carrinho produto_id => quantidade
     * @return array{id:int, numero:int} id interno e número da venda na empresa
     * @throws RegraNegocioException
     */
    public function finalizar(array $carrinho, string $forma, int $usuarioId): array
    {
        if ($carrinho === []) {
            throw new RegraNegocioException('O carrinho está vazio.');
        }
        if (!array_key_exists($forma, Venda::FORMAS_PAGAMENTO)) {
            throw new RegraNegocioException('Forma de pagamento inválida.');
        }

        $ids = array_keys($carrinho);
        sort($ids);   // mantém a mesma ordem das travas para evitar conflitos entre vendas simultâneas

        $this->pdo->beginTransaction();
        try {
            // 1. Reserva o número da venda. As vendas da mesma empresa aguardam sua vez.
            $st = $this->pdo->prepare('SELECT proximo_numero_venda FROM empresas WHERE id = :id FOR UPDATE');
            $st->execute([':id' => $this->empresaId]);
            $numero = (int) $st->fetchColumn();
            $st->closeCursor();
            if ($numero < 1) {
                throw new RuntimeException('Empresa não encontrada ao reservar o número da venda.');
            }

            $buscar = $this->pdo->prepare(
                'SELECT id, nome, preco_venda, estoque_atual, ativo FROM produtos
                 WHERE id = :id AND empresa_id = :empresa_id FOR UPDATE'
            );

            // 2. Verifica os produtos do carrinho
            $linhas = [];
            $totalCentavos = 0;

            foreach ($ids as $produtoId) {
                $quantidade = (int) $carrinho[$produtoId];
                if ($quantidade < 1) {
                    throw new RegraNegocioException('Quantidade inválida no carrinho.');
                }

                $buscar->execute([':id' => (int) $produtoId, ':empresa_id' => $this->empresaId]);
                $produto = $buscar->fetch();
                $buscar->closeCursor();

                if (!$produto) {
                    throw new RegraNegocioException('Um dos produtos do carrinho não existe mais.');
                }
                if ((int) $produto['ativo'] !== 1) {
                    throw new RegraNegocioException("O produto \"{$produto['nome']}\" está inativo e não pode ser vendido.");
                }
                if ($quantidade > (int) $produto['estoque_atual']) {
                    throw new RegraNegocioException(
                        "Estoque insuficiente para \"{$produto['nome']}\" (disponível: {$produto['estoque_atual']})."
                    );
                }

                // Calcula os valores em centavos para evitar erros de arredondamento.
                $centavos = (int) round(((float) $produto['preco_venda']) * 100);
                $totalCentavos += $centavos * $quantidade;

                $linhas[(int) $produtoId] = [
                    'quantidade' => $quantidade,
                    'centavos'   => $centavos,
                    'estoque'    => (int) $produto['estoque_atual'],
                ];
            }

            // 3. Salva a venda e os itens
            $vendaId = $this->inserirVenda(new Venda([
                'numero'          => $numero,
                'usuario_id'      => $usuarioId,
                'total'           => self::formatarCentavos($totalCentavos),
                'forma_pagamento' => $forma,
                'status'          => 'finalizada',
            ]));

            $proximo = $this->pdo->prepare('UPDATE empresas SET proximo_numero_venda = proximo_numero_venda + 1 WHERE id = :id');
            $proximo->execute([':id' => $this->empresaId]);

            // 4. Atualiza o estoque e registra as movimentações de saída
            $baixa = $this->pdo->prepare(
                'UPDATE produtos SET estoque_atual = estoque_atual - :q1
                 WHERE id = :id AND empresa_id = :empresa_id AND estoque_atual >= :q2'
            );
            $movimentacoes = new MovimentacaoDAO($this->empresaId);

            foreach ($linhas as $produtoId => $linha) {
                $this->inserirItem(new ItemVenda([
                    'venda_id'       => $vendaId,
                    'produto_id'     => $produtoId,
                    'quantidade'     => $linha['quantidade'],
                    'preco_unitario' => self::formatarCentavos($linha['centavos']),
                    'subtotal'       => self::formatarCentavos($linha['centavos'] * $linha['quantidade']),
                ]));

                $baixa->execute([
                    ':q1'         => $linha['quantidade'],
                    ':id'         => $produtoId,
                    ':empresa_id' => $this->empresaId,
                    ':q2'         => $linha['quantidade'],
                ]);
                if ($baixa->rowCount() !== 1) {
                    throw new RegraNegocioException('Não foi possível baixar o estoque. Tente novamente.');
                }

                $movimentacoes->inserir(new Movimentacao([
                    'produto_id'      => $produtoId,
                    'usuario_id'      => $usuarioId,
                    'venda_id'        => $vendaId,
                    'tipo'            => 'saida',
                    'origem'          => 'venda',
                    'quantidade'      => $linha['quantidade'],
                    'saldo_anterior'  => $linha['estoque'],
                    'saldo_posterior' => $linha['estoque'] - $linha['quantidade'],
                    'observacao'      => 'Venda #' . $numero,
                ]));
            }

            $this->pdo->commit();
            return ['id' => $vendaId, 'numero' => $numero];
        } catch (Throwable $erro) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $erro;
        }
    }

    /**
     * Cancela a venda em uma única transação.
     * Devolve os produtos ao estoque, registra as entradas e altera o status
     * da venda para cancelada.
     *
     * A venda só pode ser cancelada se ainda estiver finalizada. Assim,
     * um segundo cancelamento não devolve os produtos novamente.
     * Vendas de outras empresas não são encontradas.
     *
     * @throws RegraNegocioException
     */
    public function cancelar(int $vendaId, string $motivo, int $usuarioId): void
    {
        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare(
                'SELECT id, numero, status FROM vendas WHERE id = :id AND empresa_id = :empresa_id FOR UPDATE'
            );
            $st->execute([':id' => $vendaId, ':empresa_id' => $this->empresaId]);
            $venda = $st->fetch();
            $st->closeCursor();

            if (!$venda) {
                throw new RegraNegocioException('Venda não encontrada.');
            }
            if ($venda['status'] !== 'finalizada') {
                throw new RegraNegocioException('Esta venda já foi cancelada.');
            }

            $numero  = (int) $venda['numero'];
            $trava   = $this->pdo->prepare('SELECT estoque_atual FROM produtos WHERE id = :id AND empresa_id = :empresa_id FOR UPDATE');
            $devolve = $this->pdo->prepare(
                'UPDATE produtos SET estoque_atual = estoque_atual + :q WHERE id = :id AND empresa_id = :empresa_id'
            );
            $movimentacoes = new MovimentacaoDAO($this->empresaId);

            foreach ($this->itens($vendaId) as $item) {
                $produtoId  = (int) $item['produto_id'];
                $quantidade = (int) $item['quantidade'];

                $trava->execute([':id' => $produtoId, ':empresa_id' => $this->empresaId]);
                $saldo = (int) $trava->fetchColumn();
                $trava->closeCursor();

                $devolve->execute([':q' => $quantidade, ':id' => $produtoId, ':empresa_id' => $this->empresaId]);

                $movimentacoes->inserir(new Movimentacao([
                    'produto_id'      => $produtoId,
                    'usuario_id'      => $usuarioId,
                    'venda_id'        => $vendaId,
                    'tipo'            => 'entrada',
                    'origem'          => 'cancelamento',
                    'quantidade'      => $quantidade,
                    'saldo_anterior'  => $saldo,
                    'saldo_posterior' => $saldo + $quantidade,
                    'observacao'      => "Cancelamento da venda #$numero: $motivo",
                ]));
            }

            $atualiza = $this->pdo->prepare(
                "UPDATE vendas SET status = 'cancelada', cancelada_em = NOW(), motivo_cancelamento = :motivo
                 WHERE id = :id AND empresa_id = :empresa_id AND status = 'finalizada'"
            );
            $atualiza->execute([':motivo' => $motivo, ':id' => $vendaId, ':empresa_id' => $this->empresaId]);
            if ($atualiza->rowCount() !== 1) {
                throw new RegraNegocioException('Esta venda já foi cancelada.');
            }

            $this->pdo->commit();
        } catch (Throwable $erro) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $erro;
        }
    }

    private function inserirVenda(Venda $v): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO vendas (empresa_id, numero, usuario_id, total, forma_pagamento, status)
             VALUES (:empresa_id, :numero, :usuario_id, :total, :forma, :status)'
        );
        $st->execute([
            ':empresa_id' => $this->empresaId,
            ':numero'     => (int) $v->numero,
            ':usuario_id' => (int) $v->usuario_id,
            ':total'      => $v->total,
            ':forma'      => $v->forma_pagamento,
            ':status'     => $v->status,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    private function inserirItem(ItemVenda $i): void
    {
        $st = $this->pdo->prepare(
            'INSERT INTO itens_venda (empresa_id, venda_id, produto_id, quantidade, preco_unitario, subtotal)
             VALUES (:empresa_id, :venda_id, :produto_id, :quantidade, :preco, :subtotal)'
        );
        $st->execute([
            ':empresa_id' => $this->empresaId,
            ':venda_id'   => (int) $i->venda_id,
            ':produto_id' => (int) $i->produto_id,
            ':quantidade' => (int) $i->quantidade,
            ':preco'      => $i->preco_unitario,
            ':subtotal'   => $i->subtotal,
        ]);
    }

    /** Exemplo: 10990 vira "109.90". */
    public static function formatarCentavos(int $centavos): string
    {
        return number_format($centavos / 100, 2, '.', '');
    }

    /** Busca o ID interno usando o número da venda. Retorna null se não encontrar na empresa. */
    public function idPorNumero(int $numero): ?int
    {
        $st = $this->pdo->prepare('SELECT id FROM vendas WHERE numero = :numero AND empresa_id = :empresa_id');
        $st->execute([':numero' => $numero, ':empresa_id' => $this->empresaId]);
        $id = $st->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function buscarPorId(int $id): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT v.*, u.nome AS usuario_nome
             FROM vendas v
             INNER JOIN usuarios u ON u.id = v.usuario_id AND u.empresa_id = v.empresa_id
             WHERE v.id = :id AND v.empresa_id = :empresa_id'
        );
        $st->execute([':id' => $id, ':empresa_id' => $this->empresaId]);
        $linha = $st->fetch();
        return $linha ?: null;
    }

    public function itens(int $vendaId): array
    {
        $st = $this->pdo->prepare(
            'SELECT i.*, p.codigo AS produto_codigo, p.nome AS produto_nome, p.imagem AS produto_imagem
             FROM itens_venda i
             INNER JOIN produtos p ON p.id = i.produto_id AND p.empresa_id = i.empresa_id
             WHERE i.venda_id = :id AND i.empresa_id = :empresa_id
             ORDER BY i.produto_id'
        );
        $st->execute([':id' => $vendaId, ':empresa_id' => $this->empresaId]);
        return $st->fetchAll();
    }

    /** Lista as vendas da empresa com os filtros informados. */
    public function listar(array $filtros = []): array
    {
        $sql = 'SELECT v.id, v.numero, v.total, v.forma_pagamento, v.status, v.data_venda, u.nome AS usuario_nome,
                       (SELECT COUNT(*) FROM itens_venda i WHERE i.venda_id = v.id AND i.empresa_id = v.empresa_id) AS total_itens
                FROM vendas v
                INNER JOIN usuarios u ON u.id = v.usuario_id AND u.empresa_id = v.empresa_id
                WHERE v.empresa_id = :empresa_id';
        $params = [':empresa_id' => $this->empresaId];

        if ((int) ($filtros['numero'] ?? 0) > 0) {
            $sql .= ' AND v.numero = :numero';
            $params[':numero'] = (int) $filtros['numero'];
        }
        if (in_array($filtros['status'] ?? '', ['finalizada', 'cancelada'], true)) {
            $sql .= ' AND v.status = :status';
            $params[':status'] = $filtros['status'];
        }
        if (($filtros['data_inicio'] ?? '') !== '') {
            $sql .= ' AND v.data_venda >= :inicio';
            $params[':inicio'] = $filtros['data_inicio'] . ' 00:00:00';
        }
        if (($filtros['data_fim'] ?? '') !== '') {
            $sql .= ' AND v.data_venda < :fim';
            $params[':fim'] = (new DateTime($filtros['data_fim']))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
        }

        $sql .= ' ORDER BY v.numero DESC LIMIT 300';
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Retorna os totais das vendas finalizadas para os indicadores do painel. */
    public function resumo(): array
    {
        $st = $this->pdo->prepare(
            "SELECT COUNT(*) AS qtd_geral,
                    COALESCE(SUM(total), 0) AS valor_geral,
                    COALESCE(SUM(DATE(data_venda) = CURDATE()), 0) AS qtd_hoje,
                    COALESCE(SUM(CASE WHEN DATE(data_venda) = CURDATE() THEN total ELSE 0 END), 0) AS valor_hoje,
                    COALESCE(SUM(YEAR(data_venda) = YEAR(CURDATE()) AND MONTH(data_venda) = MONTH(CURDATE())), 0) AS qtd_mes,
                    COALESCE(SUM(CASE WHEN YEAR(data_venda) = YEAR(CURDATE()) AND MONTH(data_venda) = MONTH(CURDATE()) THEN total ELSE 0 END), 0) AS valor_mes
             FROM vendas
             WHERE empresa_id = :empresa_id AND status = 'finalizada'"
        );
        $st->execute([':empresa_id' => $this->empresaId]);
        $linha = $st->fetch();

        return [
            'qtd_geral'   => (int) $linha['qtd_geral'],
            'valor_geral' => $linha['valor_geral'],
            'qtd_hoje'    => (int) $linha['qtd_hoje'],
            'valor_hoje'  => $linha['valor_hoje'],
            'qtd_mes'     => (int) $linha['qtd_mes'],
            'valor_mes'   => $linha['valor_mes'],
        ];
    }

    /**
     * Gráfico de vendas finalizadas por dia nos últimos $dias dias, contando hoje.
     * Os dias sem vendas também aparecem com valor zero.
     * A data atual é consultada no banco, assim como nos indicadores do painel.
     *
     * @return array{rotulos:string[], valores:float[], quantidades:int[], total:float, qtd:int}
     */
    public function vendasPorDia(int $dias = 30): array
    {
        $hoje   = new DateTime((string) $this->pdo->query('SELECT CURDATE()')->fetchColumn());
        $inicio = (clone $hoje)->modify('-' . ($dias - 1) . ' days');
        $fim    = (clone $hoje)->modify('+1 day');

        $st = $this->pdo->prepare(
            "SELECT DATE(data_venda) AS periodo, COUNT(*) AS qtd, COALESCE(SUM(total), 0) AS valor
             FROM vendas
             WHERE empresa_id = :empresa_id AND status = 'finalizada'
               AND data_venda >= :inicio AND data_venda < :fim
             GROUP BY DATE(data_venda)"
        );
        $st->execute([
            ':empresa_id' => $this->empresaId,
            ':inicio'     => $inicio->format('Y-m-d') . ' 00:00:00',
            ':fim'        => $fim->format('Y-m-d') . ' 00:00:00',
        ]);

        $porDia = [];
        foreach ($st->fetchAll() as $linha) {
            $porDia[(string) $linha['periodo']] = $linha;
        }

        $serie = ['rotulos' => [], 'valores' => [], 'quantidades' => [], 'total' => 0.0, 'qtd' => 0];
        for ($dia = clone $inicio; $dia < $fim; $dia->modify('+1 day')) {
            $chave = $dia->format('Y-m-d');
            $valor = (float) ($porDia[$chave]['valor'] ?? 0);
            $qtd   = (int) ($porDia[$chave]['qtd'] ?? 0);

            $serie['rotulos'][]     = $dia->format('d/m');
            $serie['valores'][]     = $valor;
            $serie['quantidades'][] = $qtd;
            $serie['total']        += $valor;
            $serie['qtd']          += $qtd;
        }
        return $serie;
    }

    /**
     * Gráfico de vendas finalizadas por mês nos últimos $meses meses, incluindo o atual.
     *
     * @return array{rotulos:string[], valores:float[], quantidades:int[], total:float, qtd:int}
     */
    public function vendasPorMes(int $meses = 12): array
    {
        $hoje    = new DateTime((string) $this->pdo->query('SELECT CURDATE()')->fetchColumn());
        $primeiro = new DateTime($hoje->format('Y-m-01'));
        $inicio  = (clone $primeiro)->modify('-' . ($meses - 1) . ' months');
        $fim     = (clone $primeiro)->modify('+1 month');

        $st = $this->pdo->prepare(
            "SELECT DATE_FORMAT(data_venda, '%Y-%m') AS periodo, COUNT(*) AS qtd, COALESCE(SUM(total), 0) AS valor
             FROM vendas
             WHERE empresa_id = :empresa_id AND status = 'finalizada'
               AND data_venda >= :inicio AND data_venda < :fim
             GROUP BY DATE_FORMAT(data_venda, '%Y-%m')"
        );
        $st->execute([
            ':empresa_id' => $this->empresaId,
            ':inicio'     => $inicio->format('Y-m-d') . ' 00:00:00',
            ':fim'        => $fim->format('Y-m-d') . ' 00:00:00',
        ]);

        $porMes = [];
        foreach ($st->fetchAll() as $linha) {
            $porMes[(string) $linha['periodo']] = $linha;
        }

        $nomes = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
        $serie = ['rotulos' => [], 'valores' => [], 'quantidades' => [], 'total' => 0.0, 'qtd' => 0];
        for ($mes = clone $inicio; $mes < $fim; $mes->modify('+1 month')) {
            $chave = $mes->format('Y-m');
            $valor = (float) ($porMes[$chave]['valor'] ?? 0);
            $qtd   = (int) ($porMes[$chave]['qtd'] ?? 0);

            $serie['rotulos'][]     = $nomes[(int) $mes->format('n') - 1] . '/' . $mes->format('y');
            $serie['valores'][]     = $valor;
            $serie['quantidades'][] = $qtd;
            $serie['total']        += $valor;
            $serie['qtd']          += $qtd;
        }
        return $serie;
    }
}