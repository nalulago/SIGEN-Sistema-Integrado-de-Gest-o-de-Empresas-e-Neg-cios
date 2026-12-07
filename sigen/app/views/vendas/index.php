<?php /** Variáveis: $vendas, $filtros */ ?>
<div class="cabecalho-pagina">
    <div>
        <h1>Vendas</h1>
        <p class="texto-suave">Histórico de vendas realizadas.</p>
    </div>
    <a class="btn btn-primario" href="<?= e(url('vendas/nova')) ?>"><?= icone('vendas') ?> Nova venda</a>
</div>

<form method="get" action="index.php" class="filtros">
    <input type="hidden" name="rota" value="vendas/index">
    <div class="campo">
        <label for="numero">Nº da venda</label>
        <input type="text" id="numero" name="numero" inputmode="numeric" value="<?= $filtros['numero'] > 0 ? e($filtros['numero']) : '' ?>">
    </div>
    <div class="campo">
        <label for="status">Situação</label>
        <select id="status" name="status">
            <option value="">Todas</option>
            <option value="finalizada"<?= selecionado($filtros['status'], 'finalizada') ?>>Finalizadas</option>
            <option value="cancelada"<?= selecionado($filtros['status'], 'cancelada') ?>>Canceladas</option>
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
    <a class="btn btn-secundario" href="<?= e(url('vendas/index')) ?>">Limpar</a>
</form>

<section class="painel">
    <?php if ($vendas === []): ?>
        <p class="vazio">Nenhuma venda encontrada.</p>
    <?php else: ?>
        <div class="tabela-wrap">
            <table class="tabela">
                <thead>
                    <tr>
                        <th scope="col">Nº</th><th scope="col">Data</th><th scope="col">Vendedor</th>
                        <th scope="col" class="num">Itens</th><th scope="col">Pagamento</th>
                        <th scope="col" class="num">Total</th><th scope="col">Situação</th><th scope="col"></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($vendas as $v): ?>
                    <tr>
                        <td><?= e($v['numero']) ?></td>
                        <td><?= e(data_br($v['data_venda'])) ?></td>
                        <td><?= e($v['usuario_nome']) ?></td>
                        <td class="num"><?= e($v['total_itens']) ?></td>
                        <td><?= e(Venda::FORMAS_PAGAMENTO[$v['forma_pagamento']] ?? $v['forma_pagamento']) ?></td>
                        <td class="num"><?= e(moeda($v['total'])) ?></td>
                        <td><span class="selo <?= $v['status'] === 'finalizada' ? 'selo-sucesso' : 'selo-perigo' ?>"><?= $v['status'] === 'finalizada' ? 'Finalizada' : 'Cancelada' ?></span></td>
                        <td><a class="btn btn-secundario btn-pequeno" href="<?= e(url('vendas/ver', ['id' => $v['id']])) ?>">Ver</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
