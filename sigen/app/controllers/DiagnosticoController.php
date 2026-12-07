<?php
declare(strict_types=1);

/**
 * Verifica se a instalação está funcionando corretamente.
 * Confere o PHP, banco de dados, pastas e rotas do sistema.
 */
class DiagnosticoController extends Controller
{
    /** Tabelas e colunas que devem existir no banco. */
    private const ESTRUTURA = [
        'empresas'      => ['id', 'nome', 'cnpj', 'proximo_numero_venda'],
        'usuarios'      => ['id', 'empresa_id', 'nome', 'email', 'senha_hash', 'perfil', 'ativo'],
        'categorias'    => ['id', 'empresa_id', 'nome', 'ativo'],
        'produtos'      => ['id', 'empresa_id', 'categoria_id', 'codigo', 'nome', 'imagem', 'preco_custo', 'preco_venda', 'estoque_atual', 'estoque_minimo', 'ativo'],
        'vendas'        => ['id', 'empresa_id', 'numero', 'usuario_id', 'total', 'forma_pagamento', 'status'],
        'itens_venda'   => ['id', 'empresa_id', 'venda_id', 'produto_id', 'quantidade', 'preco_unitario', 'subtotal'],
        'movimentacoes' => ['id', 'empresa_id', 'produto_id', 'usuario_id', 'venda_id', 'tipo', 'origem', 'quantidade', 'saldo_anterior', 'saldo_posterior'],
        'documentos'    => ['id', 'empresa_id', 'usuario_id', 'venda_id', 'movimentacao_id', 'nome_original', 'nome_arquivo'],
    ];

    public function __construct()
    {
        $this->exigirAdmin();
    }

    public function acaoIndex(): void
    {
        $this->view('diagnostico/index', [
            'titulo'       => 'Diagnóstico da instalação',
            'verificacoes' => $this->verificar(),
            'gdAtivo'      => extension_loaded('gd'),
        ]);
    }

