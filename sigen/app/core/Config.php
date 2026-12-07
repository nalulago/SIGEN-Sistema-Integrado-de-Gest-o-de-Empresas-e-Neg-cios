<?php
declare(strict_types=1);

/**
 * Carrega as configurações do arquivo config/config.php.
 * Exemplo: Config::get('db.host') ou Config::get('app.fuso', 'padrão').
 */
class Config
{
    private static ?array $dados = null;

    public static function get(string $chave, mixed $padrao = null): mixed
    {
        if (self::$dados === null) {
            self::$dados = require RAIZ . '/config/config.php';
        }

        $valor = self::$dados;
        foreach (explode('.', $chave) as $parte) {
            if (!is_array($valor) || !array_key_exists($parte, $valor)) {
                return $padrao;
            }
            $valor = $valor[$parte];
        }
        return $valor;
    }
}