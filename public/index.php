<?php
declare(strict_types=1);

// Servidor embutido do PHP: entrega arquivos estáticos que existem de verdade.
if (PHP_SAPI === 'cli-server') {
    $arquivo = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($arquivo) && !str_ends_with($arquivo, '.php') && !str_contains($arquivo, '/.')) {
        return false;
    }
    $_SERVER['SCRIPT_NAME'] = '/index.php';
}

require __DIR__ . '/../app/base.php';
require __DIR__ . '/../app/seguranca.php';
require __DIR__ . '/../app/imagens.php';
require __DIR__ . '/../app/site.php';

cabecalhosSeguranca();

try {
    $caminho = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if (caminhoBase() !== '/' && str_starts_with($caminho, caminhoBase())) {
        $caminho = substr($caminho, strlen(caminhoBase()));
    }
    $caminho = trim($caminho, '/');
    $metodo = $_SERVER['REQUEST_METHOD'];

    if (loginAtivo() && ($caminho === 'painel' || str_starts_with($caminho, 'painel/'))) {
        require __DIR__ . '/../app/painel.php';
        atenderPainel($metodo, array_slice(explode('/', $caminho), 1));
    }
    if (!in_array($metodo, ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD');
        responder(405, 'Método não permitido.');
    }
    if ($caminho === '') {
        header('Cache-Control: no-cache');
        responder(200, mostrar('site', dadosDoSite()));
    }
    if ($caminho === 'robots.txt') {
        header('Content-Type: text/plain; charset=utf-8');
        responder(200, "User-agent: *\nDisallow: " . url('painel') . "\nSitemap: " . env('APP_URL') . "/sitemap.xml\n");
    }
    if ($caminho === 'sitemap.xml') {
        header('Content-Type: application/xml; charset=utf-8');
        responder(200, '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>' . e(env('APP_URL')) . '/</loc></url></urlset>');
    }
    responder(404, mostrar('erro', ['titulo' => 'Página não encontrada', 'texto' => 'O endereço pode ter mudado. A página inicial tem tudo sobre a academia.']));
} catch (Throwable $erro) {
    error_log((string) $erro);
    if (ambienteLocal()) {
        throw $erro;
    }
    responder(500, mostrar('erro', ['titulo' => 'O site está com um problema', 'texto' => 'Tente de novo em alguns minutos.']));
}
