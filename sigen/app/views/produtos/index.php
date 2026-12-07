<?php /** Variáveis: $produtos, $categorias, $filtros */ ?>
<div class="cabecalho-pagina">
    <div>
        <h1>Produtos</h1>
        <p class="texto-suave">Cadastro, preços e saldo em estoque.</p>
    </div>
    <a class="btn btn-primario" href="<?= e(url('produtos/novo')) ?>">Novo produto</a>
</div>

<form method="get" action="index.php" class="filtros">
    <input type="hidden" name="rota" value="produtos/index">
    <div class="campo">
        <label for="busca">Buscar</label>
        <input type="text" id="busca" name="busca" value="<?= e($filtros['busca']) ?>" placeholder="Nome ou código">
    </div>
    <div class="campo">
        <label for="categoria_id">Categoria</label>
        <select id="categoria_id" name="categoria_id">
            <option value="">Todas</option>
            <?php foreach ($categorias as $c): ?>
                <option value="<?= e($c['id']) ?>"<?= selecionado($filtros['categoria_id'], $c['id']) ?>><?= e($c['nome']) ?><?= (int) $c['ativo'] === 1 ? '' : ' (inativa)' ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="status">Situação</label>
        <select id="status" name="status">
            <option value="">Todos</option>
            <option value="ativos"<?= selecionado($filtros['status'], 'ativos') ?>>Ativos</option>
            <option value="inativos"<?= selecionado($filtros['status'], 'inativos') ?>>Inativos</option>
        </select>
    </div>
    <button type="submit" class="btn btn-secundario">Filtrar</button>
    <?php if ($filtros['busca'] !== '' || $filtros['categoria_id'] > 0 || $filtros['status'] !== ''): ?>
        <a class="btn btn-secundario" href="<?= e(url('produtos/index')) ?>">Limpar</a>
    <?php endif; ?>
</form>

<section class="painel">
    <?php if ($produtos === []): ?>
        <p class="vazio">Nenhum produto encontrado.</p>
    <?php else: ?>
        <div class="tabela-wrap">
            <table class="tabela">
                <thead>
                    <tr>
                        <th scope="col">Foto</th><th scope="col">Código</th><th scope="col">Produto</th><th scope="col">Categoria</th>
                        <th scope="col" class="num">Custo</th><th scope="col" class="num">Venda</th>
                        <th scope="col" class="num">Estoque</th><th scope="col">Situação</th><th scope="col">Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($produtos as $p): ?>
                    <?php $baixo = (int) $p['estoque_atual'] <= (int) $p['estoque_minimo']; ?>
                    <tr>
                        <td><img class="produto-miniatura" src="<?= e(imagem_produto((int) $p['id'], $p['imagem'])) ?>" alt="" width="48" height="48" loading="lazy"></td>
                        <td><?= e($p['codigo']) ?></td>
                        <td><a href="<?= e(url('produtos/ver', ['id' => $p['id']])) ?>"><?= e($p['nome']) ?></a></td>
                        <td><?= e($p['categoria_nome']) ?></td>
                        <td class="num"><?= e(moeda($p['preco_custo'])) ?></td>
                        <td class="num"><?= e(moeda($p['preco_venda'])) ?></td>
                        <td class="num">
                            <?php if ((int) $p['ativo'] === 1 && $baixo): ?>
                                <span class="selo selo-aviso" title="Estoque no mínimo ou abaixo (mínimo: <?= e($p['estoque_minimo']) ?>)"><?= e($p['estoque_atual']) ?></span>
                            <?php else: ?>
                                <?= e($p['estoque_atual']) ?>
                            <?php endif; ?>
                        </td>
                        <td><span class="selo <?= (int) $p['ativo'] === 1 ? 'selo-sucesso' : 'selo-neutro' ?>"><?= (int) $p['ativo'] === 1 ? 'Ativo' : 'Inativo' ?></span></td>
                        <td>
                            <div class="acoes">
                                <a class="btn btn-secundario btn-pequeno" href="<?= e(url('produtos/editar', ['id' => $p['id']])) ?>">Editar</a>
                                <form method="post" class="form-linha" action="<?= e(url('produtos/status', ['id' => $p['id']])) ?>"
                                      data-confirmar="<?= e((int) $p['ativo'] === 1 ? 'Inativar o produto ' . $p['nome'] . '? O histórico será preservado.' : 'Reativar o produto ' . $p['nome'] . '?') ?>">
                                    <?= csrf_campo() ?>
                                    <input type="hidden" name="ativo" value="<?= (int) $p['ativo'] === 1 ? '0' : '1' ?>">
                                    <button type="submit" class="btn btn-secundario btn-pequeno"><?= (int) $p['ativo'] === 1 ? 'Inativar' : 'Reativar' ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
