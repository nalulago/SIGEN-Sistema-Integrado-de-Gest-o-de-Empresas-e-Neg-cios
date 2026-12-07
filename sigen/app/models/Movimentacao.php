<?php
declare(strict_types=1);

class Movimentacao extends Model
{
    public const TIPOS = ['entrada' => 'Entrada', 'saida' => 'Saída', 'ajuste' => 'Ajuste'];
    public const ORIGENS = ['manual' => 'Manual', 'venda' => 'Venda', 'cancelamento' => 'Cancelamento de venda'];

    public $id = null;
    public $empresa_id = null;   // preenchido pelo DAO a partir da sessão, nunca do formulário
    public $produto_id = null;
    public $usuario_id = null;
    public $venda_id = null;
    public $tipo = 'entrada';
    public $origem = 'manual';
    public $quantidade = 0;
    public $saldo_anterior = 0;
    public $saldo_posterior = 0;
    public $observacao = null;
    public $data_movimentacao = null;   // null = data/hora atual do banco
}
