<?php /** Variáveis: $documentos, $filtros */ ?>
<div class="cabecalho-pagina">
    <div>
        <h1>Documentos</h1>
        <p class="texto-suave">Arquivos anexados a vendas e movimentações.</p>
    </div>
    <a class="btn btn-primario" href="<?= e(url('documentos/novo')) ?>">Enviar documento</a>
</div>

<form method="get" action="index.php" class="filtros">
    <input type="hidden" name="rota" value="documentos/index">
    <div class="campo">
        <label for="busca">Buscar</label>
        <input type="text" id="busca" name="busca" value="<?= e($filtros['busca']) ?>" placeholder="Nome do arquivo">
    </div>
    <div class="campo">
        <label for="vinculo">Vinculado a</label>
        <select id="vinculo" name="vinculo">
            <option value="">Todos</option>
            <option value="venda"<?= selecionado($filtros['vinculo'], 'venda') ?>>Vendas</option>
            <option value="movimentacao"<?= selecionado($filtros['vinculo'], 'movimentacao') ?>>Movimentações</option>
        </select>
    </div>
    <button type="submit" class="btn btn-secundario">Filtrar</button>
    <a class="btn btn-secundario" href="<?= e(url('documentos/index')) ?>">Limpar</a>
</form>

<section class="painel">
    <?php if ($documentos === []): ?>
        <p class="vazio">Nenhum documento encontrado.</p>
    <?php else: ?>
        <div class="tabela-wrap">
            <table class="tabela">
                <thead>
                    <tr>
                        <th scope="col">Arquivo</th><th scope="col">Vinculado a</th><th scope="col">Tamanho</th>
                        <th scope="col">Enviado em</th><th scope="col">Enviado por</th><th scope="col"></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($documentos as $d): ?>
                    <tr>
                        <td><?= e($d['nome_original']) ?></td>
                        <td>
                            <?php if ($d['venda_id'] !== null): ?>
                                <a href="<?= e(url('vendas/ver', ['id' => $d['venda_id']])) ?>">Venda #<?= e($d['venda_numero']) ?></a>
                            <?php else: ?>
                                Movimentação #<?= e($d['movimentacao_id']) ?>
                            <?php endif; ?>
                        </td>
                        <td><?= e(tamanho_arquivo($d['tamanho_bytes'])) ?></td>
                        <td><?= e(data_br($d['enviado_em'])) ?></td>
                        <td><?= e($d['usuario_nome']) ?></td>
                        <td><a class="btn btn-secundario btn-pequeno" href="<?= e(url('documentos/baixar', ['id' => $d['id']])) ?>">Baixar</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
