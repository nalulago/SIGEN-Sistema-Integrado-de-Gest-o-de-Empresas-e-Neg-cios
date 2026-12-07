<?php /** Variáveis: $titulo, $acao, $dados, $erros, $edicao, $produto (Produto|null), $categorias */ ?>
<div class="cabecalho-pagina">
    <h1><?= e($titulo) ?></h1>
</div>

<section class="painel">
    <form method="post" action="<?= e($acao) ?>" enctype="multipart/form-data">
        <?= csrf_campo() ?>
        <div class="grade-campos">
            <div class="<?= classe_campo($erros, 'codigo') ?>">
                <label for="codigo">Código</label>
                <input type="text" id="codigo" name="codigo" maxlength="30" value="<?= e($dados['codigo'] ?? '') ?>" required>
                <?= erro_campo($erros, 'codigo') ?>
            </div>
            <div class="<?= classe_campo($erros, 'nome') ?>">
                <label for="nome">Nome</label>
                <input type="text" id="nome" name="nome" maxlength="120" value="<?= e($dados['nome'] ?? '') ?>" required>
                <?= erro_campo($erros, 'nome') ?>
            </div>
            <div class="<?= classe_campo($erros, 'categoria_id') ?>">
                <label for="categoria_id">Categoria</label>
                <select id="categoria_id" name="categoria_id" required>
                    <option value="">Selecione...</option>
                    <?php
                    $categoriaAtual = (int) ($produto->categoria_id ?? 0);
                    $listadas = [];
                    foreach ($categorias as $c) {
                        $listadas[] = (int) $c['id'];
                        echo '<option value="' . e($c['id']) . '"' . selecionado($dados['categoria_id'] ?? '', $c['id']) . '>' . e($c['nome']) . '</option>';
                    }
                    // Na edição, mantém visível a categoria atual mesmo que esteja inativa.
                    if ($edicao && $categoriaAtual > 0 && !in_array($categoriaAtual, $listadas, true)) {
                        echo '<option value="' . e($categoriaAtual) . '"' . selecionado($dados['categoria_id'] ?? '', $categoriaAtual) . '>(categoria inativa)</option>';
                    }
                    ?>
                </select>
                <?= erro_campo($erros, 'categoria_id') ?>
            </div>
            <div class="<?= classe_campo($erros, 'descricao') ?> campo-largo">
                <label for="descricao">Descrição (opcional)</label>
                <input type="text" id="descricao" name="descricao" maxlength="255" value="<?= e($dados['descricao'] ?? '') ?>">
                <?= erro_campo($erros, 'descricao') ?>
            </div>
            <div class="<?= classe_campo($erros, 'imagem') ?> campo-largo">
                <label for="imagem">Foto do produto (opcional)</label>
                <div class="imagem-linha">
                    <img id="previa-imagem" class="produto-foto" width="120" height="120" alt="Prévia da foto do produto"
                         src="<?= e(imagem_produto((int) ($produto->id ?? 0), $produto->imagem ?? null, 'grande')) ?>"
                         data-original="<?= e(imagem_produto((int) ($produto->id ?? 0), $produto->imagem ?? null, 'grande')) ?>">
                    <div class="imagem-controles">
                        <input type="file" id="imagem" name="imagem" data-previa="previa-imagem"
                               data-max-bytes="<?= e((int) Config::get('upload.imagem_max_bytes', 2097152)) ?>"
                               accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <span class="campo-ajuda">JPG, JPEG, PNG ou WebP, até <?= e(tamanho_arquivo((int) Config::get('upload.imagem_max_bytes', 2097152))) ?>.
                            <?= $edicao ? 'Escolher outra foto substitui a atual. ' : '' ?>Se o formulário voltar com erro, escolha a foto novamente.</span>
                        <?php if ($edicao && !empty($produto->imagem)): ?>
                            <label class="caixa-opcao">
                                <input type="checkbox" name="remover_imagem" value="1" data-remover-imagem> Remover a foto atual
                            </label>
                        <?php endif; ?>
                        <span class="campo-erro" data-erro-imagem hidden></span>
                        <?= erro_campo($erros, 'imagem') ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="grade-campos">
            <div class="<?= classe_campo($erros, 'preco_custo') ?>">
                <label for="preco_custo">Preço de custo (R$)</label>
                <input type="text" id="preco_custo" name="preco_custo" inputmode="decimal" placeholder="0,00" value="<?= e($dados['preco_custo'] ?? '') ?>" required>
                <?= erro_campo($erros, 'preco_custo') ?>
            </div>
            <div class="<?= classe_campo($erros, 'preco_venda') ?>">
                <label for="preco_venda">Preço de venda (R$)</label>
                <input type="text" id="preco_venda" name="preco_venda" inputmode="decimal" placeholder="0,00" value="<?= e($dados['preco_venda'] ?? '') ?>" required>
                <?= erro_campo($erros, 'preco_venda') ?>
            </div>
            <div class="<?= classe_campo($erros, 'estoque_minimo') ?>">
                <label for="estoque_minimo">Estoque mínimo</label>
                <input type="text" id="estoque_minimo" name="estoque_minimo" inputmode="numeric" value="<?= e($dados['estoque_minimo'] ?? '0') ?>">
                <span class="campo-ajuda">Quantidade inteira (unidades).</span>
                <?= erro_campo($erros, 'estoque_minimo') ?>
            </div>

            <?php if ($edicao): ?>
                <div class="campo">
                    <label>Estoque atual</label>
                    <input type="text" value="<?= e($produto->estoque_atual ?? 0) ?>" disabled>
                    <span class="campo-ajuda">O saldo só muda por movimentação (menu Estoque) ou venda.</span>
                </div>
            <?php else: ?>
                <div class="<?= classe_campo($erros, 'estoque_inicial') ?>">
                    <label for="estoque_inicial">Estoque inicial</label>
                    <input type="text" id="estoque_inicial" name="estoque_inicial" inputmode="numeric" value="<?= e($dados['estoque_inicial'] ?? '0') ?>">
                    <span class="campo-ajuda">Gera a movimentação "Estoque inicial".</span>
                    <?= erro_campo($erros, 'estoque_inicial') ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="acoes">
            <button type="submit" class="btn btn-primario">Salvar</button>
            <a class="btn btn-secundario" href="<?= e(url('produtos/index')) ?>">Cancelar</a>
        </div>
    </form>
</section>
