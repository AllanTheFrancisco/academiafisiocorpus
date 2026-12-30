<?php
declare(strict_types=1);

/** Inicialização: ambiente, banco, migrações e funções de apoio. */

const RAIZ = __DIR__ . '/..';
date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

function env(string $chave, string $padrao = ''): string
{
    static $arquivo = null;
    if ($arquivo === null) {
        $arquivo = [];
        foreach (is_file(RAIZ . '/.env') ? file(RAIZ . '/.env', FILE_IGNORE_NEW_LINES) : [] as $linha) {
            if (preg_match('/^\s*([A-Z_]+)\s*=\s*(.*?)\s*$/', $linha, $m)) {
                $arquivo[$m[1]] = trim($m[2], "\"'");
            }
        }
    }
    $doSistema = getenv($chave);
    $valor = $doSistema !== false ? $doSistema : ($arquivo[$chave] ?? '');
    return $valor !== '' ? $valor : $padrao;
}

/** Portal do aluno e painel. Desligado, o site é só vitrine e /painel responde 404. */
function loginAtivo(): bool
{
    return env('SITE_LOGIN', 'nao') === 'sim';
}

function ambienteLocal(): bool
{
    return env('APP_AMBIENTE', 'producao') === 'local';
}

error_reporting(E_ALL);
ini_set('display_errors', ambienteLocal() || PHP_SAPI === 'cli' ? '1' : '0');
ini_set('log_errors', '1');
if (PHP_SAPI !== 'cli') {
    ini_set('error_log', RAIZ . '/storage/erros.log');
}

function banco(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $caminho = env('BANCO_CAMINHO', RAIZ . '/storage/site.sqlite');
    $pdo = new PDO('sqlite:' . $caminho, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA foreign_keys = ON');
    migrar($pdo);
    return $pdo;
}

/** Aplica as migrações pendentes e, no banco novo, a carga inicial. Tudo ou nada. */
function migrar(PDO $pdo): array
{
    $arquivos = glob(RAIZ . '/database/migrations/*.sql');
    sort($arquivos);
    $versao = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($versao >= count($arquivos)) {
        return [];
    }
    $aplicadas = [];
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        // Lê de novo já com a trava: outra requisição pode ter migrado primeiro.
        $versao = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
        foreach (array_slice($arquivos, $versao, null, true) as $i => $arquivo) {
            $pdo->exec(file_get_contents($arquivo));
            $pdo->exec('PRAGMA user_version = ' . ($i + 1));
            $aplicadas[] = basename($arquivo);
        }
        if ($versao === 0) {
            carregarDadosIniciais($pdo);
        }
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        throw $e;
    }
    return $aplicadas;
}

function carregarDadosIniciais(PDO $pdo): void
{
    require_once __DIR__ . '/imagens.php';
    $d = require RAIZ . '/database/carga_inicial.php';
    $ins = fn(string $sql, array $v) => $pdo->prepare($sql)->execute($v);
    foreach ($d['configuracoes'] as $k => $v) {
        $ins('INSERT INTO configuracoes (chave, valor) VALUES (?, ?)', [$k, $v]);
    }
    foreach ($d['horarios'] as $h) {
        $ins('INSERT INTO horarios (dia, abre, fecha) VALUES (?, ?, ?)', $h);
    }
    foreach ($d['imagens'] as $i => [$arq, $alt, $leg, $origem, $uso]) {
        $g = gravarImagem(RAIZ . '/database/imagens-iniciais/' . $arq);
        $ins('INSERT INTO imagens (arquivo, largura, altura, alt, legenda, origem, uso, ordem, publicado) VALUES (?,?,?,?,?,?,?,?,1)',
            [$g['arquivo'], $g['largura'], $g['altura'], $alt, $leg, $origem, $uso, $i + 1]);
    }
    foreach ($d['modalidades'] as $i => [$nome, $chamada, $desc, $pub]) {
        $ins('INSERT INTO modalidades (nome, chamada, descricao, ordem, publicado) VALUES (?,?,?,?,?)', [$nome, $chamada, $desc, $i + 1, $pub]);
    }
    foreach ($d['comodidades'] as $i => $nome) {
        $ins('INSERT INTO comodidades (nome, ordem, publicado) VALUES (?,?,1)', [$nome, $i + 1]);
    }
    foreach ($d['perguntas'] as $i => $item) {
        [$p, $r] = $item;
        $ins('INSERT INTO perguntas (pergunta, resposta, ordem, publicado) VALUES (?,?,?,?)', [$p, $r, $i + 1, $item[2] ?? 1]);
    }
}

/** Consulta parametrizada. */
function consultar(string $sql, array $valores = []): array
{
    $q = banco()->prepare($sql);
    $q->execute($valores);
    return $q->fetchAll();
}

function executar(string $sql, array $valores = []): int
{
    $q = banco()->prepare($sql);
    $q->execute($valores);
    return $q->rowCount();
}

function configuracoes(): array
{
    return array_column(consultar('SELECT chave, valor FROM configuracoes'), 'valor', 'chave');
}

function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Caminho base, para o site funcionar também dentro de uma subpasta. */
function caminhoBase(): string
{
    if (defined('EXPORTANDO')) {
        return '';
    }
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = preg_replace('~/public$~', '', rtrim($dir, '/'));
    return $dir . '/';
}

function url(string $caminho = ''): string
{
    return caminhoBase() . ltrim($caminho, '/');
}

/** Arquivo estático com versão, para o cache do navegador renovar quando ele muda. */
function recurso(string $caminho): string
{
    if (defined('EXPORTANDO')) {
        return 'assets/' . $caminho;
    }
    return url('assets/' . $caminho) . '?v=' . substr(md5((string) @filemtime(RAIZ . '/public/assets/' . $caminho)), 0, 8);
}

function telefoneLegivel(string $n): string
{
    return preg_replace('/^(\d{2})(\d{4,5})(\d{4})$/', '($1) $2-$3', $n);
}

function linkWhatsapp(string $numero, string $mensagem): string
{
    return 'https://wa.me/55' . $numero . '?text=' . rawurlencode($mensagem);
}

function responder(int $codigo, string $html): never
{
    http_response_code($codigo);
    echo $html;
    exit;
}

function redirecionar(string $caminho): never
{
    header('Location: ' . url($caminho), true, 303);
    exit;
}

function mostrar(string $view, array $dados = []): string
{
    extract($dados, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/views/' . $view . '.php';
    return ob_get_clean();
}
