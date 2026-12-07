<?php
declare(strict_types=1);

class ProdutoController extends Controller
{
    public function acaoIndex(): void
    {
        $status = $this->consulta('status');
        if (!in_array($status, ['ativos', 'inativos'], true)) {
            $status = '';
        }

        $filtros = [
            'busca'        => $this->consulta('busca'),
            'categoria_id' => $this->idDaUrl('categoria_id'),
            'status'       => $status,
        ];

        $this->view('produtos/index', [
            'titulo'     => 'Produtos',
            'produtos'   => (new ProdutoDAO(Auth::empresaId()))->listar($filtros),
            'categorias' => (new CategoriaDAO(Auth::empresaId()))->listarTodas(),
            'filtros'    => $filtros,
        ]);
    }

    public function acaoNovo(): void
    {
        $this->formulario('Novo produto', url('produtos/salvar'), ['estoque_inicial' => '0', 'estoque_minimo' => '0'], [], false, null);
    }

    public function acaoSalvar(): void
    {
        $this->exigirPost();

        $v = $this->validar(0, 0, true);
        if (!$v->valido()) {
            $this->formulario('Novo produto', url('produtos/salvar'), $this->dados($v, true), $v->erros(), false, null);
            return;
        }

        $produto = $this->montar($v);
        $produto->estoque_atual = (int) $v->valor('estoque_inicial');

        // A foto é opcional e só é salva depois que todos os campos passam pela validação.
        $arquivo = $_FILES['imagem'] ?? null;
        $nomeImagem = UploadImagem::enviado($arquivo) ? UploadImagem::salvar($arquivo, Auth::empresaId()) : null;
        $produto->imagem = $nomeImagem;

        try {
            (new ProdutoDAO(Auth::empresaId()))->inserirComEstoqueInicial($produto, Auth::id());
        } catch (Throwable $erro) {
            UploadImagem::remover(Auth::empresaId(), $nomeImagem);   // remove a foto caso o cadastro falhe
            throw $erro;
        }

        Sessao::flash('sucesso', 'Produto cadastrado com sucesso.');
        $this->redirecionar('produtos/index');
    }

    public function acaoEditar(): void
    {
        $produto = (new ProdutoDAO(Auth::empresaId()))->buscarPorId($this->idDaUrl());
        if ($produto === null) {
            $this->naoEncontrado();
        }

        $dados = [
            'codigo'         => $produto->codigo,
            'nome'           => $produto->nome,
            'categoria_id'   => (string) $produto->categoria_id,
            'descricao'      => (string) $produto->descricao,
            'preco_custo'    => number_format((float) $produto->preco_custo, 2, ',', ''),
            'preco_venda'    => number_format((float) $produto->preco_venda, 2, ',', ''),
            'estoque_minimo' => (string) $produto->estoque_minimo,
        ];

        $this->formulario('Editar produto', url('produtos/atualizar', ['id' => $produto->id]), $dados, [], true, $produto);
    }

    public function acaoAtualizar(): void
    {
        $this->exigirPost();

        $dao = new ProdutoDAO(Auth::empresaId());
        $produto = $dao->buscarPorId($this->idDaUrl());
        if ($produto === null) {
            $this->naoEncontrado();
        }

        $v = $this->validar((int) $produto->id, (int) $produto->categoria_id, false);
        if (!$v->valido()) {
            $this->formulario(
                'Editar produto',
                url('produtos/atualizar', ['id' => $produto->id]),
                $this->dados($v, false),
                $v->erros(),
                true,
                $produto
            );
            return;
        }

        $novo = $this->montar($v);
        $novo->id = $produto->id;

        // Se enviar outra foto, ela substitui a atual. Se não enviar, é possível marcar a opção para remover.
        $arquivo = $_FILES['imagem'] ?? null;
        $nomeNovo = null;
        $alterarImagem = false;
        if (UploadImagem::enviado($arquivo)) {
            $nomeNovo = UploadImagem::salvar($arquivo, Auth::empresaId());
            $alterarImagem = true;
        } elseif ($this->post('remover_imagem') === '1') {
            $alterarImagem = true;
        }

        try {
            $imagemAntiga = $dao->atualizar($novo, $alterarImagem, $nomeNovo);   // a atualização do produto não muda o estoque
        } catch (Throwable $erro) {
            UploadImagem::remover(Auth::empresaId(), $nomeNovo);   // remove a nova foto se a atualização falhar
            throw $erro;
        }

        // A foto antiga só é removida depois que a alteração é salva no banco.
        if ($alterarImagem) {
            UploadImagem::remover(Auth::empresaId(), $imagemAntiga);
        }

        Sessao::flash('sucesso', 'Produto atualizado com sucesso.');
        $this->redirecionar('produtos/index');
    }

