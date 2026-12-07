<?php
declare(strict_types=1);

/**
 * Cuida do envio e armazenamento das fotos dos produtos (JPG, JPEG, PNG e WebP).
 *
 * - Confere o formato pelo conteúdo do arquivo, não pelo nome ou tipo informado pelo navegador;
 * - Limita o tamanho e as dimensões da imagem conforme as configurações do sistema;
 * - Quando o GD está disponível, redimensiona a imagem para criar uma versão grande (800 px)
 *   e uma miniatura (160 px). Isso também remove os metadados do arquivo;
 * - Sem o GD, salva a imagem original depois da validação, sem fazer o redimensionamento;
 * - Gera um nome aleatório para o arquivo e define a extensão pelo formato identificado;
 * - Guarda as imagens na pasta da empresa, fora da área pública. O acesso é feito pelo
 *   ProdutoController, que confere a empresa antes de entregar o arquivo.
 *
 * No banco de dados fica salvo apenas o nome da imagem.
 */
class UploadImagem
{
    public const TIPOS = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    private const MIME_POR_EXTENSAO = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    private const LADO_GRANDE = 800;
    private const LADO_MINI   = 160;

    /** Confere se o formulário enviou algum arquivo. */
    public static function enviado(mixed $arquivo): bool
    {
        return is_array($arquivo) && ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    /** Verifica se o arquivo pode ser usado e retorna uma mensagem caso tenha algum problema. */
    public static function validar(array $arquivo): ?string
    {
        $limite = self::limiteBytes();
        $textoLimite = tamanho_arquivo($limite);
        $erro = $arquivo['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($erro === UPLOAD_ERR_INI_SIZE || $erro === UPLOAD_ERR_FORM_SIZE) {
            return "A imagem é maior que o limite permitido ($textoLimite).";
        }
        if ($erro !== UPLOAD_ERR_OK) {
            return 'Não foi possível receber a imagem. Tente novamente.';
        }
        if ((int) ($arquivo['size'] ?? 0) > $limite) {
            return "A imagem é maior que o limite permitido ($textoLimite).";
        }

        $tmp = (string) ($arquivo['tmp_name'] ?? '');
        if (!is_uploaded_file($tmp)) {
            return 'Arquivo de envio inválido.';
        }

        // Confere o formato pelo conteúdo do arquivo.
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!isset(self::TIPOS[$mime])) {
            return 'Formato não permitido. Envie uma imagem JPG, JPEG, PNG ou WebP.';
        }
        // Confere se o arquivo é uma imagem válida e se as dimensões estão dentro do limite.
        $info = @getimagesize($tmp);
        if ($info === false || !isset($info[0], $info[1])) {
            return 'O arquivo não é uma imagem válida.';
        }
        if (($info['mime'] ?? '') !== $mime) {
            return 'O conteúdo do arquivo não corresponde ao formato da imagem.';
        }

        $largura = (int) $info[0];
        $altura  = (int) $info[1];
        $maxLado = (int) Config::get('upload.imagem_max_lado', 5000);
        if ($largura < 1 || $altura < 1 || $largura > $maxLado || $altura > $maxLado) {
            return "A imagem é grande demais (máximo $maxLado x $maxLado pixels).";
        }
        if (self::gdPronto($mime) && !self::cabeNaMemoria($largura, $altura)) {
            return 'A imagem é grande demais para ser processada neste servidor. Reduza o tamanho e tente novamente.';
        }

        return null;
    }

    /**
     * Salva a imagem depois da validação e retorna o nome do arquivo.
     * Se ocorrer algum erro durante a gravação, apaga os arquivos criados.
     */
    public static function salvar(array $arquivo, int $empresaId): string
    {
        $tmp  = (string) $arquivo['tmp_name'];
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!isset(self::TIPOS[$mime])) {
            throw new RuntimeException('Tipo de imagem não permitido.');
        }
        $extensao = self::TIPOS[$mime];

        $pasta = self::pasta($empresaId);
        if (!is_dir($pasta) && !mkdir($pasta, 0755, true) && !is_dir($pasta)) {
            throw new RuntimeException('Não foi possível criar a pasta de imagens.');
        }

        $nome      = bin2hex(random_bytes(16)) . '.' . $extensao;
        $grande    = $pasta . '/' . $nome;
        $miniatura = $pasta . '/mini_' . $nome;

