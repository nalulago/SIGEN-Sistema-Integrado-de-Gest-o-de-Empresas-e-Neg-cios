<?php /** Variáveis: $titulo, $dados, $erros */ ?>
<div class="cabecalho-pagina">
    <h1><?= e($titulo) ?></h1>
</div>

<section class="painel">
    <form method="post" action="<?= e(url('documentos/salvar')) ?>" enctype="multipart/form-data">
        <?= csrf_campo() ?>
        <div class="grade-campos">
            <div class="<?= classe_campo($erros, 'tipo_vinculo') ?>">
                <label for="tipo_vinculo">Vincular a</label>
                <select id="tipo_vinculo" name="tipo_vinculo" required>
                    <option value="venda"<?= selecionado($dados['tipo_vinculo'] ?? 'venda', 'venda') ?>>Uma venda</option>
                    <option value="movimentacao"<?= selecionado($dados['tipo_vinculo'] ?? '', 'movimentacao') ?>>Uma movimentação</option>
                </select>
                <?= erro_campo($erros, 'tipo_vinculo') ?>
            </div>
            <div class="<?= classe_campo($erros, 'numero_vinculo') ?>">
                <label for="numero_vinculo">Número</label>
                <input type="text" id="numero_vinculo" name="numero_vinculo" inputmode="numeric" value="<?= e($dados['numero_vinculo'] ?? '') ?>" required>
                <span class="campo-ajuda">Nº da venda (o mesmo que aparece em Vendas) ou nº da movimentação (coluna Nº em Estoque).</span>
                <?= erro_campo($erros, 'numero_vinculo') ?>
            </div>
            <div class="<?= classe_campo($erros, 'arquivo') ?> campo-largo">
                <label for="arquivo">Arquivo</label>
                <input type="file" id="arquivo" name="arquivo" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                <span class="campo-ajuda">PDF, JPG ou PNG, até 5 MB. Cada documento fica ligado a uma única venda ou movimentação.</span>
                <?= erro_campo($erros, 'arquivo') ?>
            </div>
        </div>
        <div class="acoes">
            <button type="submit" class="btn btn-primario">Enviar</button>
            <a class="btn btn-secundario" href="<?= e(url('documentos/index')) ?>">Cancelar</a>
        </div>
    </form>
</section>
