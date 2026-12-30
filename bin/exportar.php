<?php
// Gera uma cópia estática do site em previa/, para mostrar a alguém sem subir o servidor.
if (PHP_SAPI !== 'cli') { exit; }
const EXPORTANDO = true;
require __DIR__ . '/../app/base.php';
require __DIR__ . '/../app/imagens.php';
require __DIR__ . '/../app/site.php';
$dest = RAIZ . '/previa';
foreach (['', '/assets', '/assets/fonts', '/uploads'] as $d) { @mkdir($dest . $d, 0755, true); }
foreach (glob("$dest/{uploads,assets/fonts}/*", GLOB_BRACE) as $f) { unlink($f); }
$html = mostrar('site', dadosDoSite());
file_put_contents("$dest/index.html", $html);
foreach (['site.css', 'site.js', 'logo.png', 'icone-32.png', 'icone-180.png'] as $f) { copy(RAIZ . "/public/assets/$f", "$dest/assets/$f"); }
foreach (glob(RAIZ . '/public/assets/fonts/*.woff2') as $f) { copy($f, "$dest/assets/fonts/" . basename($f)); }
foreach (glob(RAIZ . '/public/uploads/*.webp') as $f) { if (str_contains($html, basename($f))) { copy($f, "$dest/uploads/" . basename($f)); } }
echo "Pronto: previa/index.html\n";
