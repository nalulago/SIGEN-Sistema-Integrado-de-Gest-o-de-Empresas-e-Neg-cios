<?php
declare(strict_types=1);

/**
 * Usada quando acontece um erro em alguma regra do sistema,
 * como estoque insuficiente. A mensagem pode ser exibida ao usuário.
 * O campo é opcional e indica onde ocorreu o erro.
 */
class RegraNegocioException extends RuntimeException
{
    private string $campo;

    public function __construct(string $mensagem, string $campo = '')
    {
        parent::__construct($mensagem);
        $this->campo = $campo;
    }

    public function campo(): string
    {
        return $this->campo;
    }
}