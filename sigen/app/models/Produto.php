<?php
declare(strict_types=1);

class Produto extends Model
{
    public $id = null;
    public $empresa_id = null;   // preenchido pelo DAO a partir da sessão, nunca do formulário
    public $categoria_id = null;
    public $codigo = '';
    public $nome = '';
    public $descricao = null;
    public $imagem = null;           // nome do arquivo da foto (null = imagem padrão)
    public $preco_custo = '0.00';   // texto com 2 casas (DECIMAL)
    public $preco_venda = '0.00';
    public $estoque_atual = 0;      // quantidades são sempre inteiras
    public $estoque_minimo = 0;
    public $ativo = 1;
}