        try {
            if (self::gdPronto($mime)) {
                // Com GD, cria a imagem grande e a miniatura.
                $origem = match ($mime) {
                    'image/jpeg' => @imagecreatefromjpeg($tmp),
                    'image/png'  => @imagecreatefrompng($tmp),
                    default      => @imagecreatefromwebp($tmp),
                };
                if ($origem === false) {
                    throw new RuntimeException('Não foi possível ler a imagem enviada.');
                }
                if ($mime === 'image/jpeg') {
                    $origem = self::corrigirRotacao($origem, $tmp);
                }

                self::gravar(self::redimensionar($origem, self::LADO_GRANDE), $grande, $extensao);
                self::gravar(self::redimensionar($origem, self::LADO_MINI), $miniatura, $extensao);
            } else {
                // Sem GD, salva a imagem original e usa uma cópia como miniatura.
                if (!move_uploaded_file($tmp, $grande) || !copy($grande, $miniatura)) {
                    throw new RuntimeException('Não foi possível gravar a imagem.');
                }
            }
        } catch (Throwable $erro) {
            @unlink($grande);
            @unlink($miniatura);
            throw $erro;
        }

        return $nome;
    }

    /** Confere se o GD está disponível e suporta o formato da imagem. */
    public static function gdPronto(string $mime): bool
    {
        if (!extension_loaded('gd')) {
            return false;
        }

        return match ($mime) {
            'image/jpeg' => function_exists('imagecreatefromjpeg') && function_exists('imagejpeg'),
            'image/png'  => function_exists('imagecreatefrompng') && function_exists('imagepng'),
            'image/webp' => function_exists('imagecreatefromwebp') && function_exists('imagewebp'),
            default      => false,
        };
    }

    /** Apaga a imagem e a miniatura, se existirem. */
    public static function remover(int $empresaId, ?string $nome): void
    {
        foreach ([false, true] as $mini) {
            $caminho = $nome === null ? null : self::caminho($empresaId, $nome, $mini);
            if ($caminho !== null && is_file($caminho)) {
                @unlink($caminho);
            }
        }
    }

    /** Retorna o caminho do arquivo ou null se o nome não estiver no formato esperado. */
    public static function caminho(int $empresaId, string $nome, bool $mini): ?string
    {
        if ($empresaId <= 0 || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $nome)) {
            return null;
        }
        return self::pasta($empresaId) . '/' . ($mini ? 'mini_' : '') . $nome;
    }

    /** Retorna o tipo de imagem com base na extensão do arquivo. */
    public static function mimePorNome(string $nome): string
    {
        $extensao = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
        return self::MIME_POR_EXTENSAO[$extensao] ?? 'application/octet-stream';
    }

    private static function pasta(int $empresaId): string
    {
        return RAIZ . '/storage/produtos/' . $empresaId;
    }

    private static function limiteBytes(): int
    {
        return (int) Config::get('upload.imagem_max_bytes', 2097152);
    }

    /** Confere se a imagem pode ser processada sem ultrapassar a memória disponível. */
    private static function cabeNaMemoria(int $largura, int $altura): bool
    {
        $texto = trim((string) ini_get('memory_limit'));
        if ($texto === '' || $texto === '-1') {
            return true;
        }

        $numero = (float) $texto;
        $unidade = strtolower(substr($texto, -1));
        $limite = match ($unidade) {
            'g' => $numero * 1024 * 1024 * 1024,
            'm' => $numero * 1024 * 1024,
            'k' => $numero * 1024,
            default => $numero,
        };

        $necessario = $largura * $altura * 4 * 3;   // Considera a imagem original, a cópia e uma margem.
        return $necessario + memory_get_usage() < $limite;
    }

    /** Corrige a rotação de fotos de celular antes de remover os metadados. */
    private static function corrigirRotacao(GdImage $imagem, string $arquivo): GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $imagem;
        }

        $exif = @exif_read_data($arquivo);
        $graus = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if ($graus === 0) {
            return $imagem;
        }

        $girada = imagerotate($imagem, $graus, 0);
        return $girada !== false ? $girada : $imagem;
    }

    /** Redimensiona a imagem mantendo a proporção e sem aumentar seu tamanho. */
    private static function redimensionar(GdImage $origem, int $lado): GdImage
    {
        $largura = imagesx($origem);
        $altura  = imagesy($origem);
        $escala  = min(1.0, $lado / max($largura, $altura));
        $novaLargura = max(1, (int) round($largura * $escala));
        $novaAltura  = max(1, (int) round($altura * $escala));

        $destino = imagecreatetruecolor($novaLargura, $novaAltura);
        imagealphablending($destino, false);
        imagesavealpha($destino, true);
        imagefill($destino, 0, 0, imagecolorallocatealpha($destino, 0, 0, 0, 127));
        imagecopyresampled($destino, $origem, 0, 0, 0, 0, $novaLargura, $novaAltura, $largura, $altura);

        return $destino;
    }

    private static function gravar(GdImage $imagem, string $caminho, string $extensao): void
    {
        $ok = match ($extensao) {
            'jpg'   => imagejpeg($imagem, $caminho, 85),
            'png'   => imagepng($imagem, $caminho, 6),
            default => imagewebp($imagem, $caminho, 85),
        };
        if (!$ok) {
            throw new RuntimeException('Não foi possível gravar a imagem.');
        }
    }
}