    /** Verifica os principais itens da instalação. */
    private function verificar(): array
    {
        $itens = [];
        $adicionar = function (string $grupo, string $rotulo, string $situacao, string $detalhe, string $ajuda = '') use (&$itens): void {
            $itens[] = ['grupo' => $grupo, 'rotulo' => $rotulo, 'situacao' => $situacao, 'detalhe' => $detalhe, 'ajuda' => $ajuda];
        };

        // Verifica a versão do PHP e as extensões necessárias.
        $versaoOk = version_compare(PHP_VERSION, '8.0.0', '>=');
        $adicionar('PHP', 'Versão do PHP', $versaoOk ? 'ok' : 'erro', PHP_VERSION, $versaoOk ? '' : 'O SIGEN exige PHP 8.0 ou superior. Atualize o XAMPP.');

        foreach ([
            'pdo_mysql' => ['erro', 'Conexão com o MySQL/MariaDB.', 'Ative a extensão no php.ini (extension=pdo_mysql) e reinicie o Apache.'],
            'mbstring'  => ['erro', 'Textos com acentos (validações).', 'Ative a extensão no php.ini (extension=mbstring) e reinicie o Apache.'],
            'fileinfo'  => ['erro', 'Verificação do tipo real dos arquivos enviados.', 'Ative a extensão no php.ini (extension=fileinfo) e reinicie o Apache.'],
            'gd'        => ['aviso', 'Redimensionar as fotos dos produtos. Sem ela, as fotos funcionam, mas são guardadas como foram enviadas.', 'Ative no php.ini (extension=gd) e reinicie o Apache. Veja docs/habilitar-gd-xampp.md.'],
            'exif'      => ['aviso', 'Girar automaticamente fotos de celular.', 'Opcional: ative no php.ini (extension=exif) e reinicie o Apache.'],
        ] as $extensao => [$gravidade, $para, $ajuda]) {
            $ativa = extension_loaded($extensao);
            $adicionar('PHP', 'Extensão ' . $extensao, $ativa ? 'ok' : $gravidade, $ativa ? 'ativa' : 'desativada: ' . $para, $ativa ? '' : $ajuda);
        }

        if (extension_loaded('gd') && function_exists('gd_info')) {
            $info = gd_info();
            foreach (['JPEG Support' => 'JPG', 'PNG Support' => 'PNG', 'WebP Support' => 'WebP'] as $chave => $formato) {
                $ativo = !empty($info[$chave]);
                $adicionar('PHP', 'GD: suporte a ' . $formato, $ativo ? 'ok' : 'aviso', $ativo ? 'ativo' : 'sem suporte (as fotos deste formato serão guardadas sem redimensionar)');
            }
        }

        $uploadMax = $this->bytes((string) ini_get('upload_max_filesize'));
        $postMax   = $this->bytes((string) ini_get('post_max_size'));
        $envioOk   = ini_get('file_uploads') && $uploadMax >= 5 * 1024 * 1024 && $postMax >= 5 * 1024 * 1024;
        $adicionar('PHP', 'Limites de envio de arquivos', $envioOk ? 'ok' : 'aviso',
            'upload_max_filesize=' . ini_get('upload_max_filesize') . ', post_max_size=' . ini_get('post_max_size') . ', memory_limit=' . ini_get('memory_limit'),
            $envioOk ? '' : 'Para documentos de até 5 MB, ajuste upload_max_filesize e post_max_size no php.ini e reinicie o Apache.');

        // Confere a conexão e a estrutura do banco de dados.
        try {
            $dao = new DiagnosticoDAO();
            $adicionar('Banco de dados', 'Conexão', 'ok', 'conectado, servidor ' . $dao->versaoServidor());

            $existentes = $dao->colunas();
            $faltando = [];
            foreach (self::ESTRUTURA as $tabela => $colunas) {
                if (!isset($existentes[$tabela])) {
                    $faltando[] = "tabela $tabela";
                    continue;
                }
                foreach ($colunas as $coluna) {
                    if (!in_array($coluna, $existentes[$tabela], true)) {
                        $faltando[] = "$tabela.$coluna";
                    }
                }
            }
            $adicionar('Banco de dados', 'Tabelas e colunas', $faltando === [] ? 'ok' : 'erro',
                $faltando === [] ? 'todas as 8 tabelas e colunas esperadas existem' : 'faltando: ' . implode(', ', $faltando),
                $faltando === [] ? '' : 'Instalação nova: importe database/sigen.sql. Banco com dados: rode database/migracoes/001_multiempresa.sql e 002_imagem_produto.sql (veja docs/migracao-multiempresa.md).');

            $fks = $dao->contarChavesEstrangeiras();
            $adicionar('Banco de dados', 'Chaves estrangeiras', $fks === 17 ? 'ok' : 'aviso', "$fks encontradas (esperado: 17)",
                $fks === 17 ? '' : 'Estrutura diferente da esperada. Reimporte database/sigen.sql (instalação nova) ou termine a migração 001.');

            $checks = $dao->contarRegrasCheck();
            $adicionar('Banco de dados', 'Regras CHECK (camada extra de integridade)', $checks > 0 ? 'ok' : 'aviso',
                $checks > 0 ? "$checks regras ativas" : 'nenhuma ativa: servidor sem suporte (MySQL < 8.0.16 ou MariaDB < 10.2.1). O PHP continua validando tudo.');

            $empresa = (new EmpresaDAO())->buscarPorId(Auth::empresaId());
            $adicionar('Banco de dados', 'Empresa do usuário logado', $empresa !== null ? 'ok' : 'erro', $empresa !== null ? 'encontrada' : 'não encontrada');
        } catch (Throwable $erro) {
            error_log('[SIGEN] diagnóstico: ' . $erro->getMessage());
            $adicionar('Banco de dados', 'Consulta ao banco', 'erro', 'não foi possível consultar (veja storage/logs/erros.log)');
        }

        // Verifica se as pastas do sistema podem receber arquivos.
        foreach (['storage/logs' => 'registro de erros', 'storage/uploads' => 'documentos', 'storage/produtos' => 'fotos dos produtos'] as $pasta => $uso) {
            $gravavel = is_dir(RAIZ . '/' . $pasta) && is_writable(RAIZ . '/' . $pasta);
            $adicionar('Pastas', $pasta, $gravavel ? 'ok' : 'erro', $gravavel ? "gravável ($uso)" : "inexistente ou sem permissão de gravação ($uso)",
                $gravavel ? '' : 'Crie a pasta e dê permissão de escrita ao usuário do Apache.');
        }

        $bloqueios = 0;
        foreach (['app', 'config', 'database', 'docs', 'storage'] as $pasta) {
            $bloqueios += is_file(RAIZ . '/' . $pasta . '/.htaccess') ? 1 : 0;
        }
        $adicionar('Pastas', 'Arquivos .htaccess de proteção', $bloqueios === 5 ? 'ok' : 'aviso', "$bloqueios de 5 presentes",
            'Presença do arquivo não prova que o Apache o aplica: teste abrir http://localhost/sigen/database/sigen.sql (deve dar 403).');

        // Confere se os módulos e suas ações estão disponíveis.
        foreach (Router::controllers() as $modulo => $classe) {
            if (!class_exists($classe)) {
                $adicionar('Rotas', "Módulo $modulo", 'erro', "classe $classe não encontrada");
                continue;
            }
            $acoes = array_filter(get_class_methods($classe), static fn (string $m): bool => str_starts_with($m, 'acao'));
            $adicionar('Rotas', "Módulo $modulo", $acoes === [] ? 'erro' : 'ok', count($acoes) . ' ação(ões): ' . strtolower(implode(', ', array_map(static fn (string $m): string => substr($m, 4), $acoes))));
        }

        return $itens;
    }

    /** Transforma valores do php.ini, como "40M" ou "2G", em bytes. */
    private function bytes(string $texto): int
    {
        $texto = trim($texto);
        if ($texto === '' || $texto === '-1') {
            return PHP_INT_MAX;
        }

        $numero = (float) $texto;
        return (int) match (strtolower(substr($texto, -1))) {
            'g' => $numero * 1024 * 1024 * 1024,
            'm' => $numero * 1024 * 1024,
            'k' => $numero * 1024,
            default => $numero,
        };
    }
}