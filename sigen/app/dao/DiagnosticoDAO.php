<?php
declare(strict_types=1);

/**
 * Faz consultas de leitura no próprio banco para a página de diagnóstico
 * (DiagnosticoController). Não acessa dados das empresas.
 */
class DiagnosticoDAO
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Conexao::obter();
    }

    public function versaoServidor(): string
    {
        return (string) $this->pdo->query('SELECT VERSION()')->fetchColumn();
    }

    /** Retorna as tabelas e suas colunas existentes no banco atual. */
    public function colunas(): array
    {
        $st = $this->pdo->query(
            'SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()'
        );

        $tabelas = [];
        foreach ($st->fetchAll() as $linha) {
            $tabelas[strtolower((string) $linha['TABLE_NAME'])][] = strtolower((string) $linha['COLUMN_NAME']);
        }
        return $tabelas;
    }

    public function contarChavesEstrangeiras(): int
    {
        return (int) $this->pdo->query(
            "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
        )->fetchColumn();
    }

    /** Conta as regras CHECK. Em servidores sem suporte, o PHP continua fazendo as validações. */
    public function contarRegrasCheck(): int
    {
        return (int) $this->pdo->query(
            "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = 'CHECK'"
        )->fetchColumn();
    }
}