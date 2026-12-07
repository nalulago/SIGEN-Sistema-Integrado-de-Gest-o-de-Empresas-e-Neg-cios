<?php
declare(strict_types=1);

/**
 * Faz a validação dos dados recebidos pelos formulários.
 */
class Validador
{
    private array $dados;
    private array $erros = [];

    public function __construct(array $dados)
    {
        $this->dados = $dados;
    }

    /** Retorna o valor do campo sem espaços no início ou no final. */
    public function valor(string $campo): string
    {
        $valor = $this->dados[$campo] ?? '';
        return is_string($valor) ? trim($valor) : '';
    }

    public function obrigatorio(string $campo, string $rotulo): self
    {
        if ($this->valor($campo) === '') {
            $this->erro($campo, "$rotulo é obrigatório.");
        }
        return $this;
    }

    public function tamanho(string $campo, string $rotulo, int $minimo, int $maximo): self
    {
        $valor = $this->valor($campo);
        if ($valor === '' || isset($this->erros[$campo])) {
            return $this;   // campo vazio já é tratado em obrigatorio()
        }

        $tamanho = mb_strlen($valor, 'UTF-8');
        if ($tamanho < $minimo || $tamanho > $maximo) {
            $this->erro($campo, "$rotulo deve ter entre $minimo e $maximo caracteres.");
        }
        return $this;
    }

    public function email(string $campo, string $rotulo): self
    {
        $valor = $this->valor($campo);
        if ($valor === '' || isset($this->erros[$campo])) {
            return $this;
        }

        if (filter_var($valor, FILTER_VALIDATE_EMAIL) === false) {
            $this->erro($campo, "$rotulo não é um e-mail válido.");
        }
        return $this;
    }

    /** Aceita apenas números inteiros positivos ou zero. */
    public function inteiro(string $campo, string $rotulo, int $minimo = 0, int $maximo = 999999): self
    {
        $valor = $this->valor($campo);
        if ($valor === '' || isset($this->erros[$campo])) {
            return $this;
        }

        if (!preg_match('/^\d+$/', $valor)) {
            $this->erro($campo, "$rotulo deve ser um número inteiro, sem vírgula ou sinal.");
            return $this;
        }

        $numero = (int) $valor;
        if ($numero < $minimo || $numero > $maximo) {
            $this->erro($campo, "$rotulo deve estar entre $minimo e $maximo.");
        }
        return $this;
    }

    /** Aceita valores como 19,90 / 19.90 / 1.234,56. */
    public function dinheiro(string $campo, string $rotulo, bool $permitirZero = true): self
    {
        $valor = $this->valor($campo);
        if ($valor === '' || isset($this->erros[$campo])) {
            return $this;
        }

        $normalizado = self::normalizarDecimal($valor);
        if ($normalizado === null) {
            $this->erro($campo, "$rotulo deve ser um valor válido, como 19,90.");
        } elseif (!$permitirZero && (float) $normalizado <= 0) {
            $this->erro($campo, "$rotulo deve ser maior que zero.");
        }
        return $this;
    }

    /** Confere se o valor está entre as opções permitidas. */
    public function opcoes(string $campo, string $rotulo, array $permitidas): self
    {
        $valor = $this->valor($campo);
        if ($valor === '' || isset($this->erros[$campo])) {
            return $this;
        }

        if (!in_array($valor, $permitidas, true)) {
            $this->erro($campo, "$rotulo contém uma opção inválida.");
        }
        return $this;
    }

    /** Confere o CNPJ, que pode ser informado com ou sem pontuação. */
    public function cnpj(string $campo, string $rotulo): self
    {
        $valor = $this->valor($campo);
        if ($valor === '' || isset($this->erros[$campo])) {
            return $this;   // campo opcional
        }

        if (self::normalizarCnpj($valor) === null) {
            $this->erro($campo, "$rotulo inválido. Confira os 14 números.");
        }
        return $this;
    }

    /**
     * Confere a senha e sua confirmação.
     * Os espaços fazem parte da senha e não são removidos.
     * A senha deve ter entre 8 e 72 caracteres.
     */
    public function senha(string $campo, string $campoConfirmacao, bool $obrigatoria = true): self
    {
        $senha       = is_string($this->dados[$campo] ?? null) ? $this->dados[$campo] : '';
        $confirmacao = is_string($this->dados[$campoConfirmacao] ?? null) ? $this->dados[$campoConfirmacao] : '';

        if ($senha === '') {
            if ($obrigatoria) {
                $this->erro($campo, 'A senha é obrigatória.');
            }
        } elseif (mb_strlen($senha, 'UTF-8') < 8) {
            $this->erro($campo, 'A senha deve ter pelo menos 8 caracteres.');
        } elseif (strlen($senha) > 72) {
            $this->erro($campo, 'A senha deve ter no máximo 72 caracteres.');
        } elseif ($senha !== $confirmacao) {
            $this->erro($campoConfirmacao, 'A confirmação não confere com a senha.');
        }
        return $this;
    }

    /** Adiciona uma mensagem de erro ao campo. */
    public function erro(string $campo, string $mensagem): self
    {
        if (!isset($this->erros[$campo])) {
            $this->erros[$campo] = $mensagem;   // mantém apenas o primeiro erro do campo
        }
        return $this;
    }

    public function valido(): bool
    {
        return $this->erros === [];
    }

    public function erros(): array
    {
        return $this->erros;
    }

    /**
     * Converte valores como "1.234,56" ou "19,9" para o formato "1234.56".
     * Retorna null se o valor não estiver no formato esperado.
     * O dinheiro fica como texto para evitar problemas com arredondamento.
     */
    public static function normalizarDecimal(string $texto): ?string
    {
        $texto = trim(str_replace(' ', '', $texto));
        if ($texto === '') {
            return null;
        }

        if (str_contains($texto, ',')) {
            $texto = str_replace('.', '', $texto);   // remove o separador de milhar
            $texto = str_replace(',', '.', $texto);  // troca a vírgula pelo ponto
        }

        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $texto)) {
            return null;
        }

        return number_format((float) $texto, 2, '.', '');
    }

    /** Retorna os números do CNPJ se ele for válido. */
    public static function normalizarCnpj(string $texto): ?string
    {
        if (!preg_match('/^[0-9.\/\-\s]+$/', $texto)) {
            return null;
        }

        $digitos = preg_replace('/\D/', '', $texto);
        return self::cnpjValido($digitos) ? $digitos : null;
    }

    private static function cnpjValido(string $digitos): bool
    {
        // Confere se tem 14 números e se eles não são todos iguais
        if (!preg_match('/^\d{14}$/', $digitos) || preg_match('/^(\d)\1{13}$/', $digitos)) {
            return false;
        }

        $pesos1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $pesos2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

        $soma = 0;
        for ($i = 0; $i < 12; $i++) {
            $soma += (int) $digitos[$i] * $pesos1[$i];
        }
        $resto = $soma % 11;
        $d1 = $resto < 2 ? 0 : 11 - $resto;
        if ((int) $digitos[12] !== $d1) {
            return false;
        }

        $soma = 0;
        for ($i = 0; $i < 13; $i++) {
            $soma += (int) $digitos[$i] * $pesos2[$i];
        }
        $resto = $soma % 11;
        $d2 = $resto < 2 ? 0 : 11 - $resto;
        return (int) $digitos[13] === $d2;
    }
}