<?php
declare(strict_types=1);

/**
 * Classe base dos DAOs que trabalham com os dados de uma empresa.
 *
 * Todas as consultas, alterações e travas de registros (FOR UPDATE) devem
 * considerar o empresa_id. Os INSERTs também devem salvar a empresa do
 * usuário logado. Esse ID vem da sessão (Auth::empresaId()), nunca de
 * formulários ou da URL.
 *
 * Se a empresa não for informada, a classe gera um erro para evitar
 * operações sem identificação da empresa.
 */
abstract class TenantDAO
{
    protected PDO $pdo;
    protected int $empresaId;

    public function __construct(int $empresaId)
    {
        if ($empresaId <= 0) {
            throw new LogicException('Operação sem empresa autenticada.');
        }

        $this->pdo       = Conexao::obter();
        $this->empresaId = $empresaId;
    }
}