<?php
declare(strict_types=1);

/**
 * Funções auxiliares usadas nas páginas e nos controllers.
 */

/** Prepara um texto para ser exibido no HTML com segurança. */
function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Monta o endereço de uma rota. Ex.: url('produtos/editar', ['id' => 3]). */
function url(string $rota = 'dashboard/index', array $parametros = []): string
{
    $endereco = 'index.php?rota=' . $rota;
    if ($parametros !== []) {
        $endereco .= '&' . http_build_query($parametros, '', '&');   // Define o separador dos parâmetros.
    }
    return $endereco;
}

/** Cria o campo escondido com o token de segurança do formulário. */
function csrf_campo(): string
{
    return '<input type="hidden" name="' . Csrf::CAMPO . '" value="' . e(Csrf::token()) . '">';
}

/** Formata um valor como moeda brasileira: R$ 1.234,56 */
function moeda(string|int|float|null $valor): string
{
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
}

/** Converte a data do banco para o formato brasileiro. */
function data_br(?string $data, bool $comHora = true): string
{
    if ($data === null || $data === '') {
        return '—';
    }

    $momento = strtotime($data);
    if ($momento === false) {
        return '—';
    }
    return date($comHora ? 'd/m/Y H:i' : 'd/m/Y', $momento);
}

/** Retorna o desenho SVG do ícone usado no menu ou nos botões. */
function icone(string $nome): string
{
    static $desenhos = [
        'painel'     => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'categorias' => '<path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><circle cx="7" cy="7" r="1.2"/>',
        'produtos'   => '<path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/>',
        'estoque'    => '<path d="M7 7h13"/><path d="M16 3l4 4-4 4"/><path d="M17 17H4"/><path d="M8 13l-4 4 4 4"/>',
        'vendas'     => '<circle cx="9" cy="20" r="1.3"/><circle cx="18" cy="20" r="1.3"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',
        'documentos' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h5"/>',
        'usuarios'   => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'empresa'    => '<path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-4h6v4"/><path d="M9 10h.01"/><path d="M15 10h.01"/><path d="M9 13h.01"/><path d="M15 13h.01"/>',
        'menu'       => '<path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/>',
    ];

    return '<svg class="icone" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" '
        . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . ($desenhos[$nome] ?? '')
        . '</svg>';
}

/** Prepara o texto para uma busca LIKE, tratando os caracteres % e _. */
function like_seguro(string $texto): string
{
    return '%' . addcslashes($texto, '%_\\') . '%';
}

/** Mostra a mensagem de erro de um campo, caso exista. */
function erro_campo(array $erros, string $campo): string
{
    return isset($erros[$campo]) ? '<span class="campo-erro">' . e($erros[$campo]) . '</span>' : '';
}

/** Retorna a classe CSS do campo, destacando quando houver erro. */
function classe_campo(array $erros, string $campo): string
{
    return isset($erros[$campo]) ? 'campo campo-invalido' : 'campo';
}

/** Marca a opção como selecionada quando os valores forem iguais. */
function selecionado(mixed $atual, mixed $valor): string
{
    return (string) $atual === (string) $valor ? ' selected' : '';
}

/** Mostra o tamanho do arquivo em KB ou MB. */
function tamanho_arquivo(int|string $bytes): string
{
    $bytes = (int) $bytes;
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    }
    return number_format(max(1, (int) round($bytes / 1024)), 0, ',', '.') . ' KB';
}

/** Formata um CNPJ com pontos, barra e hífen. */
function formatar_cnpj(?string $cnpj): string
{
    if ($cnpj === null || !preg_match('/^\d{14}$/', $cnpj)) {
        return (string) $cnpj;
    }
    return substr($cnpj, 0, 2) . '.' . substr($cnpj, 2, 3) . '.' . substr($cnpj, 5, 3)
        . '/' . substr($cnpj, 8, 4) . '-' . substr($cnpj, 12, 2);
}

/**
 * Retorna o endereço da foto do produto ou a imagem padrão, caso não tenha foto.
 * $tamanho pode ser 'mini' ou 'grande', dependendo de onde a imagem será exibida.
 * O parâmetro "v" ajuda a atualizar a imagem quando ela é trocada.
 */
function imagem_produto(int $produtoId, ?string $imagem, string $tamanho = 'mini'): string
{
    if ($imagem === null || $imagem === '') {
        return 'img/produto-padrao.svg';
    }
    return url('produtos/imagem', ['id' => $produtoId, 't' => $tamanho === 'grande' ? 'grande' : 'mini', 'v' => substr($imagem, 0, 8)]);
}

/** Converte os dados para JSON para usar em um atributo HTML. */
function json_atributo(array $dados): string
{
    return e(json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
}