<?php /** Variáveis: $titulo, $acao, $dados, $erros, $edicao */ ?>
<div class="cabecalho-pagina">
    <h1><?= e($titulo) ?></h1>
</div>

<section class="painel">
    <form method="post" action="<?= e($acao) ?>">
        <?= csrf_campo() ?>
        <div class="grade-campos">
            <div class="<?= classe_campo($erros, 'nome') ?>">
                <label for="nome">Nome</label>
                <input type="text" id="nome" name="nome" maxlength="100" value="<?= e($dados['nome'] ?? '') ?>" required>
                <?= erro_campo($erros, 'nome') ?>
            </div>
            <div class="<?= classe_campo($erros, 'email') ?>">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" maxlength="120" value="<?= e($dados['email'] ?? '') ?>" required>
                <?= erro_campo($erros, 'email') ?>
            </div>
            <div class="<?= classe_campo($erros, 'perfil') ?>">
                <label for="perfil">Perfil</label>
                <select id="perfil" name="perfil" required>
                    <option value="operador"<?= selecionado($dados['perfil'] ?? '', 'operador') ?>>Operador</option>
                    <option value="admin"<?= selecionado($dados['perfil'] ?? '', 'admin') ?>>Administrador</option>
                </select>
                <?= erro_campo($erros, 'perfil') ?>
            </div>
        </div>
        <div class="grade-campos">
            <div class="<?= classe_campo($erros, 'senha') ?>">
                <label for="senha"><?= $edicao ? 'Nova senha (opcional)' : 'Senha' ?></label>
                <input type="password" id="senha" name="senha" autocomplete="new-password" <?= $edicao ? '' : 'required' ?>>
                <span class="campo-ajuda"><?= $edicao ? 'Deixe em branco para manter a senha atual. ' : '' ?>Mínimo de 8 caracteres.</span>
                <?= erro_campo($erros, 'senha') ?>
            </div>
            <div class="<?= classe_campo($erros, 'confirmacao') ?>">
                <label for="confirmacao">Confirmar senha</label>
                <input type="password" id="confirmacao" name="confirmacao" autocomplete="new-password">
                <?= erro_campo($erros, 'confirmacao') ?>
            </div>
        </div>
        <div class="acoes">
            <button type="submit" class="btn btn-primario">Salvar</button>
            <a class="btn btn-secundario" href="<?= e(url('usuarios/index')) ?>">Cancelar</a>
        </div>
    </form>
</section>
