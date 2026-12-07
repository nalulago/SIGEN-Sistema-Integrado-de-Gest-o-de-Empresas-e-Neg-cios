<?php /** Variáveis: $categorias, $busca, $status */ ?>
<div class="cabecalho-pagina">
    <div>
        <h1>Categorias</h1>
        <p class="texto-suave">Organize os produtos por grupo.</p>
    </div>
    <a class="btn btn-primario" href="<?= e(url('categorias/novo')) ?>">Nova categoria</a>
</div>

<form method="get" action="index.php" class="filtros">
    <input type="hidden" name="rota" value="categorias/index">
    <div class="campo">
        <label for="busca">Buscar</label>
        <input type="text" id="busca" name="busca" value="<?= e($busca) ?>" placeholder="Nome da categoria">
    </div>
    <div class="campo">
        <label for="status">Situação</label>
        <select id="status" name="status">
            <option value="">Todas</option>
            <option value="ativas"<?= selecionado($status, 'ativas') ?>>Ativas</option>
            <option value="inativas"<?= selecionado($status, 'inativas') ?>>Inativas</option>
        </select>
    </div>
    <button type="submit" class="btn btn-secundario">Filtrar</button>
    <?php if ($busca !== '' || $status !== ''): ?><a class="btn btn-secundario" href="<?= e(url('categorias/index')) ?>">Limpar</a><?php endif; ?>
</form>

<section class="painel">
    <?php if ($categorias === []): ?>
        <p class="vazio">Nenhuma categoria encontrada.</p>
    <?php else: ?>
        <div class="tabela-wrap">
            <table class="tabela">
                <thead>
                    <tr>
                        <th scope="col">Nome</th><th scope="col">Descrição</th><th scope="col" class="num">Produtos</th>
                        <th scope="col">Situação</th><th scope="col">Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($categorias as $c): ?>
                    <tr>
                        <td><?= e($c['nome']) ?></td>
                        <td><?= e($c['descricao'] ?? '') ?></td>
                        <td class="num"><?= e($c['total_produtos']) ?></td>
                        <td><span class="selo <?= (int) $c['ativo'] === 1 ? 'selo-sucesso' : 'selo-neutro' ?>"><?= (int) $c['ativo'] === 1 ? 'Ativa' : 'Inativa' ?></span></td>
                        <td>
                            <div class="acoes">
                                <a class="btn btn-secundario btn-pequeno" href="<?= e(url('categorias/editar', ['id' => $c['id']])) ?>">Editar</a>
                                <form method="post" class="form-linha" action="<?= e(url('categorias/status', ['id' => $c['id']])) ?>"
                                      data-confirmar="<?= e((int) $c['ativo'] === 1 ? 'Inativar a categoria ' . $c['nome'] . '? Os produtos dela continuam cadastrados.' : 'Reativar a categoria ' . $c['nome'] . '?') ?>">
                                    <?= csrf_campo() ?>
                                    <input type="hidden" name="ativo" value="<?= (int) $c['ativo'] === 1 ? '0' : '1' ?>">
                                    <button type="submit" class="btn btn-secundario btn-pequeno"><?= (int) $c['ativo'] === 1 ? 'Inativar' : 'Reativar' ?></button>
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
