<?php /** Variáveis: $titulo, $acao, $dados, $erros */ ?>
<div class="cabecalho-pagina">
    <h1><?= e($titulo) ?></h1>
</div>

<section class="painel">
    <form method="post" action="<?= e($acao) ?>">
        <?= csrf_campo() ?>
        <div class="grade-campos">
            <div class="<?= classe_campo($erros, 'nome') ?>">
                <label for="nome">Nome</label>
                <input type="text" id="nome" name="nome" maxlength="80" value="<?= e($dados['nome'] ?? '') ?>" required>
                <?= erro_campo($erros, 'nome') ?>
            </div>
            <div class="<?= classe_campo($erros, 'descricao') ?> campo-largo">
                <label for="descricao">Descrição (opcional)</label>
                <input type="text" id="descricao" name="descricao" maxlength="255" value="<?= e($dados['descricao'] ?? '') ?>">
                <?= erro_campo($erros, 'descricao') ?>
            </div>
        </div>
        <div class="acoes">
            <button type="submit" class="btn btn-primario">Salvar</button>
            <a class="btn btn-secundario" href="<?= e(url('categorias/index')) ?>">Cancelar</a>
        </div>
    </form>
</section>
