<?php
declare(strict_types=1);

const IMAGEM_MAX_BYTES = 8 * 1024 * 1024;
const IMAGEM_MAX_PIXELS = 40_000_000;
const IMAGEM_LARGURAS = ['' => 1600, '-p' => 640];

class ErroImagem extends RuntimeException {}

/**
 * Confere o conteúdo real do arquivo (não a extensão), refaz a imagem em WebP
 * e salva com nome aleatório. Refazer elimina metadados, como a localização da foto,
 * e qualquer código escondido no arquivo original.
 */
function gravarImagem(string $origem): array
{
    if (!is_file($origem) || filesize($origem) > IMAGEM_MAX_BYTES) {
        throw new ErroImagem('A imagem precisa ter até 8 MB.');
    }
    $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($origem);
    $ler = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'][$tipo] ?? null;
    $medidas = @getimagesize($origem);
    if (!$ler || !$medidas) {
        throw new ErroImagem('Envie uma foto em JPG, PNG ou WebP.');
    }
    if ($medidas[0] * $medidas[1] > IMAGEM_MAX_PIXELS) {
        throw new ErroImagem('A imagem é grande demais. Reduza para até 40 megapixels.');
    }
    ini_set('memory_limit', '384M');
    $img = @$ler($origem);
    if (!$img) {
        throw new ErroImagem('Não foi possível ler a imagem. Ela pode estar corrompida.');
    }
    if ($tipo === 'image/jpeg' && function_exists('exif_read_data')) {
        $giro = [3 => 180, 6 => 270, 8 => 90][(@exif_read_data($origem) ?: [])['Orientation'] ?? 0] ?? 0;
        $img = $giro ? imagerotate($img, $giro, 0) : $img;
    }
    imagepalettetotruecolor($img);
    imagesavealpha($img, true);

    $base = bin2hex(random_bytes(12));
    $larg = imagesx($img);
    $saida = [];
    foreach (IMAGEM_LARGURAS as $sufixo => $max) {
        $r = $larg > $max ? imagescale($img, $max, -1, IMG_BICUBIC) : $img;
        if (!imagewebp($r, RAIZ . "/public/uploads/$base$sufixo.webp", 84)) {
            throw new ErroImagem('Não foi possível salvar a imagem. Verifique a permissão da pasta public/uploads.');
        }
        $saida[$sufixo] = [imagesx($r), imagesy($r)];
    }
    return ['arquivo' => $base, 'largura' => $saida[''][0], 'altura' => $saida[''][1]];
}

function apagarImagem(string $base): void
{
    if (preg_match('/^[a-f0-9]{24}$/', $base)) {
        foreach (array_keys(IMAGEM_LARGURAS) as $s) {
            @unlink(RAIZ . "/public/uploads/$base$s.webp");
        }
    }
}

function tagImagem(array $img, string $sizes, bool $prioritaria = false): string
{
    $grande = url("uploads/{$img['arquivo']}.webp");
    $srcset = $img['largura'] > 640 ? ' srcset="' . e(url("uploads/{$img['arquivo']}-p.webp")) . ' 640w, ' . e($grande) . " {$img['largura']}w\" sizes=\"" . e($sizes) . '"' : '';
    return '<img src="' . e($grande) . '"' . $srcset . ' width="' . (int) $img['largura'] . '" height="' . (int) $img['altura'] . '" alt="' . e($img['alt']) . '"'
        . ($prioritaria ? ' fetchpriority="high"' : ' loading="lazy" decoding="async"') . '>';
}
