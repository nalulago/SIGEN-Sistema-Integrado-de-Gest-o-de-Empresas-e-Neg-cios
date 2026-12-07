<?php /** Variáveis: $venda (array), $itens, $documentos */ ?>
<div class="cabecalho-pagina">
    <div>
        <h1>Venda #<?= e($venda['numero']) ?>
            <span class="selo <?= $venda['status'] === 'finalizada' ? 'selo-sucesso' : 'selo-perigo' ?>"><?= $venda['status'] === 'finalizada' ? 'Finalizada' : 'Cancelada' ?></span>
        </h1>
    </div>
    <a class="btn btn-secundario" href="<?= e(url('vendas/index')) ?>">Voltar ao histórico</a>
</div>

<section class="painel">
    <dl class="dl-detalhes">
        <dt>Data</dt><dd><?= e(data_br($venda['data_venda'])) ?></dd>
        <dt>Vendedor</dt><dd><?= e($venda['usuario_nome']) ?></dd>
        <dt>Pagamento</dt><dd><?= e(Venda::FORMAS_PAGAMENTO[$venda['forma_pagamento']] ?? $venda['forma_pagamento']) ?></dd>
        <dt>Total</dt><dd><strong><?= e(moeda($venda['total'])) ?></strong></dd>
        <?php if ($venda['status'] === 'cancelada'): ?>
            <dt>Cancelada em</dt><dd><?= e(data_br($venda['cancelada_em'])) ?></dd>
            <dt>Motivo</dt><dd><?= e($venda['motivo_cancelamento']) ?></dd>
        <?php endif; ?>
    </dl>
</section>

<section class="painel">
    <h2 class="painel-titulo">Itens</h2>
    <div class="tabela-wrap">
        <table class="tabela">
            <thead>
                <tr>
                    <th scope="col">Produto</th><th scope="col" class="num">Qtd.</th>
                    <th scope="col" class="num">Preço unitário</th><th scope="col" class="num">Subtotal</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($itens as $i): ?>
                <tr>
                    <td>
                        <div class="produto-celula">
                            <img class="produto-miniatura" src="<?= e(imagem_produto((int) $i['produto_id'], $i['produto_imagem'])) ?>" alt="" width="44" height="44" loading="lazy">
                            <div><?= e($i['produto_nome']) ?> <span class="texto-suave">(<?= e($i['produto_codigo']) ?>)</span></div>
                        </div>
                    </td>
                    <td class="num"><?= e($i['quantidade']) ?></td>
                    <td class="num"><?= e(moeda($i['preco_unitario'])) ?></td>
                    <td class="num"><?= e(moeda($i['subtotal'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="painel">
    <h2 class="painel-titulo">Documentos</h2>
    <?php if ($documentos === []): ?>
        <p class="texto-suave">Nenhum documento anexado a esta venda.</p>
    <?php else: ?>
        <ul class="lista-simples">
            <?php foreach ($documentos as $d): ?>
                <li>
                    <a href="<?= e(url('documentos/baixar', ['id' => $d['id']])) ?>"><?= e($d['nome_original']) ?></a>
                    <span class="texto-suave">· <?= e(tamanho_arquivo($d['tamanho_bytes'])) ?> · <?= e(data_br($d['enviado_em'])) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <p><a class="btn btn-secundario btn-pequeno" href="<?= e(url('documentos/novo', ['tipo' => 'venda', 'numero' => $venda['numero']])) ?>">Anexar documento</a></p>
</section>

<?php if ($venda['status'] === 'finalizada' && Auth::ehAdmin()): ?>
    <section class="painel">
        <h2 class="painel-titulo">Cancelar venda</h2>
        <p class="texto-suave">Os produtos voltam ao estoque por meio de uma nova movimentação. A venda continua no histórico.</p>
        <form method="post" action="<?= e(url('vendas/cancelar', ['id' => $venda['id']])) ?>"
              data-confirmar="Cancelar a venda #<?= e($venda['numero']) ?>? Os produtos serão devolvidos ao estoque.">
            <?= csrf_campo() ?>
            <div class="campo">
                <label for="motivo">Motivo do cancelamento</label>
                <input type="text" id="motivo" name="motivo" maxlength="200" required>
            </div>
            <button type="submit" class="btn btn-perigo">Cancelar venda</button>
        </form>
    </section>
<?php endif; ?>
