<?php
declare(strict_types=1);

class VendaController extends Controller
{
    /** Mostra o histórico de vendas. */
    public function acaoIndex(): void
    {
        $status = $this->consulta('status');
        if (!in_array($status, ['finalizada', 'cancelada'], true)) {
            $status = '';
        }

        $filtros = [
            'numero'      => $this->idDaUrl('numero'),
            'status'      => $status,
            'data_inicio' => $this->dataFiltro('data_inicio'),
            'data_fim'    => $this->dataFiltro('data_fim'),
        ];

        $this->view('vendas/index', [
            'titulo'  => 'Vendas',
            'vendas'  => (new VendaDAO(Auth::empresaId()))->listar($filtros),
            'filtros' => $filtros,
        ]);
    }

    /** Tela de venda, com busca de produtos, carrinho e finalização. */
    public function acaoNova(): void
    {
        $busca = $this->consulta('q');
        $produtoDAO = new ProdutoDAO(Auth::empresaId());

        $carrinho = Carrinho::itens();
        $produtosDoCarrinho = $produtoDAO->buscarPorIds(array_keys($carrinho));

        $linhas = [];
        $totalCentavos = 0;
        foreach ($carrinho as $produtoId => $quantidade) {
            $produto = $produtosDoCarrinho[(int) $produtoId] ?? null;
            if ($produto === null) {
                Carrinho::remover((int) $produtoId);   // remove do carrinho se o produto não for encontrado
                continue;
            }

            $centavos = (int) round(((float) $produto['preco_venda']) * 100);
            $subtotal = $centavos * (int) $quantidade;
            $totalCentavos += $subtotal;

            $linhas[] = [
                'id'          => (int) $produtoId,
                'codigo'      => $produto['codigo'],
                'nome'        => $produto['nome'],
                'imagem'      => $produto['imagem'],
                'preco'       => VendaDAO::formatarCentavos($centavos),
                'quantidade'  => (int) $quantidade,
                'subtotal'    => VendaDAO::formatarCentavos($subtotal),
                'estoque'     => (int) $produto['estoque_atual'],
                'ativo'       => (int) $produto['ativo'] === 1,
            ];
        }

        $this->view('vendas/pdv', [
            'titulo'     => 'Nova venda',
            'busca'      => $busca,
            'resultados' => $produtoDAO->buscarParaVenda($busca),
            'linhas'     => $linhas,
            'total'      => VendaDAO::formatarCentavos($totalCentavos),
        ]);
    }

    /** Adiciona um produto ao carrinho, que fica salvo na sessão. */
    public function acaoAdicionar(): void
    {
        $this->exigirPost();

        $produto = $this->produtoDaRequisicao();
        $quantidade = $this->quantidadeDaRequisicao();
        $q = $this->post('q');

        if ($produto !== null && $quantidade !== null) {
            $novaQuantidade = Carrinho::quantidadeDe((int) $produto->id) + $quantidade;
            if ($this->cabeNoEstoque($produto, $novaQuantidade)) {
                Carrinho::definir((int) $produto->id, $novaQuantidade);
            }
        }

        $this->voltarAoPdv($q);
    }

    /** Atualiza a quantidade de um produto que já está no carrinho. */
    public function acaoAtualizar(): void
    {
        $this->exigirPost();

        $produto = $this->produtoDaRequisicao();
        $quantidade = $this->quantidadeDaRequisicao();

        if ($produto !== null && $quantidade !== null && $this->cabeNoEstoque($produto, $quantidade)) {
            Carrinho::definir((int) $produto->id, $quantidade);
        }

        $this->voltarAoPdv($this->post('q'));
    }

    public function acaoRemover(): void
    {
        $this->exigirPost();
        $id = $this->post('produto_id');
        if (preg_match('/^\d+$/', $id)) {
            Carrinho::remover((int) $id);
        }
        $this->voltarAoPdv($this->post('q'));
    }

    public function acaoLimpar(): void
    {
        $this->exigirPost();
        Carrinho::limpar();
        Sessao::flash('aviso', 'Carrinho esvaziado.');
        $this->voltarAoPdv('');
    }

