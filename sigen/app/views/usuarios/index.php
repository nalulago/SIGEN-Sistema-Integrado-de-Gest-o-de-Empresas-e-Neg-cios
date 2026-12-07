<?php /** Variáveis: $usuarios, $busca */ ?>
<div class="cabecalho-pagina">
    <div>
        <h1>Usuários</h1>
        <p class="texto-suave">Quem pode acessar o sistema.</p>
    </div>
    <a class="btn btn-primario" href="<?= e(url('usuarios/novo')) ?>">Novo usuário</a>
</div>

<form method="get" action="index.php" class="filtros">
    <input type="hidden" name="rota" value="usuarios/index">
    <div class="campo">
        <label for="busca">Buscar</label>
        <input type="text" id="busca" name="busca" value="<?= e($busca) ?>" placeholder="Nome ou e-mail">
    </div>
    <button type="submit" class="btn btn-secundario">Buscar</button>
    <?php if ($busca !== ''): ?><a class="btn btn-secundario" href="<?= e(url('usuarios/index')) ?>">Limpar</a><?php endif; ?>
</form>

<section class="painel">
    <?php if ($usuarios === []): ?>
        <p class="vazio">Nenhum usuário encontrado.</p>
    <?php else: ?>
        <div class="tabela-wrap">
            <table class="tabela">
                <thead>
                    <tr>
                        <th scope="col">Nome</th><th scope="col">E-mail</th><th scope="col">Perfil</th>
                        <th scope="col">Situação</th><th scope="col">Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <td><?= e($u['nome']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td><?= $u['perfil'] === 'admin' ? 'Administrador' : 'Operador' ?></td>
                        <td><span class="selo <?= (int) $u['ativo'] === 1 ? 'selo-sucesso' : 'selo-neutro' ?>"><?= (int) $u['ativo'] === 1 ? 'Ativo' : 'Inativo' ?></span></td>
                        <td>
                            <div class="acoes">
                                <a class="btn btn-secundario btn-pequeno" href="<?= e(url('usuarios/editar', ['id' => $u['id']])) ?>">Editar</a>
                                <form method="post" class="form-linha" action="<?= e(url('usuarios/status', ['id' => $u['id']])) ?>"
                                      data-confirmar="<?= e((int) $u['ativo'] === 1 ? 'Inativar o usuário ' . $u['nome'] . '?' : 'Reativar o usuário ' . $u['nome'] . '?') ?>">
                                    <?= csrf_campo() ?>
                                    <input type="hidden" name="ativo" value="<?= (int) $u['ativo'] === 1 ? '0' : '1' ?>">
                                    <button type="submit" class="btn btn-secundario btn-pequeno"><?= (int) $u['ativo'] === 1 ? 'Inativar' : 'Reativar' ?></button>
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
