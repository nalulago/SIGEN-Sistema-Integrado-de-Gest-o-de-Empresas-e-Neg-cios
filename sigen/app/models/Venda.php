<?php
declare(strict_types=1);

class Venda extends Model
{
    public const FORMAS_PAGAMENTO = [
        'dinheiro' => 'Dinheiro',
        'pix'      => 'Pix',
        'debito'   => 'Cartão de débito',
        'credito'  => 'Cartão de crédito',
    ];

    public $id = null;
    public $empresa_id = null;   // preenchido pelo DAO a partir da sessão, nunca do formulário
    public $numero = null;       // número da venda dentro da empresa
    public $usuario_id = null;
    public $total = '0.00';
    public $forma_pagamento = 'dinheiro';
    public $status = 'finalizada';   // finalizada | cancelada
    public $data_venda = null;
    public $cancelada_em = null;
    public $motivo_cancelamento = null;
}
