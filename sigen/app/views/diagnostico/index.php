<?php
/** Variáveis: $verificacoes (lista), $gdAtivo (bool) */
$rotuloSituacao = ['ok' => 'OK', 'aviso' => 'Atenção', 'erro' => 'Problema'];
$classeSituacao = ['ok' => 'selo-sucesso', 'aviso' => 'selo-aviso', 'erro' => 'selo-perigo'];

$grupos = [];
foreach ($verificacoes as $item) {
    $grupos[$item['grupo']][] = $item;
}
$problemas = count(array_filter($verificacoes, static fn (array $i): bool => $i['situacao'] === 'erro'));
$avisos    = count(array_filter($verificacoes, static fn (array $i): bool => $i['situacao'] === 'aviso'));
?>
<div class="cabecalho-pagina">
    <div>
        <h1>Diagnóstico da instalação</h1>
        <p class="texto-suave">Confere o PHP, o banco de dados e as pastas deste computador. Visível só para administradores.</p>
    </div>
    <a class="btn btn-secundario" href="<?= e(url('empresa/index')) ?>">Voltar</a>
</div>

<div class="alerta alerta-<?= $problemas > 0 ? 'erro' : ($avisos > 0 ? 'aviso' : 'sucesso') ?>" role="status">
    <?php if ($problemas > 0): ?>
        <?= e($problemas) ?> problema(s) encontrado(s). Veja a coluna "Como corrigir".
    <?php elseif ($avisos > 0): ?>
        Nenhum problema, mas há <?= e($avisos) ?> ponto(s) de atenção.
    <?php else: ?>
        Tudo certo com a instalação.
    <?php endif; ?>
</div>

<?php if (!$gdAtivo): ?>
    <section class="painel">
        <h2 class="painel-titulo">Como ativar a extensão GD no XAMPP</h2>
        <ol class="lista-passos">
            <li>No painel do XAMPP, clique em <strong>Config</strong> na linha do Apache e em <strong>PHP (php.ini)</strong>.</li>
            <li>Procure (Ctrl+F) por <code>extension=gd</code>. Se houver um <code>;</code> no começo da linha, apague-o.</li>
            <li>Salve o arquivo, clique em <strong>Stop</strong> e depois em <strong>Start</strong> no Apache.</li>
            <li>Atualize esta página: a extensão <code>gd</code> deve aparecer como ativa.</li>
        </ol>
        <p class="texto-suave">Enquanto a GD estiver desativada, as fotos dos produtos continuam funcionando, só não são redimensionadas.</p>
    </section>
<?php endif; ?>

<?php foreach ($grupos as $nome => $itens): ?>
    <section class="painel">
        <h2 class="painel-titulo"><?= e($nome) ?></h2>
        <div class="tabela-wrap">
            <table class="tabela">
                <thead>
                    <tr><th scope="col">Verificação</th><th scope="col">Situação</th><th scope="col">Detalhe</th><th scope="col">Como corrigir</th></tr>
                </thead>
                <tbody>
                <?php foreach ($itens as $item): ?>
                    <tr>
                        <td><?= e($item['rotulo']) ?></td>
                        <td><span class="selo <?= e($classeSituacao[$item['situacao']]) ?>"><?= e($rotuloSituacao[$item['situacao']]) ?></span></td>
                        <td><?= e($item['detalhe']) ?></td>
                        <td><?= e($item['ajuda']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endforeach; ?>