    /** Finaliza a venda, registra os itens e atualiza o estoque em uma transação. */
    public function acaoFinalizar(): void
    {
        $this->exigirPost();

        $v = new Validador($_POST);
        $v->obrigatorio('forma_pagamento', 'Forma de pagamento')
          ->opcoes('forma_pagamento', 'Forma de pagamento', array_keys(Venda::FORMAS_PAGAMENTO));

        if (Carrinho::vazio()) {
            Sessao::flash('erro', 'O carrinho está vazio.');
            $this->voltarAoPdv('');
        }
        if (!$v->valido()) {
            Sessao::flash('erro', $v->erros()['forma_pagamento']);
            $this->voltarAoPdv('');
        }

        try {
            $venda = (new VendaDAO(Auth::empresaId()))->finalizar(Carrinho::itens(), $v->valor('forma_pagamento'), Auth::id());
        } catch (RegraNegocioException $erro) {
            Sessao::flash('erro', $erro->getMessage());
            $this->voltarAoPdv('');
        }

        Carrinho::limpar();
        Sessao::flash('sucesso', "Venda #{$venda['numero']} finalizada e estoque atualizado.");
        $this->redirecionar('vendas/ver', ['id' => $venda['id']]);
    }

    public function acaoVer(): void
    {
        $dao = new VendaDAO(Auth::empresaId());
        $venda = $dao->buscarPorId($this->idDaUrl());
        if ($venda === null) {
            $this->naoEncontrado();
        }

        $this->view('vendas/ver', [
            'titulo'     => 'Venda #' . $venda['numero'],
            'venda'      => $venda,
            'itens'      => $dao->itens((int) $venda['id']),
            'documentos' => (new DocumentoDAO(Auth::empresaId()))->listarPorVenda((int) $venda['id']),
        ]);
    }

    /** Cancela a venda e devolve os produtos ao estoque. Apenas administradores podem fazer isso. */
    public function acaoCancelar(): void
    {
        $this->exigirPost();
        $this->exigirAdmin();

        $id = $this->idDaUrl();
        $dao = new VendaDAO(Auth::empresaId());
        $venda = $dao->buscarPorId($id);   // busca apenas vendas da empresa logada
        if ($venda === null) {
            $this->naoEncontrado();
        }

        $v = new Validador($_POST);
        $v->obrigatorio('motivo', 'Motivo do cancelamento')->tamanho('motivo', 'Motivo do cancelamento', 3, 200);
        if (!$v->valido()) {
            Sessao::flash('erro', $v->erros()['motivo']);
            $this->redirecionar('vendas/ver', ['id' => $id]);
        }

        try {
            $dao->cancelar($id, $v->valor('motivo'), Auth::id());
            Sessao::flash('sucesso', "Venda #{$venda['numero']} cancelada e produtos devolvidos ao estoque.");
        } catch (RegraNegocioException $erro) {
            Sessao::flash('erro', $erro->getMessage());
        }

        $this->redirecionar('vendas/ver', ['id' => $id]);
    }

    // Funções auxiliares usadas na tela de venda.

    private function voltarAoPdv(string $busca): void
    {
        $this->redirecionar('vendas/nova', $busca !== '' ? ['q' => $busca] : []);
    }

    private function produtoDaRequisicao(): ?Produto
    {
        $id = $this->post('produto_id');
        if (!preg_match('/^\d+$/', $id)) {
            Sessao::flash('erro', 'Produto inválido.');
            return null;
        }

        $produto = (new ProdutoDAO(Auth::empresaId()))->buscarPorId((int) $id);
        if ($produto === null || (int) $produto->ativo !== 1) {
            Sessao::flash('erro', 'Produto não encontrado ou inativo.');
            return null;
        }
        return $produto;
    }

    private function quantidadeDaRequisicao(): ?int
    {
        $v = new Validador($_POST);
        $v->obrigatorio('quantidade', 'Quantidade')->inteiro('quantidade', 'Quantidade', 1);
        if (!$v->valido()) {
            Sessao::flash('erro', $v->erros()['quantidade']);
            return null;
        }
        return (int) $v->valor('quantidade');
    }

    private function cabeNoEstoque(Produto $produto, int $quantidade): bool
    {
        if ($quantidade > (int) $produto->estoque_atual) {
            Sessao::flash('erro', "Estoque insuficiente para \"{$produto->nome}\" (disponível: {$produto->estoque_atual}).");
            return false;
        }
        return true;
    }
}