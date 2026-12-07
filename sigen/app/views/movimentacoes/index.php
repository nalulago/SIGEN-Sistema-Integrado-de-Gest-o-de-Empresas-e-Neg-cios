<?php /** Variáveis: $movimentacoes, $produtos, $filtros */ ?>
<div class="cabecalho-pagina">
    <div>
        <h1>Estoque</h1>
        <p class="texto-suave">Histórico de entradas, saídas e ajustes.</p>
    </div>
    <a class="btn btn-primario" href="<?= e(url('movimentacoes/nova')) ?>">Nova movimentação</a>
</div>

<form method="get" action="index.php" class="filtros">
    <input type="hidden" name="rota" value="movimentacoes/index">
    <div class="campo">
        <label for="produto_id">Produto</label>
        <select id="produto_id" name="produto_id">
            <option value="">Todos</option>
            <?php foreach ($produtos as $p): ?>
                <option value="<?= e($p['id']) ?>"<?= selecionado($filtros['produto_id'], $p['id']) ?>><?= e($p['nome']) ?> (<?= e($p['codigo']) ?>)</option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="tipo">Tipo</label>
        <select id="tipo" name="tipo">
            <option value="">Todos</option>
            <?php foreach (Movimentacao::TIPOS as $valor => $rotulo): ?>
                <option value="<?= e($valor) ?>"<?= selecionado($filtros['tipo'], $valor) ?>><?= e($rotulo) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="data_inicio">De</label>
        <input type="date" id="data_inicio" name="data_inicio" value="<?= e($filtros['data_inicio']) ?>">
    </div>
    <div class="campo">
        <label for="data_fim">Até</label>
        <input type="date" id="data_fim" name="data_fim" value="<?= e($filtros['data_fim']) ?>">
    </div>
    <button type="submit" class="btn btn-secundario">Filtrar</button>
    <a class="btn btn-secundario" href="<?= e(url('movimentacoes/index')) ?>">Limpar</a>
</form>

<section class="painel">
    <?php if ($movimentacoes === []): ?>
        <p class="vazio">Nenhuma movimentação encontrada.</p>
    <?php else: ?>
        <div class="tabela-wrap">
            <table class="tabela">
                <thead>
                    <tr>
                        <th scope="col">Nº</th><th scope="col">Data</th><th scope="col">Produto</th><th scope="col">Tipo</th>
                        <th scope="col">Origem</th><th scope="col" class="num">Qtd.</th><th scope="col" class="num">Saldo</th>
                        <th scope="col">Responsável</th><th scope="col">Observação</th><th scope="col"></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($movimentacoes as $m): ?>
                    <tr>
                        <td><?= e($m['id']) ?></td>
                        <td><?= e(data_br($m['data_movimentacao'])) ?></td>
                        <td><?= e($m['produto_nome']) ?> <span class="texto-suave">(<?= e($m['produto_codigo']) ?>)</span></td>
                        <td>
                            <span class="selo <?= $m['tipo'] === 'entrada' ? 'selo-sucesso' : ($m['tipo'] === 'saida' ? 'selo-perigo' : 'selo-aviso') ?>">
                                <?= e(Movimentacao::TIPOS[$m['tipo']] ?? $m['tipo']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($m['venda_id'] !== null): ?>
                                <a href="<?= e(url('vendas/ver', ['id' => $m['venda_id']])) ?>"><?= e(Movimentacao::ORIGENS[$m['origem']] ?? $m['origem']) ?> #<?= e($m['venda_numero']) ?></a>
                            <?php else: ?>
                                <?= e(Movimentacao::ORIGENS[$m['origem']] ?? $m['origem']) ?>
                            <?php endif; ?>
                        </td>
                        <td class="num"><?= e($m['quantidade']) ?></td>
                        <td class="num"><?= e($m['saldo_anterior']) ?> → <?= e($m['saldo_posterior']) ?></td>
                        <td><?= e($m['usuario_nome']) ?></td>
                        <td><?= e($m['observacao'] ?? '') ?></td>
                        <td><a class="btn btn-secundario btn-pequeno" href="<?= e(url('documentos/novo', ['tipo' => 'movimentacao', 'numero' => $m['id']])) ?>">Anexar</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="texto-suave">Mostrando as 300 movimentações mais recentes que atendem ao filtro.</p>
    <?php endif; ?>
</section>
