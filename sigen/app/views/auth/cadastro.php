<?php /** Variáveis: $dados, $erros */ ?>
<div class="login-marca">
    <svg viewBox="0 0 32 32" aria-hidden="true" focusable="false">
        <rect x="2" y="2" width="28" height="28" rx="8" fill="#1E63F5"/>
        <path d="M9 12.5L16 9l7 3.5v7L16 23l-7-3.5z" fill="none" stroke="#FFFFFF" stroke-width="1.8" stroke-linejoin="round"/>
        <path d="M9 12.5L16 16l7-3.5M16 16v7" fill="none" stroke="#19C7E6" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"/>
    </svg>
    <span>SIGEN</span>
</div>

<h1>Cadastrar nova empresa</h1>
<p class="texto-suave">Crie o ambiente da sua empresa. Você será o administrador e poderá cadastrar seus funcionários depois.</p>

<form method="post" action="<?= e(url('auth/cadastro')) ?>">
    <?= csrf_campo() ?>

    <h2 class="form-secao">Dados da empresa</h2>
    <div class="grade-campos">
        <div class="<?= classe_campo($erros, 'empresa_nome') ?>">
            <label for="empresa_nome">Nome da empresa</label>
            <input type="text" id="empresa_nome" name="empresa_nome" maxlength="120" value="<?= e($dados['empresa_nome'] ?? '') ?>" required autofocus>
            <?= erro_campo($erros, 'empresa_nome') ?>
        </div>
        <div class="<?= classe_campo($erros, 'cnpj') ?>">
            <label for="cnpj">CNPJ (opcional)</label>
            <input type="text" id="cnpj" name="cnpj" inputmode="numeric" maxlength="18" placeholder="00.000.000/0000-00" value="<?= e($dados['cnpj'] ?? '') ?>">
            <?= erro_campo($erros, 'cnpj') ?>
        </div>
    </div>

    <h2 class="form-secao">Dados do responsável</h2>
    <div class="grade-campos">
        <div class="<?= classe_campo($erros, 'nome') ?>">
            <label for="nome">Nome do responsável</label>
            <input type="text" id="nome" name="nome" maxlength="100" value="<?= e($dados['nome'] ?? '') ?>" required>
            <?= erro_campo($erros, 'nome') ?>
        </div>
        <div class="<?= classe_campo($erros, 'email') ?>">
            <label for="email">E-mail (será o seu login)</label>
            <input type="email" id="email" name="email" maxlength="120" autocomplete="username" value="<?= e($dados['email'] ?? '') ?>" required>
            <?= erro_campo($erros, 'email') ?>
        </div>
        <div class="<?= classe_campo($erros, 'senha') ?>">
            <label for="senha">Senha</label>
            <input type="password" id="senha" name="senha" autocomplete="new-password" required>
            <span class="campo-ajuda">Mínimo de 8 caracteres.</span>
            <?= erro_campo($erros, 'senha') ?>
        </div>
        <div class="<?= classe_campo($erros, 'confirmacao') ?>">
            <label for="confirmacao">Confirmar senha</label>
            <input type="password" id="confirmacao" name="confirmacao" autocomplete="new-password" required>
            <?= erro_campo($erros, 'confirmacao') ?>
        </div>
    </div>

    <button type="submit" class="btn btn-primario btn-bloco">Cadastrar empresa</button>
</form>

<p class="login-rodape">Já possui uma conta? <a href="<?= e(url('auth/login')) ?>">Entrar</a></p>
