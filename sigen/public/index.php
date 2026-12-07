<?php
declare(strict_types=1);

/**
 * Arquivo principal do SIGEN. Todas as paginas passam por aqui.
 */

define('RAIZ', dirname(__DIR__));

// Carrega as classes quando necessario.
spl_autoload_register(function (string $classe): void {
    foreach (['core', 'controllers', 'models', 'dao'] as $pasta) {
        $arquivo = RAIZ . '/app/' . $pasta . '/' . $classe . '.php';
        if (is_file($arquivo)) {
            require $arquivo;
            return;
        }
    }
});

require RAIZ . '/app/core/helpers.php';

// Os erros ficam salvos no log e so aparecem na tela se o modo debug estiver ativo.
error_reporting(E_ALL);
ini_set('display_errors', Config::get('app.debug', false) ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', RAIZ . '/storage/logs/erros.log');
date_default_timezone_set((string) Config::get('app.fuso', 'America/Sao_Paulo'));

// Define alguns cabecalhos de seguranca.
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

// Registra erros e mostra uma mensagem simples para o usuario.
set_exception_handler(function (Throwable $erro): void {
    error_log('[SIGEN] ' . get_class($erro) . ': ' . $erro->getMessage()
        . ' em ' . $erro->getFile() . ':' . $erro->getLine());

    if ($erro instanceof PDOException) {
        Router::erro(
            500,
            'Erro no banco de dados',
            'Nao foi possivel acessar o banco de dados. Verifique se o MySQL/MariaDB esta ligado e se o arquivo config/config.php esta correto.'
        );
        return;
    }

    Router::erro(500, 'Algo deu errado', 'Ocorreu um erro inesperado. Tente novamente em instantes.');
});

Sessao::iniciar();
(new Router())->despachar();