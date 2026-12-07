<?php
declare(strict_types=1);

class CategoriaController extends Controller
{
    public function acaoIndex(): void
    {
        $busca  = $this->consulta('busca');
        $status = $this->consulta('status');
        if (!in_array($status, ['ativas', 'inativas'], true)) {
            $status = '';
        }

        $this->view('categorias/index', [
            'titulo'     => 'Categorias',
            'categorias' => (new CategoriaDAO(Auth::empresaId()))->listar($busca, $status),
            'busca'      => $busca,
            'status'     => $status,
        ]);
    }

    public function acaoNovo(): void
    {
        $this->formulario('Nova categoria', url('categorias/salvar'), [], []);
    }

    public function acaoSalvar(): void
    {
        $this->exigirPost();

        $v = $this->validar(0);
        if (!$v->valido()) {
            $this->formulario('Nova categoria', url('categorias/salvar'), $this->dados($v), $v->erros());
            return;
        }

        (new CategoriaDAO(Auth::empresaId()))->inserir(new Categoria([
            'nome'      => $v->valor('nome'),
            'descricao' => $v->valor('descricao') !== '' ? $v->valor('descricao') : null,
        ]));

        Sessao::flash('sucesso', 'Categoria cadastrada com sucesso.');
        $this->redirecionar('categorias/index');
    }

    public function acaoEditar(): void
    {
        $categoria = (new CategoriaDAO(Auth::empresaId()))->buscarPorId($this->idDaUrl());
        if ($categoria === null) {
            $this->naoEncontrado();
        }

        $this->formulario(
            'Editar categoria',
            url('categorias/atualizar', ['id' => $categoria->id]),
            ['nome' => $categoria->nome, 'descricao' => (string) $categoria->descricao],
            []
        );
    }

    public function acaoAtualizar(): void
    {
        $this->exigirPost();

        $dao = new CategoriaDAO(Auth::empresaId());
        $categoria = $dao->buscarPorId($this->idDaUrl());
        if ($categoria === null) {
            $this->naoEncontrado();
        }

        $v = $this->validar((int) $categoria->id);
        if (!$v->valido()) {
            $this->formulario('Editar categoria', url('categorias/atualizar', ['id' => $categoria->id]), $this->dados($v), $v->erros());
            return;
        }

        $categoria->nome      = $v->valor('nome');
        $categoria->descricao = $v->valor('descricao') !== '' ? $v->valor('descricao') : null;
        $dao->atualizar($categoria);

        Sessao::flash('sucesso', 'Categoria atualizada com sucesso.');
        $this->redirecionar('categorias/index');
    }

    /** Permite inativar ou ativar uma categoria novamente. */
    public function acaoStatus(): void
    {
        $this->exigirPost();

        $dao = new CategoriaDAO(Auth::empresaId());
        $categoria = $dao->buscarPorId($this->idDaUrl());
        if ($categoria === null) {
            $this->naoEncontrado();
        }

        $ativo = $this->post('ativo') === '1' ? 1 : 0;
        $dao->alterarAtivo((int) $categoria->id, $ativo);

        Sessao::flash('sucesso', $ativo === 1
            ? 'Categoria reativada.'
            : 'Categoria inativada. Os produtos dela continuam cadastrados.');
        $this->redirecionar('categorias/index');
    }

    private function formulario(string $titulo, string $acao, array $dados, array $erros): void
    {
        $this->view('categorias/form', ['titulo' => $titulo, 'acao' => $acao, 'dados' => $dados, 'erros' => $erros]);
    }

    private function dados(Validador $v): array
    {
        return ['nome' => $v->valor('nome'), 'descricao' => $v->valor('descricao')];
    }

    private function validar(int $idAtual): Validador
    {
        $v = new Validador($_POST);
        $v->obrigatorio('nome', 'Nome')->tamanho('nome', 'Nome', 2, 80);
        $v->tamanho('descricao', 'Descrição', 0, 255);

        if (!isset($v->erros()['nome']) && (new CategoriaDAO(Auth::empresaId()))->nomeEmUso($v->valor('nome'), $idAtual)) {
            $v->erro('nome', 'Já existe uma categoria com este nome.');
        }
        return $v;
    }
}