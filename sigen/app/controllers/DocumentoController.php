<?php
declare(strict_types=1);

class DocumentoController extends Controller
{
    public function acaoIndex(): void
    {
        $vinculo = $this->consulta('vinculo');
        if (!in_array($vinculo, ['venda', 'movimentacao'], true)) {
            $vinculo = '';
        }

        $filtros = ['busca' => $this->consulta('busca'), 'vinculo' => $vinculo];

        $this->view('documentos/index', [
            'titulo'     => 'Documentos',
            'documentos' => (new DocumentoDAO(Auth::empresaId()))->listar($filtros),
            'filtros'    => $filtros,
        ]);
    }

    /** Formulário de envio. Pode preencher o tipo e o número pela URL. */
    public function acaoNovo(): void
    {
        $tipo = $this->consulta('tipo');
        $this->formulario([
            'tipo_vinculo'   => in_array($tipo, ['venda', 'movimentacao'], true) ? $tipo : 'venda',
            'numero_vinculo' => preg_match('/^\d+$/', $this->consulta('numero')) ? $this->consulta('numero') : '',
        ], []);
    }

    public function acaoSalvar(): void
    {
        $this->exigirPost();

        $v = new Validador($_POST);
        $v->obrigatorio('tipo_vinculo', 'Vincular a')->opcoes('tipo_vinculo', 'Vincular a', ['venda', 'movimentacao']);
        $v->obrigatorio('numero_vinculo', 'Número')->inteiro('numero_vinculo', 'Número', 1, 2000000000);

        // Verifica se a venda ou movimentação informada existe.
        $tipo   = $v->valor('tipo_vinculo');
        $numero = preg_match('/^\d+$/', $v->valor('numero_vinculo')) ? (int) $v->valor('numero_vinculo') : 0;
        $vendaId = null;
        $movimentacaoId = null;

        if ($v->valido()) {
            // Busca a venda pelo número informado.
            // A busca considera apenas os registros da empresa logada.
            $idDaVenda = $tipo === 'venda' ? (new VendaDAO(Auth::empresaId()))->idPorNumero($numero) : null;

            if ($tipo === 'venda' && $idDaVenda !== null) {
                $vendaId = $idDaVenda;
            } elseif ($tipo === 'movimentacao' && (new MovimentacaoDAO(Auth::empresaId()))->existe($numero)) {
                $movimentacaoId = $numero;
            } else {
                $v->erro('numero_vinculo', $tipo === 'venda' ? 'Venda não encontrada.' : 'Movimentação não encontrada.');
            }
        }

        // Verifica o arquivo enviado.
        $arquivo = $_FILES['arquivo'] ?? null;
        $mime = '';
        $erroArquivo = $this->validarArquivo($arquivo, $mime);
        if ($erroArquivo !== null) {
            $v->erro('arquivo', $erroArquivo);
        }

        if (!$v->valido()) {
            $this->formulario(['tipo_vinculo' => $tipo, 'numero_vinculo' => $v->valor('numero_vinculo')], $v->erros());
            return;
        }

        // Gera um nome para salvar o arquivo na pasta.
        $nomeArquivo = bin2hex(random_bytes(16)) . '.' . Documento::TIPOS_PERMITIDOS[$mime];
        $destino = RAIZ . '/storage/uploads/' . $nomeArquivo;

        if (!move_uploaded_file($arquivo['tmp_name'], $destino)) {
            throw new RuntimeException('Falha ao gravar o arquivo enviado.');
        }

        try {
            (new DocumentoDAO(Auth::empresaId()))->inserir(new Documento([
                'usuario_id'      => Auth::id(),
                'venda_id'        => $vendaId,
                'movimentacao_id' => $movimentacaoId,
                'nome_original'   => mb_substr(basename((string) $arquivo['name']), 0, 150, 'UTF-8'),
                'nome_arquivo'    => $nomeArquivo,
                'tipo_mime'       => $mime,
                'tamanho_bytes'   => (int) $arquivo['size'],
            ]));
        } catch (Throwable $erro) {
            @unlink($destino);   // Apaga o arquivo se ocorrer erro ao salvar no banco
            throw $erro;
        }

        Sessao::flash('sucesso', 'Documento enviado com sucesso.');
        $this->redirecionar('documentos/index');
    }

    /** Permite baixar um documento cadastrado. */
    public function acaoBaixar(): void
    {
        $documento = (new DocumentoDAO(Auth::empresaId()))->buscarPorId($this->idDaUrl());
        if ($documento === null) {
            $this->naoEncontrado();
        }

        $caminho = RAIZ . '/storage/uploads/' . basename($documento->nome_arquivo);
        if (!is_file($caminho)) {
            Router::erro(404, 'Arquivo não encontrado', 'O arquivo deste documento não está mais disponível no servidor.');
            exit;
        }

        $simples = preg_replace('/[^A-Za-z0-9._-]/', '_', $documento->nome_original);
        header('Content-Type: ' . $documento->tipo_mime);
        header('Content-Length: ' . filesize($caminho));
        header('Content-Disposition: attachment; filename="' . $simples . '"; filename*=UTF-8\'\'' . rawurlencode($documento->nome_original));
        header('X-Content-Type-Options: nosniff');
        readfile($caminho);
        exit;
    }

    /** Verifica o arquivo e retorna uma mensagem caso tenha algum problema. */
    private function validarArquivo(mixed $arquivo, string &$mime): ?string
    {
        if (!is_array($arquivo) || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return 'Selecione um arquivo.';
        }
        if ($arquivo['error'] === UPLOAD_ERR_INI_SIZE || $arquivo['error'] === UPLOAD_ERR_FORM_SIZE) {
            return 'O arquivo é maior que o limite permitido (5 MB).';
        }
        if ($arquivo['error'] !== UPLOAD_ERR_OK) {
            return 'Não foi possível receber o arquivo. Tente novamente.';
        }
        if ((int) $arquivo['size'] > Documento::TAMANHO_MAXIMO) {
            return 'O arquivo é maior que o limite permitido (5 MB).';
        }
        if (!is_uploaded_file($arquivo['tmp_name'])) {
            return 'Arquivo de envio inválido.';
        }

        // Confere o tipo do arquivo pelo conteúdo, não apenas pelo nome ou extensão.
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);
        if (!isset(Documento::TIPOS_PERMITIDOS[$mime])) {
            return 'Tipo de arquivo não permitido. Envie PDF, JPG ou PNG.';
        }

        return null;
    }

    private function formulario(array $dados, array $erros): void
    {
        $this->view('documentos/form', ['titulo' => 'Enviar documento', 'dados' => $dados, 'erros' => $erros]);
    }
}