    /** Mostra os detalhes do produto, incluindo a foto e a situação do estoque. */
    public function acaoVer(): void
    {
        $produto = (new ProdutoDAO(Auth::empresaId()))->buscarDetalhe($this->idDaUrl());
        if ($produto === null) {
            $this->naoEncontrado();
        }

        $this->view('produtos/ver', ['titulo' => $produto['nome'], 'produto' => $produto]);
    }

    /**
     * Exibe a foto do produto.
     * As imagens ficam fora da pasta pública e só podem ser acessadas por usuários logados.
     * A busca considera apenas os produtos da empresa do usuário.
     */
    public function acaoImagem(): void
    {
        $produto = (new ProdutoDAO(Auth::empresaId()))->buscarPorId($this->idDaUrl());
        $mini    = $this->consulta('t') !== 'grande';

        $caminho = ($produto !== null && $produto->imagem !== null && $produto->imagem !== '')
            ? UploadImagem::caminho((int) $produto->empresa_id, (string) $produto->imagem, $mini)
            : null;

        if ($caminho === null || !is_file($caminho)) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Imagem não encontrada.';
            exit;
        }

        // Cada troca de foto gera um nome diferente, permitindo que o navegador use o cache.
        $etag = '"' . md5($produto->imagem . ($mini ? 'm' : 'g')) . '"';
        session_write_close();   // libera a sessão para carregar várias miniaturas ao mesmo tempo

        header('ETag: ' . $etag);
        header('Cache-Control: private, max-age=86400');
        header('X-Content-Type-Options: nosniff');

