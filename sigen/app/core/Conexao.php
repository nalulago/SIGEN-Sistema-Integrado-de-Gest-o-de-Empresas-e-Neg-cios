<?php
declare(strict_types=1);

/**
 * Cria a conexão com o banco apenas uma vez e disponibiliza para o sistema.
 * Os DAOs acessam a conexão usando Conexao::obter().
 */
class Conexao
{
    private static ?PDO $pdo = null;

    public static function obter(): PDO
    {
        if (self::$pdo === null) {
            $c = Config::get('db');
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $c['host'],
                $c['porta'],
                $c['nome'],
                $c['charset']
            );

            self::$pdo = new PDO($dsn, $c['usuario'], $c['senha'], [
                // Faz os erros do banco serem informados como exceções.
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                // Retorna os resultados em arrays associativos.
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Envia os dados separados do comando SQL.
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);

            // Impede que valores inválidos sejam ajustados sem avisar.
            self::$pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
        }

        return self::$pdo;
    }
}