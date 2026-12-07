<?php /** Variáveis: $titulo, $dados, $erros, $erroGeral, $produtos */ ?>
<div class="cabecalho-pagina">
    <h1><?= e($titulo) ?></h1>
</div>

<?php if ($erroGeral !== ''): ?>
    <div class="alerta alerta-erro" role="alert"><?= e($erroGeral) ?></div>
<?php endif; ?>

<section class="painel">
    <form method="post" action="<?= e(url('movimentacoes/salvar')) ?>">
        <?= csrf_campo() ?>
        <div class="grade-campos">
            <div class="<?= classe_campo($erros, 'produto_id') ?>">
                <label for="produto_id">Produto</label>
                <select id="produto_id" name="produto_id" required>
                    <option value="">Selecione...</option>
                    <?php foreach ($produtos as $p): ?>
                        <option value="<?= e($p['id']) ?>"<?= selecionado($dados['produto_id'] ?? '', $p['id']) ?>>
                            <?= e($p['nome']) ?> (<?= e($p['codigo']) ?>) — saldo: <?= e($p['estoque_atual']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= erro_campo($erros, 'produto_id') ?>
            </div>
            <div class="<?= classe_campo($erros, 'tipo') ?>">
                <label for="tipo">Tipo</label>
                <select id="tipo" name="tipo" required data-tipo-movimentacao>
                    <?php foreach (Movimentacao::TIPOS as $valor => $rotulo): ?>
                        <option value="<?= e($valor) ?>"<?= selecionado($dados['tipo'] ?? 'entrada', $valor) ?>><?= e($rotulo) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= erro_campo($erros, 'tipo') ?>
            </div>
            <div class="<?= classe_campo($erros, 'quantidade') ?>">
                <label for="quantidade" data-rotulo-quantidade>Quantidade</label>
                <input type="text" id="quantidade" name="quantidade" inputmode="numeric" value="<?= e($dados['quantidade'] ?? '') ?>" required>
                <span class="campo-ajuda" data-ajuda-quantidade>Número inteiro de unidades.</span>
                <?= erro_campo($erros, 'quantidade') ?>
            </div>
            <div class="<?= classe_campo($erros, 'data_movimentacao') ?>">
                <label for="data_movimentacao">Data e hora</label>
                <input type="datetime-local" id="data_movimentacao" name="data_movimentacao" value="<?= e($dados['data_movimentacao'] ?? '') ?>">
                <?= erro_campo($erros, 'data_movimentacao') ?>
            </div>
            <div class="<?= classe_campo($erros, 'observacao') ?> campo-largo">
                <label for="observacao">Observação</label>
                <input type="text" id="observacao" name="observacao" maxlength="255" value="<?= e($dados['observacao'] ?? '') ?>">
                <span class="campo-ajuda">Obrigatória nos ajustes (informe o motivo).</span>
                <?= erro_campo($erros, 'observacao') ?>
            </div>
        </div>
        <div class="acoes">
            <button type="submit" class="btn btn-primario">Registrar</button>
            <a class="btn btn-secundario" href="<?= e(url('movimentacoes/index')) ?>">Cancelar</a>
        </div>
    </form>
</section>
