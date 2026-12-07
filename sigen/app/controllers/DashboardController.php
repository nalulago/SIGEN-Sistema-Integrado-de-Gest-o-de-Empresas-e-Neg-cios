<?php
declare(strict_types=1);

class DashboardController extends Controller
{
    /** Página inicial do sistema. Permite alternar o gráfico entre dia e mês. */
    public function acaoIndex(): void
    {
        $empresaId = Auth::empresaId();
        $produtos  = new ProdutoDAO($empresaId);
        $vendas    = new VendaDAO($empresaId);

        $periodo = $this->consulta('periodo') === 'mes' ? 'mes' : 'dia';

        $this->view('dashboard/index', [
            'titulo'        => 'Painel',
            'scripts'       => ['js/graficos.js'],
            'produtos'      => $produtos->resumo(),
            'vendas'        => $vendas->resumo(),
            'periodo'       => $periodo,
            'serieVendas'   => $periodo === 'mes' ? $vendas->vendasPorMes(12) : $vendas->vendasPorDia(30),
            'porCategoria'  => $produtos->produtosPorCategoria(),
            'estoque'       => $produtos->situacaoEstoque(),
            'estoqueBaixo'  => $produtos->listarEstoqueBaixo(8),
            'movimentacoes' => (new MovimentacaoDAO($empresaId))->recentes(6),
        ]);
    }
}