<?php
declare(strict_types=1);

class Empresa extends Model
{
    public $id = null;
    public $nome = '';
    public $cnpj = null;                 // só os 14 números (ou null)
    public $proximo_numero_venda = 1;
    public $criado_em = null;
}
