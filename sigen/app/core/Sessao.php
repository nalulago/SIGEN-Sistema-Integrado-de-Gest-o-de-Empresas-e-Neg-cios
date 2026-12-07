<?php
declare(strict_types=1);

/**
 * Cuida das sessões do sistema, incluindo iniciar, guardar e remover dados,
 * exibir mensagens temporárias e encerrar a sessão.
 */
class Sessao
{
    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name('sigen_sessao');
        session_set_cookie_params([
            'lifetime' => 0,                          // Encerra ao fechar o navegador.
            'path'     => '/',
            'httponly' => true,                       // Impede o acesso ao cookie pelo JavaScript.
            'samesite' => 'Lax',                      // Ajuda a evitar o envio do cookie por outros sites.
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }

    /** Gera um novo ID para a sessão após o login. */
    public static function regenerar(): void
    {
        session_regenerate_id(true);
    }

    public static function definir(string $chave, mixed $valor): void
    {
        $_SESSION[$chave] = $valor;
    }

    public static function obter(string $chave, mixed $padrao = null): mixed
    {
        return $_SESSION[$chave] ?? $padrao;
    }

    public static function remover(string $chave): void
    {
        unset($_SESSION[$chave]);
    }

    /** Apaga os dados e encerra a sessão ao sair da conta. */
    public static function destruir(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /** Guarda uma mensagem para a próxima página. Tipos: sucesso, erro ou aviso. */
    public static function flash(string $tipo, string $mensagem): void
    {
        $_SESSION['_flash'][] = ['tipo' => $tipo, 'mensagem' => $mensagem];
    }

    /** Retorna as mensagens guardadas e depois as apaga. */
    public static function lerFlash(): array
    {
        $mensagens = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $mensagens;
    }
}