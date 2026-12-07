<?php
declare(strict_types=1);

class Documento extends Model
{
    /** Tipos aceitos no upload (tipo real do arquivo => extensão gravada). */
    public const TIPOS_PERMITIDOS = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
    ];
    public const TAMANHO_MAXIMO = 5242880;   // 5 MB

    public $id = null;
    public $empresa_id = null;   // preenchido pelo DAO a partir da sessão, nunca do formulário
    public $usuario_id = null;
    public $venda_id = null;
    public $movimentacao_id = null;
    public $nome_original = '';
    public $nome_arquivo = '';
    public $tipo_mime = '';
    public $tamanho_bytes = 0;
    public $enviado_em = null;
}
