<?php
/** Variáveis: $produto (array do ProdutoDAO::buscarDetalhe) */
$ativo   = (int) $produto['ativo'] === 1;
$zerado  = (int) $produto['estoque_atual'] === 0;
$baixo   = !$zerado && (int) $produto['estoque_atual'] <= (int) $produto['estoque_minimo'];
?>
<div class="cabecalho-pagina">
    <div>
        <h1><?= e($produto['nome']) ?>
            <span class="selo <?= $ativo ? 'selo-sucesso' : 'selo-neutro' ?>"><?= $ativo ? 'Ativo' : 'Inativo' ?></span>
        </h1>
        <p class="texto-suave">Código <?= e($produto['codigo']) ?> · <?= e($produto['categoria_nome']) ?></p>
    </div>
    <div class="acoes">
        <a class="btn btn-primario" href="<?= e(url('produtos/editar', ['id' => $produto['id']])) ?>">Editar</a>
        <a class="btn btn-secundario" href="<?= e(url('produtos/index')) ?>">Voltar à lista</a>
    </div>
</div>

<section class="painel produto-detalhe">
    <img class="produto-foto produto-foto--grande"
         src="<?= e(imagem_produto((int) $produto['id'], $produto['imagem'], 'grande')) ?>"
         alt="<?= !empty($produto['imagem']) ? 'Foto de ' . e($produto['nome']) : 'Produto sem foto cadastrada' ?>"
         width="320" height="320">

    <div>
        <dl class="dl-detalhes">
            <dt>Preço de venda</dt><dd><strong><?= e(moeda($produto['preco_venda'])) ?></strong></dd>
            <dt>Preço de custo</dt><dd><?= e(moeda($produto['preco_custo'])) ?></dd>
            <dt>Estoque atual</dt>
            <dd>
                <strong><?= e($produto['estoque_atual']) ?></strong>
                <?php if ($zerado): ?><span class="selo selo-perigo">Zerado</span>
                <?php elseif ($baixo): ?><span class="selo selo-aviso">Baixo</span>
                <?php else: ?><span class="selo selo-sucesso">Normal</span><?php endif; ?>
            </dd>
            <dt>Estoque mínimo</dt><dd><?= e($produto['estoque_minimo']) ?></dd>
            <dt>Categoria</dt><dd><?= e($produto['categoria_nome']) ?><?= (int) $produto['categoria_ativa'] === 1 ? '' : ' (inativa)' ?></dd>
            <?php if (!empty($produto['descricao'])): ?>
                <dt>Descrição</dt><dd><?= e($produto['descricao']) ?></dd>
            <?php endif; ?>
        </dl>

        <div class="acoes produto-acoes">
            <a class="btn btn-secundario btn-pequeno" href="<?= e(url('movimentacoes/index', ['produto_id' => $produto['id']])) ?>">Ver histórico no Estoque</a>
            <form method="post" class="form-linha" action="<?= e(url('produtos/status', ['id' => $produto['id']])) ?>"
                  data-confirmar="<?= e($ativo ? 'Inativar o produto ' . $produto['nome'] . '? O histórico será preservado.' : 'Reativar o produto ' . $produto['nome'] . '?') ?>">
                <?= csrf_campo() ?>
                <input type="hidden" name="ativo" value="<?= $ativo ? '0' : '1' ?>">
                <button type="submit" class="btn btn-secundario btn-pequeno"><?= $ativo ? 'Inativar' : 'Reativar' ?></button>
            </form>
        </div>
    </div>
</section>