        if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
            http_response_code(304);
            exit;
        }

        header('Content-Type: ' . UploadImagem::mimePorNome((string) $produto->imagem));
        header('Content-Length: ' . filesize($caminho));
        readfile($caminho);
        exit;
    }

    /** Inativa ou reativa um produto. Ele não é excluído para manter o histórico de movimentações e vendas. */
    public function acaoStatus(): void
    {
        $this->exigirPost();

        $dao = new ProdutoDAO(Auth::empresaId());
        $produto = $dao->buscarPorId($this->idDaUrl());
        if ($produto === null) {
            $this->naoEncontrado();
        }

        $ativo = $this->post('ativo') === '1' ? 1 : 0;

        if ($ativo === 1) {
            $categoria = (new CategoriaDAO(Auth::empresaId()))->buscarPorId((int) $produto->categoria_id);
            if ($categoria === null || (int) $categoria->ativo !== 1) {
                Sessao::flash('erro', 'Reative primeiro a categoria deste produto.');
                $this->redirecionar('produtos/index');
            }
        }

        $dao->alterarAtivo((int) $produto->id, $ativo);
        Sessao::flash('sucesso', $ativo === 1 ? 'Produto reativado.' : 'Produto inativado. O histórico foi preservado.');
        $this->redirecionar('produtos/index');
    }

    private function formulario(string $titulo, string $acao, array $dados, array $erros, bool $edicao, ?Produto $produto): void
    {
        $this->view('produtos/form', [
            'titulo'     => $titulo,
            'acao'       => $acao,
            'dados'      => $dados,
            'erros'      => $erros,
            'edicao'     => $edicao,
            'produto'    => $produto,
            'categorias' => (new CategoriaDAO(Auth::empresaId()))->listarAtivas(),
        ]);
    }

    private function dados(Validador $v, bool $comEstoqueInicial): array
    {
        $dados = [
            'codigo'         => $v->valor('codigo'),
            'nome'           => $v->valor('nome'),
            'categoria_id'   => $v->valor('categoria_id'),
            'descricao'      => $v->valor('descricao'),
            'preco_custo'    => $v->valor('preco_custo'),
            'preco_venda'    => $v->valor('preco_venda'),
            'estoque_minimo' => $v->valor('estoque_minimo'),
        ];
        if ($comEstoqueInicial) {
            $dados['estoque_inicial'] = $v->valor('estoque_inicial');
        }
        return $dados;
    }

    /** Monta o objeto Produto com os dados que já foram validados. */
    private function montar(Validador $v): Produto
    {
        return new Produto([
            'categoria_id'   => (int) $v->valor('categoria_id'),
            'codigo'         => mb_strtoupper($v->valor('codigo'), 'UTF-8'),
            'nome'           => $v->valor('nome'),
            'descricao'      => $v->valor('descricao') !== '' ? $v->valor('descricao') : null,
            'preco_custo'    => Validador::normalizarDecimal($v->valor('preco_custo')),
            'preco_venda'    => Validador::normalizarDecimal($v->valor('preco_venda')),
            'estoque_minimo' => (int) $v->valor('estoque_minimo'),
        ]);
    }

    private function validar(int $idAtual, int $categoriaAtual, bool $novo): Validador
    {
        $v = new Validador($_POST);

        $v->obrigatorio('codigo', 'Código')->tamanho('codigo', 'Código', 1, 30);
        if ($v->valor('codigo') !== '' && !isset($v->erros()['codigo'])) {
            if (!preg_match('/^[A-Za-z0-9._-]+$/', $v->valor('codigo'))) {
                $v->erro('codigo', 'O código deve ter apenas letras, números, ponto, hífen ou sublinhado.');
            } elseif ((new ProdutoDAO(Auth::empresaId()))->codigoEmUso(mb_strtoupper($v->valor('codigo'), 'UTF-8'), $idAtual)) {
                $v->erro('codigo', 'Já existe um produto com este código.');
            }
        }

        $v->obrigatorio('nome', 'Nome')->tamanho('nome', 'Nome', 2, 120);
        $v->tamanho('descricao', 'Descrição', 0, 255);
        $v->obrigatorio('preco_custo', 'Preço de custo')->dinheiro('preco_custo', 'Preço de custo');
        $v->obrigatorio('preco_venda', 'Preço de venda')->dinheiro('preco_venda', 'Preço de venda', false);
        $v->inteiro('estoque_minimo', 'Estoque mínimo');
        if ($novo) {
            $v->inteiro('estoque_inicial', 'Estoque inicial');
        }

        // A foto é opcional. O servidor confere o formato, o tamanho e as dimensões.
        $arquivo = $_FILES['imagem'] ?? null;
        if (UploadImagem::enviado($arquivo)) {
            $erroImagem = UploadImagem::validar($arquivo);
            if ($erroImagem !== null) {
                $v->erro('imagem', $erroImagem);
            }
        }

        // A categoria precisa estar ativa, a menos que seja a mesma que o produto já usa.
        $v->obrigatorio('categoria_id', 'Categoria');
        if ($v->valor('categoria_id') !== '' && !isset($v->erros()['categoria_id'])) {
            $categoriaId = preg_match('/^\d+$/', $v->valor('categoria_id')) ? (int) $v->valor('categoria_id') : 0;
            $categoria = $categoriaId > 0 ? (new CategoriaDAO(Auth::empresaId()))->buscarPorId($categoriaId) : null;

            if ($categoria === null) {
                $v->erro('categoria_id', 'Selecione uma categoria válida.');
            } elseif ((int) $categoria->ativo !== 1 && $categoriaId !== $categoriaAtual) {
                $v->erro('categoria_id', 'Esta categoria está inativa.');
            }
        }

        return $v;
    }
}