<?php
declare(strict_types=1);

class Categoria extends Model
{
    public $id = null;
    public $empresa_id = null;   // preenchido pelo DAO a partir da sessão, nunca do formulário
    public $nome = '';
    public $descricao = null;
    public $ativo = 1;
}
