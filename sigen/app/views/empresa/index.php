<?php /** Variáveis: $empresa (Empresa), $dados, $erros */ ?>
<div class="cabecalho-pagina">
    <div>
        <h1>Minha empresa</h1>
        <p class="texto-suave">Identidade e configurações do ambiente. Os dados de cada empresa são separados dos de todas as outras.</p>
    </div>
</div>

<section class="painel">
    <form method="post" action="<?= e(url('empresa/atualizar')) ?>">
        <?= csrf_campo() ?>
        <div class="grade-campos">
            <div class="<?= classe_campo($erros, 'nome') ?>">
                <label for="nome">Nome da empresa</label>
                <input type="text" id="nome" name="nome" maxlength="120" value="<?= e($dados['nome'] ?? '') ?>" required>
                <?= erro_campo($erros, 'nome') ?>
            </div>
            <div class="<?= classe_campo($erros, 'cnpj') ?>">
                <label for="cnpj">CNPJ (opcional)</label>
                <input type="text" id="cnpj" name="cnpj" inputmode="numeric" maxlength="18" placeholder="00.000.000/0000-00" value="<?= e($dados['cnpj'] ?? '') ?>">
                <?= erro_campo($erros, 'cnpj') ?>
            </div>
        </div>
        <div class="acoes">
            <button type="submit" class="btn btn-primario">Salvar</button>
            <a class="btn btn-secundario" href="<?= e(url('diagnostico/index')) ?>">Verificar instalação</a>
        </div>
    </form>
</section>

<section class="painel">
    <h2 class="painel-titulo">Informações do ambiente</h2>
    <dl class="dl-detalhes">
        <dt>Empresa cadastrada em</dt><dd><?= e(data_br($empresa->criado_em)) ?></dd>
        <dt>Próxima venda terá o número</dt><dd>#<?= e($empresa->proximo_numero_venda) ?></dd>
        <dt>Administrador logado</dt><dd><?= e(Auth::usuario()['nome'] ?? '') ?></dd>
    </dl>
</section>
