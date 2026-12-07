<?php
/**
 * Variáveis: $produtos, $vendas, $periodo ('dia'|'mes'), $serieVendas, $porCategoria, $estoque,
 *            $estoqueBaixo, $movimentacoes. Tudo já vem filtrado pela empresa do usuário.
 */
$totalEstoque = $estoque['normal'] + $estoque['baixo'] + $estoque['zerado'];
$descricaoPeriodo = $periodo === 'mes' ? 'nos últimos 12 meses' : 'nos últimos 30 dias';
?>
<div class="cabecalho-pagina">
    <div>
        <h1>Painel</h1>
        <p class="texto-suave">Visão geral de <?= e(Auth::empresaNome()) ?>.</p>
    </div>
    <a class="btn btn-primario" href="<?= e(url('vendas/nova')) ?>"><?= icone('vendas') ?> Nova venda</a>
</div>

<section class="indicadores" aria-label="Indicadores">
    <div class="indicador">
        <div class="indicador-rotulo">Produtos cadastrados</div>
        <div class="indicador-valor"><?= e($produtos['ativos']) ?></div>
        <div class="indicador-detalhe">ativos · <?= e($produtos['inativos']) ?> inativos</div>
    </div>
    <div class="indicador<?= $produtos['estoque_baixo'] > 0 ? ' indicador--alerta' : '' ?>">
        <div class="indicador-rotulo">Estoque baixo</div>
        <div class="indicador-valor"><?= e($produtos['estoque_baixo']) ?></div>
        <div class="indicador-detalhe">produtos no mínimo ou abaixo</div>
    </div>
    <div class="indicador">
        <div class="indicador-rotulo">Vendas hoje</div>
        <div class="indicador-valor"><?= e($vendas['qtd_hoje']) ?></div>
        <div class="indicador-detalhe"><?= e(moeda($vendas['valor_hoje'])) ?></div>
    </div>
    <div class="indicador">
        <div class="indicador-rotulo">Vendas no mês</div>
        <div class="indicador-valor"><?= e($vendas['qtd_mes']) ?></div>
        <div class="indicador-detalhe"><?= e(moeda($vendas['valor_mes'])) ?></div>
    </div>
    <div class="indicador">
        <div class="indicador-rotulo">Vendas realizadas</div>
        <div class="indicador-valor"><?= e($vendas['qtd_geral']) ?></div>
        <div class="indicador-detalhe"><?= e(moeda($vendas['valor_geral'])) ?> no total</div>
    </div>
</section>

