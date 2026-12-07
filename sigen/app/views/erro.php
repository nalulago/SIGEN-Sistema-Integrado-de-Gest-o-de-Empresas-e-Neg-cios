<?php
/**
 * Página de erro independente, sem menu ou conexão com o banco.
 * Variáveis $codigo, $titulo e $mensagem são definidas em Router::erro().
 */
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> — SIGEN</title>
    <link rel="icon" type="image/svg+xml" href="img/favicon.svg">
    <link rel="stylesheet" href="css/sigen.css">
</head>
<body class="pagina-erro">
    <main class="erro-caixa">
        <p class="erro-codigo"><?= e($codigo) ?></p>
        <h1><?= e($titulo) ?></h1>
        <p><?= e($mensagem) ?></p>
        <?php if (($detalhe ?? '') !== '' && Config::get('app.debug', false)): ?>
            <p class="texto-suave">Detalhe técnico (modo debug): <?= e($detalhe) ?></p>
        <?php endif; ?>
        <p><a class="btn btn-primario" href="<?= e(url('dashboard/index')) ?>">Voltar ao painel</a></p>
    </main>
</body>
</html>