<?php
declare(strict_types=1);

class Usuario extends Model
{
    public $id = null;
    public $empresa_id = null;   // preenchido pelo DAO a partir da sessão, nunca do formulário
    public $nome = '';
    public $email = '';
    public $senha_hash = '';
    public $perfil = 'operador';   // admin | operador
    public $ativo = 1;
    public $criado_em = null;

    public function ehAdmin(): bool
    {
        return $this->perfil === 'admin';
    }
}
