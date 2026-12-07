<?php
/**
 * Telas de acesso (login e cadastro): tela dividida, formulário de um lado e ilustração do outro.
 * A ilustração e os textos mudam conforme a rota. Variáveis usadas também por rodape_publico.php.
 */
require RAIZ . '/app/views/layout/head.php';

$rotaAcesso = (isset($_GET['rota']) && is_string($_GET['rota'])) ? $_GET['rota'] : '';
$ehCadastro = $rotaAcesso === 'auth/cadastro';

$arteAcesso = $ehCadastro ? 'img/acesso-cadastro.svg' : 'img/acesso-login.svg';
$destaqueAcesso = $ehCadastro
    ? 'Seu negócio organizado desde o primeiro dia'
    : 'Estoque, vendas e documentos em um só lugar';
$itensAcesso = $ehCadastro
    ? ['Cadastre a empresa e a sua equipe em minutos', 'Cada empresa tem o seu próprio ambiente', 'Chega de planilhas e controles manuais']
    : ['Estoque atualizado a cada venda', 'PDV simples e histórico completo', 'Cada empresa enxerga só os próprios dados'];
?>
<body class="acesso">
<div class="acesso-painel">
    <main class="acesso-conteudo<?= $ehCadastro ? ' acesso-conteudo--larga' : '' ?>">
        <?php foreach ($mensagens ?? [] as $mensagem): ?>
            <div class="alerta alerta-<?= e($mensagem['tipo']) ?>" role="status"><?= e($mensagem['mensagem']) ?></div>
        <?php endforeach; ?>
