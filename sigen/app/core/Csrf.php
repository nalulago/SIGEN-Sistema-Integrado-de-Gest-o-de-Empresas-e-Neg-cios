<?php
declare(strict_types=1);

/**
 * Proteção contra ataques CSRF.
 *
 * Gera um token aleatório para a sessão, que é enviado junto com os formulários.
 * O Router confere esse token nas requisições POST para evitar que outros sites
 * façam ações usando a conta do usuário.
 */
class Csrf
{
    public const CAMPO = '_csrf';

    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    /** Confere se o token enviado pelo formulário é o mesmo da sessão. */
    public static function validar(): bool
    {
        $enviado  = $_POST[self::CAMPO] ?? '';
        $esperado = $_SESSION['_csrf'] ?? '';

        return is_string($enviado)
            && is_string($esperado)
            && $esperado !== ''
            && hash_equals($esperado, $enviado);
    }

    /** Gera outro token, usado ao iniciar o login. */
    public static function renovar(): void
    {
        unset($_SESSION['_csrf']);
    }
}