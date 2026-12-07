<?php
declare(strict_types=1);

/**
 * Carrinho do PDV. Fica SOMENTE na sessão: enquanto a venda não é finalizada,
 * nada é gravado no banco e o estoque não muda.
 * Estrutura: [produto_id => quantidade]
 */
class Carrinho
{
    private const CHAVE = 'carrinho';

    /** @return array<int,int> */
    public static function itens(): array
    {
        $itens = Sessao::obter(self::CHAVE, []);
        return is_array($itens) ? $itens : [];
    }

    public static function quantidadeDe(int $produtoId): int
    {
        return (int) (self::itens()[$produtoId] ?? 0);
    }

    /** Define a quantidade de um produto (0 ou menos remove do carrinho). */
    public static function definir(int $produtoId, int $quantidade): void
    {
        $itens = self::itens();
        if ($quantidade <= 0) {
            unset($itens[$produtoId]);
        } else {
            $itens[$produtoId] = $quantidade;
        }
        Sessao::definir(self::CHAVE, $itens);
    }

    public static function remover(int $produtoId): void
    {
        self::definir($produtoId, 0);
    }

    public static function limpar(): void
    {
        Sessao::remover(self::CHAVE);
    }

    public static function vazio(): bool
    {
        return self::itens() === [];
    }
}
