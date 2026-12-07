<?php
/** Menu lateral. Os itens "Usuários" e "Empresa" só aparecem para administradores. */
$grupoAtual = 'dashboard';
if (isset($_GET['rota']) && is_string($_GET['rota'])) {
    $grupoAtual = explode('/', $_GET['rota'])[0];
}

$itensMenu = [
    ['rotulo' => 'Painel',     'rota' => 'dashboard/index',     'grupo' => 'dashboard',     'icone' => 'painel',     'admin' => false],
    ['rotulo' => 'Categorias', 'rota' => 'categorias/index',    'grupo' => 'categorias',    'icone' => 'categorias', 'admin' => false],
    ['rotulo' => 'Produtos',   'rota' => 'produtos/index',      'grupo' => 'produtos',      'icone' => 'produtos',   'admin' => false],
    ['rotulo' => 'Estoque',    'rota' => 'movimentacoes/index', 'grupo' => 'movimentacoes', 'icone' => 'estoque',    'admin' => false],
    ['rotulo' => 'Vendas',     'rota' => 'vendas/index',        'grupo' => 'vendas',        'icone' => 'vendas',     'admin' => false],
    ['rotulo' => 'Documentos', 'rota' => 'documentos/index',    'grupo' => 'documentos',    'icone' => 'documentos', 'admin' => false],
    ['rotulo' => 'Usuários',   'rota' => 'usuarios/index',      'grupo' => 'usuarios',      'icone' => 'usuarios',   'admin' => true],
    ['rotulo' => 'Empresa',    'rota' => 'empresa/index',       'grupo' => 'empresa',       'icone' => 'empresa',    'admin' => true],
];
?>
<aside class="menu-lateral" id="menu-lateral">
    <div class="marca">
        <svg viewBox="0 0 32 32" aria-hidden="true" focusable="false">
            <rect x="2" y="2" width="28" height="28" rx="8" fill="#1E63F5"/>
            <path d="M9 12.5L16 9l7 3.5v7L16 23l-7-3.5z" fill="none" stroke="#FFFFFF" stroke-width="1.8" stroke-linejoin="round"/>
            <path d="M9 12.5L16 16l7-3.5M16 16v7" fill="none" stroke="#19C7E6" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"/>
        </svg>
        <span>SIGEN</span>
    </div>

    <nav aria-label="Menu principal">
        <ul class="menu-lista">
            <?php foreach ($itensMenu as $item): ?>
                <?php if ($item['admin'] && !Auth::ehAdmin()) { continue; } ?>
                <li>
                    <a class="menu-item<?= $grupoAtual === $item['grupo'] ? ' menu-item--ativo' : '' ?>"
                       href="<?= e(url($item['rota'])) ?>"
                       <?= $grupoAtual === $item['grupo'] ? 'aria-current="page"' : '' ?>>
                        <?= icone($item['icone']) ?>
                        <span><?= e($item['rotulo']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <div class="menu-rodape">Gestão de estoque e vendas</div>
</aside>
