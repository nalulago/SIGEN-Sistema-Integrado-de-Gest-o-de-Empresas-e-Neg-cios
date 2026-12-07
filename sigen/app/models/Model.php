<?php
declare(strict_types=1);

/**
 * Base dos models: preenche os atributos a partir de um array
 * (por exemplo, uma linha vinda do banco ou os dados de um formulário).
 */
abstract class Model
{
    public function __construct(array $dados = [])
    {
        $this->preencher($dados);
    }

    public function preencher(array $dados): void
    {
        foreach ($dados as $campo => $valor) {
            if (property_exists($this, $campo)) {
                $this->$campo = $valor;
            }
        }
    }
}