<div class="painel-grade">
    <section class="painel span-2">
        <div class="grafico-cabecalho">
            <h2 class="painel-titulo">Vendas</h2>
            <div class="alternador" role="group" aria-label="Período do gráfico">
                <a class="alternador-opcao<?= $periodo === 'dia' ? ' ativo' : '' ?>" href="<?= e(url('dashboard/index', ['periodo' => 'dia'])) ?>"<?= $periodo === 'dia' ? ' aria-current="true"' : '' ?>>Por dia</a>
                <a class="alternador-opcao<?= $periodo === 'mes' ? ' ativo' : '' ?>" href="<?= e(url('dashboard/index', ['periodo' => 'mes'])) ?>"<?= $periodo === 'mes' ? ' aria-current="true"' : '' ?>>Por mês</a>
            </div>
        </div>
        <?php if ($serieVendas['qtd'] === 0): ?>
            <p class="vazio">Nenhuma venda finalizada <?= e($descricaoPeriodo) ?>.</p>
        <?php else: ?>
            <p class="texto-suave grafico-resumo"><?= e(moeda($serieVendas['total'])) ?> em <?= e($serieVendas['qtd']) ?> <?= $serieVendas['qtd'] === 1 ? 'venda finalizada' : 'vendas finalizadas' ?> <?= e($descricaoPeriodo) ?>.</p>
            <div class="grafico" data-grafico="barras" data-dados="<?= json_atributo($serieVendas) ?>">
                <noscript><p>Ative o JavaScript para ver o gráfico. O total do período está no texto acima.</p></noscript>
            </div>
        <?php endif; ?>
    </section>

    <section class="painel">
        <h2 class="painel-titulo">Situação do estoque</h2>
        <?php if ($totalEstoque === 0): ?>
            <p class="vazio">Nenhum produto ativo cadastrado.</p>
        <?php else: ?>
            <div class="grafico" data-grafico="estoque" data-dados="<?= json_atributo($estoque) ?>">
                <noscript>
                    <table class="tabela"><tbody>
                        <tr><td>Normal</td><td class="num"><?= e($estoque['normal']) ?></td></tr>
                        <tr><td>Baixo</td><td class="num"><?= e($estoque['baixo']) ?></td></tr>
                        <tr><td>Zerado</td><td class="num"><?= e($estoque['zerado']) ?></td></tr>
                    </tbody></table>
                </noscript>
            </div>
        <?php endif; ?>
    </section>

    <section class="painel">
        <h2 class="painel-titulo">Produtos por categoria</h2>
        <?php if ($porCategoria === []): ?>
            <p class="vazio">Nenhum produto ativo cadastrado.</p>
        <?php else: ?>
            <div class="grafico" data-grafico="pizza" data-dados="<?= json_atributo($porCategoria) ?>">
                <noscript>
                    <table class="tabela"><tbody>
                        <?php foreach ($porCategoria as $c): ?>
                            <tr><td><?= e($c['nome']) ?></td><td class="num"><?= e($c['total']) ?></td></tr>
                        <?php endforeach; ?>
                    </tbody></table>
                </noscript>
            </div>
        <?php endif; ?>
    </section>

    <section class="painel span-2">
        <h2 class="painel-titulo">Produtos para reposição</h2>
        <?php if ($estoqueBaixo === []): ?>
            <p class="vazio">Nenhum produto com estoque baixo.</p>
        <?php else: ?>
            <div class="tabela-wrap">
                <table class="tabela">
                    <thead>
                        <tr><th scope="col">Produto</th><th scope="col" class="num">Estoque</th><th scope="col" class="num">Mínimo</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($estoqueBaixo as $p): ?>
                        <tr>
                            <td>
                                <div class="produto-celula">
                                    <img class="produto-miniatura" src="<?= e(imagem_produto((int) $p['id'], $p['imagem'])) ?>" alt="" width="40" height="40" loading="lazy">
                                    <div><a href="<?= e(url('produtos/ver', ['id' => $p['id']])) ?>"><?= e($p['nome']) ?></a> <span class="texto-suave">(<?= e($p['codigo']) ?>)</span></div>
                                </div>
                            </td>
                            <td class="num"><span class="selo <?= (int) $p['estoque_atual'] === 0 ? 'selo-perigo' : 'selo-aviso' ?>"><?= e($p['estoque_atual']) ?></span></td>
                            <td class="num"><?= e($p['estoque_minimo']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="painel">
        <h2 class="painel-titulo">Movimentações recentes</h2>
        <?php if ($movimentacoes === []): ?>
            <p class="vazio">Nenhuma movimentação registrada.</p>
        <?php else: ?>
            <ul class="lista-movimentos">
                <?php foreach ($movimentacoes as $m): ?>
                    <li>
                        <span class="selo <?= $m['tipo'] === 'entrada' ? 'selo-sucesso' : ($m['tipo'] === 'saida' ? 'selo-perigo' : 'selo-aviso') ?>">
                            <?= e(Movimentacao::TIPOS[$m['tipo']] ?? $m['tipo']) ?> · <?= e($m['quantidade']) ?>
                        </span>
                        <span class="lista-movimentos-nome"><?= e($m['produto_nome']) ?></span>
                        <span class="texto-suave"><?= e(data_br($m['data_movimentacao'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p><a href="<?= e(url('movimentacoes/index')) ?>">Ver histórico completo</a></p>
        <?php endif; ?>
    </section>
</div>
