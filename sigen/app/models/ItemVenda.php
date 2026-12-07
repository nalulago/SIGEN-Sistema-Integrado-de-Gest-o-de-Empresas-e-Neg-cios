<?php
declare(strict_types=1);

class ItemVenda extends Model
{
    public $id = null;
    public $empresa_id = null;   // preenchido pelo DAO a partir da sessão, nunca do formulário
    public $venda_id = null;
    public $produto_id = null;
    public $quantidade = 0;
    public $preco_unitario = '0.00';   // preço no momento da venda
    public $subtotal = '0.00';
}
