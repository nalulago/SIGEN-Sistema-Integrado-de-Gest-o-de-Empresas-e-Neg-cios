<?php /** Variáveis: $email, $erro */ ?>
<div class="login-marca">
    <svg viewBox="0 0 32 32" aria-hidden="true" focusable="false">
        <rect x="2" y="2" width="28" height="28" rx="8" fill="#1E63F5"/>
        <path d="M9 12.5L16 9l7 3.5v7L16 23l-7-3.5z" fill="none" stroke="#FFFFFF" stroke-width="1.8" stroke-linejoin="round"/>
        <path d="M9 12.5L16 16l7-3.5M16 16v7" fill="none" stroke="#19C7E6" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"/>
    </svg>
    <span>SIGEN</span>
</div>

<h1>Entrar</h1>
<p class="texto-suave">Acesse o ambiente da sua empresa.</p>

<?php if (!empty($erro)): ?>
    <div class="alerta alerta-erro" role="alert"><?= e($erro) ?></div>
<?php endif; ?>

<form method="post" action="<?= e(url('auth/login')) ?>">
    <?= csrf_campo() ?>
    <div class="campo">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" value="<?= e($email ?? '') ?>" autocomplete="username" required autofocus>
    </div>
    <div class="campo">
        <label for="senha">Senha</label>
        <input type="password" id="senha" name="senha" autocomplete="current-password" required>
    </div>
    <button type="submit" class="btn btn-primario btn-bloco">Entrar</button>
</form>

<p class="login-rodape">Sua empresa ainda não tem conta? <a href="<?= e(url('auth/cadastro')) ?>">Cadastrar nova empresa</a></p>
