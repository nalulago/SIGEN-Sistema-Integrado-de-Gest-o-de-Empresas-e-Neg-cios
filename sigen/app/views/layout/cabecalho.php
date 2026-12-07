<?php
/** Páginas internas: menu lateral + barra superior. Variáveis: $titulo, $mensagens. */
require RAIZ . '/app/views/layout/head.php';
$usuarioLogado = Auth::usuario();
?>
<body>
<?php require RAIZ . '/app/views/layout/menu.php'; ?>
<div class="fundo-menu" data-fundo-menu></div>

<div class="conteudo-geral">
    <header class="topo">
        <button type="button" class="botao-menu" data-alternar-menu
                aria-label="Abrir ou fechar o menu" aria-controls="menu-lateral" aria-expanded="false">
            <?= icone('menu') ?>
        </button>
        <span class="topo-empresa"><?= e(Auth::empresaNome()) ?></span>

        <div class="topo-usuario">
            <span class="topo-nome">
                <?= e($usuarioLogado['nome'] ?? '') ?>
                <span class="selo selo-neutro"><?= ($usuarioLogado['perfil'] ?? '') === 'admin' ? 'Administrador' : 'Operador' ?></span>
            </span>
            <form method="post" action="<?= e(url('auth/sair')) ?>">
                <?= csrf_campo() ?>
                <button type="submit" class="btn btn-secundario btn-pequeno">Sair</button>
            </form>
        </div>
    </header>

    <main class="pagina">
        <?php foreach ($mensagens ?? [] as $mensagem): ?>
            <div class="alerta alerta-<?= e($mensagem['tipo']) ?>" role="status"><?= e($mensagem['mensagem']) ?></div>
        <?php endforeach; ?>
