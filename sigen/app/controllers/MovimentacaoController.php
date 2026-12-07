<?php
declare(strict_types=1);

class MovimentacaoController extends Controller
{
    /** Mostra o histórico de movimentações e permite filtrar os resultados. */
    public function acaoIndex(): void
    {
        $tipo = $this->consulta('tipo');
        if (!array_key_exists($tipo, Movimentacao::TIPOS)) {
            $tipo = '';
        }

        $filtros = [
            'produto_id'  => $this->idDaUrl('produto_id'),
            'tipo'        => $tipo,
            'data_inicio' => $this->dataFiltro('data_inicio'),
            'data_fim'    => $this->dataFiltro('data_fim'),
        ];

        $this->view('movimentacoes/index', [
            'titulo'        => 'Estoque',
            'movimentacoes' => (new MovimentacaoDAO(Auth::empresaId()))->listar($filtros),
            'produtos'      => (new ProdutoDAO(Auth::empresaId()))->listarTodosResumido(),
            'filtros'       => $filtros,
        ]);
    }

    public function acaoNova(): void
    {
        $this->formulario(['tipo' => 'entrada', 'data_movimentacao' => date('Y-m-d\TH:i')], [], '');
    }

    public function acaoSalvar(): void
    {
        $this->exigirPost();

        $v = new Validador($_POST);
        $tipo = $v->valor('tipo');

        $v->obrigatorio('produto_id', 'Produto');
        $v->obrigatorio('tipo', 'Tipo')->opcoes('tipo', 'Tipo', array_keys(Movimentacao::TIPOS));
        $v->obrigatorio('quantidade', $tipo === 'ajuste' ? 'Quantidade contada' : 'Quantidade');

        if ($tipo === 'ajuste') {
            $v->inteiro('quantidade', 'Quantidade contada', 0);            // o saldo final pode ser zero
            $v->obrigatorio('observacao', 'Observação (motivo do ajuste)');
        } else {
            $v->inteiro('quantidade', 'Quantidade', 1);                    // entrada ou saída precisa ser pelo menos 1
        }
        $v->tamanho('observacao', 'Observação', 0, 255);

        $produtoId = preg_match('/^\d+$/', $v->valor('produto_id')) ? (int) $v->valor('produto_id') : 0;
        if ($v->valor('produto_id') !== '' && $produtoId === 0) {
            $v->erro('produto_id', 'Selecione um produto válido.');
        }

        $data = null;
        if ($v->valor('data_movimentacao') !== '') {
            $momento = DateTime::createFromFormat('Y-m-d\TH:i', $v->valor('data_movimentacao'));
            if ($momento === false || $momento->format('Y-m-d\TH:i') !== $v->valor('data_movimentacao')) {
                $v->erro('data_movimentacao', 'Informe uma data e hora válidas.');
            } elseif ($momento > new DateTime()) {
                $v->erro('data_movimentacao', 'A data da movimentação não pode estar no futuro.');
            } else {
                $data = $momento->format('Y-m-d H:i:00');
            }
        }

        $dados = [
            'produto_id'        => $v->valor('produto_id'),
            'tipo'              => $v->valor('tipo'),
            'quantidade'        => $v->valor('quantidade'),
            'observacao'        => $v->valor('observacao'),
            'data_movimentacao' => $v->valor('data_movimentacao'),
        ];

        if (!$v->valido()) {
            $this->formulario($dados, $v->erros(), '');
            return;
        }

        try {
            (new MovimentacaoDAO(Auth::empresaId()))->movimentarManual(
                $produtoId,
                $v->valor('tipo'),
                (int) $v->valor('quantidade'),
                $v->valor('observacao') !== '' ? $v->valor('observacao') : null,
                $data,
                Auth::id()
            );
        } catch (RegraNegocioException $erro) {
            $this->formulario($dados, [], $erro->getMessage());
            return;
        }

        Sessao::flash('sucesso', 'Movimentação registrada e saldo atualizado.');
        $this->redirecionar('movimentacoes/index');
    }

    private function formulario(array $dados, array $erros, string $erroGeral): void
    {
        $this->view('movimentacoes/form', [
            'titulo'    => 'Nova movimentação',
            'dados'     => $dados,
            'erros'     => $erros,
            'erroGeral' => $erroGeral,
            'produtos'  => (new ProdutoDAO(Auth::empresaId()))->listarAtivos(),
        ]);
    }
}