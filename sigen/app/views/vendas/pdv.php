<?php /** Variáveis: $busca, $resultados, $linhas, $total */ ?>
<div class="cabecalho-pagina">
    <div>
        <h1>Nova venda</h1>
        <p class="texto-suave">Busque os produtos, monte o carrinho e finalize. O estoque só muda ao finalizar.</p>
    </div>
    <a class="btn btn-secundario" href="<?= e(url('vendas/index')) ?>">Histórico de vendas</a>
</div>

<div class="pdv">
    <section class="painel">
        <h2 class="painel-titulo">Produtos</h2>

        <form method="get" action="index.php" class="filtros">
            <input type="hidden" name="rota" value="vendas/nova">
            <div class="campo">
                <label for="q">Buscar produto</label>
                <input type="text" id="q" name="q" value="<?= e($busca) ?>" placeholder="Nome ou código" autofocus>
            </div>
            <button type="submit" class="btn btn-secundario">Buscar</button>
        </form>

        <?php if ($resultados === []): ?>
            <p class="vazio">Nenhum produto ativo encontrado.</p>
        <?php else: ?>
            <div class="tabela-wrap">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th scope="col">Produto</th><th scope="col" class="num">Preço</th>
                            <th scope="col" class="num">Estoque</th><th scope="col">Adicionar</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($resultados as $p): ?>
                        <tr>
                            <td>
                                <div class="produto-celula">
                                    <img class="produto-miniatura" src="<?= e(imagem_produto((int) $p['id'], $p['imagem'])) ?>" alt="" width="44" height="44" loading="lazy">
                                    <div><?= e($p['nome']) ?> <span class="texto-suave">(<?= e($p['codigo']) ?>)</span></div>
                                </div>
                            </td>
                            <td class="num"><?= e(moeda($p['preco_venda'])) ?></td>
                            <td class="num"><?= e($p['estoque_atual']) ?></td>
                            <td>
                                <?php if ((int) $p['estoque_atual'] > 0): ?>
                                    <form method="post" class="acoes" action="<?= e(url('vendas/adicionar')) ?>">
                                        <?= csrf_campo() ?>
                                        <input type="hidden" name="produto_id" value="<?= e($p['id']) ?>">
                                        <input type="hidden" name="q" value="<?= e($busca) ?>">
                                        <input type="number" class="entrada entrada-pequena" name="quantidade" value="1" min="1" max="<?= e($p['estoque_atual']) ?>" aria-label="Quantidade de <?= e($p['nome']) ?>">
                                        <button type="submit" class="btn btn-primario btn-pequeno">Adicionar</button>
                                    </form>
                                <?php else: ?>
                                    <span class="selo selo-neutro">Sem estoque</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="texto-suave">Mostrando até 30 produtos. Refine a busca para encontrar outros.</p>
        <?php endif; ?>
    </section>

    <section class="painel">
        <h2 class="painel-titulo">Carrinho</h2>

        <?php if ($linhas === []): ?>
            <p class="vazio">O carrinho está vazio.</p>
        <?php else: ?>
            <div class="tabela-wrap">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th scope="col">Produto</th><th scope="col">Qtd.</th>
                            <th scope="col" class="num">Subtotal</th><th scope="col"></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($linhas as $l): ?>
                        <tr>
                            <td>
                                <div class="produto-celula">
                                    <img class="produto-miniatura" src="<?= e(imagem_produto((int) $l['id'], $l['imagem'])) ?>" alt="" width="44" height="44" loading="lazy">
                                    <div>
                                        <?= e($l['nome']) ?>
                                        <div class="texto-suave"><?= e(moeda($l['preco'])) ?> cada</div>
                                        <?php if (!$l['ativo']): ?><span class="selo selo-perigo">Produto inativo</span><?php endif; ?>
                                        <?php if ($l['quantidade'] > $l['estoque']): ?><span class="selo selo-aviso">Estoque: <?= e($l['estoque']) ?></span><?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <form method="post" class="acoes" action="<?= e(url('vendas/atualizar')) ?>">
                                    <?= csrf_campo() ?>
                                    <input type="hidden" name="produto_id" value="<?= e($l['id']) ?>">
                                    <input type="hidden" name="q" value="<?= e($busca) ?>">
                                    <input type="number" class="entrada entrada-pequena" name="quantidade" value="<?= e($l['quantidade']) ?>" min="1" aria-label="Quantidade de <?= e($l['nome']) ?>">
                                    <button type="submit" class="btn btn-secundario btn-pequeno">Atualizar</button>
                                </form>
                            </td>
                            <td class="num"><?= e(moeda($l['subtotal'])) ?></td>
                            <td>
                                <form method="post" class="form-linha" action="<?= e(url('vendas/remover')) ?>">
                                    <?= csrf_campo() ?>
                                    <input type="hidden" name="produto_id" value="<?= e($l['id']) ?>">
                                    <input type="hidden" name="q" value="<?= e($busca) ?>">
                                    <button type="submit" class="btn btn-secundario btn-pequeno" aria-label="Remover <?= e($l['nome']) ?>">Remover</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="total-venda"><span>Total</span><span><?= e(moeda($total)) ?></span></div>

            <form method="post" action="<?= e(url('vendas/finalizar')) ?>"
                  data-confirmar="Finalizar a venda de <?= e(moeda($total)) ?>? O estoque será atualizado.">
                <?= csrf_campo() ?>
                <div class="campo">
                    <label for="forma_pagamento">Forma de pagamento</label>
                    <select id="forma_pagamento" name="forma_pagamento" required>
                        <option value="">Selecione...</option>
                        <?php foreach (Venda::FORMAS_PAGAMENTO as $valor => $rotulo): ?>
                            <option value="<?= e($valor) ?>"><?= e($rotulo) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primario btn-bloco">Finalizar venda</button>
            </form>

            <form method="post" class="rodape-form" action="<?= e(url('vendas/limpar')) ?>" data-confirmar="Esvaziar o carrinho?">
                <?= csrf_campo() ?>
                <button type="submit" class="btn btn-secundario btn-pequeno">Esvaziar carrinho</button>
            </form>
        <?php endif; ?>
    </section>
</div>
