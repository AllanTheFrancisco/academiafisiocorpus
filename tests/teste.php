<?php
/*
 * Uso: php tests/teste.php
 * Sobe o site com um banco temporário e testa pelo HTTP, como um visitante ou invasor faria.
 * Não toca no banco real. Precisa da extensão curl.
 */
if (PHP_SAPI !== 'cli') { exit; }
$porta = 8199;
$base = "http://127.0.0.1:$porta/";
$db = sys_get_temp_dir() . '/fisio-teste-' . bin2hex(random_bytes(4)) . '.sqlite';
$chave = bin2hex(random_bytes(32));
$amb = ['BANCO_CAMINHO' => $db, 'APP_AMBIENTE' => 'local', 'SITE_LOGIN' => 'sim', 'APP_URL' => 'http://exemplo.test', 'CHAVE_INSTALACAO' => $chave] + getenv();
$raiz = dirname(__DIR__);
$srv = proc_open([PHP_BINARY, '-d', 'upload_max_filesize=10M', '-d', 'post_max_size=12M', '-S', "127.0.0.1:$porta", '-t', "$raiz/public", "$raiz/public/index.php"], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, $raiz, $amb);
usleep(800000);
$falhas = 0; $total = 0;
function ok(string $nome, bool $c): void { global $falhas, $total; $total++; if (!$c) { $falhas++; } echo ($c ? '  ok    ' : '  FALHA ') . $nome . "\n"; }

class Navegador {
    private CurlHandle $c; public int $codigo = 0; public string $destino = ''; public string $corpo = ''; public string $cab = '';
    function __construct() { $this->c = curl_init(); curl_setopt_array($this->c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_HEADER => true, CURLOPT_PROXY => '']); }
    function ir(string $p, ?array $post = null, ?string $met = null): self {
        global $base;
        curl_setopt_array($this->c, [CURLOPT_URL => $base . $p, CURLOPT_HTTPGET => true, CURLOPT_CUSTOMREQUEST => $met]);
        if ($post !== null) { curl_setopt_array($this->c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $post]); }
        $r = curl_exec($this->c); $n = curl_getinfo($this->c, CURLINFO_HEADER_SIZE);
        $this->cab = substr($r, 0, $n); $this->corpo = substr($r, $n);
        $this->codigo = curl_getinfo($this->c, CURLINFO_RESPONSE_CODE);
        $this->destino = preg_match('/^Location: (.*)\r$/mi', $this->cab, $m) ? $m[1] : '';
        return $this;
    }
    function csrf(string $p): string { preg_match('/name="_csrf" value="(\w+)"/', $this->ir($p)->corpo, $m); return $m[1] ?? ''; }
    function enviar(string $p, array $d): self { return $this->ir($p, ['_csrf' => $this->csrf($p)] + $d); }
}

try {
    $v = new Navegador();
    echo "Site público\n";
    $v->ir('');
    ok('página inicial abre', $v->codigo === 200 && str_contains($v->corpo, 'Moacyr Schiavo'));
    ok('rascunho da carga inicial não aparece', !str_contains($v->corpo, 'Fisiculturismo'));
    ok('valor do Wellhub não aparece', !str_contains($v->corpo, 'R$'));
    ok('dados internos não aparecem', !str_contains($v->corpo, 'baixa resolução'));
    ok('CSP e nosniff presentes', stripos($v->cab, 'content-security-policy') && stripos($v->cab, 'nosniff'));
    ok('404 responde 404', $v->ir('nao-existe')->codigo === 404);
    foreach (['.env', '../.env', 'storage/site.sqlite', 'app/base.php', '.user.ini', '.htaccess', 'uploads/.htaccess'] as $p) {
        $v->ir($p); ok("não entrega $p", $v->codigo === 404);
    }

    echo "Primeiro acesso\n";
    $senha = 'teste-' . bin2hex(random_bytes(8));
    $d = ['nome' => 'Teste', 'email' => 'admin@exemplo.test', 'senha' => $senha];
    ok('instalação recusa chave errada', $v->enviar('painel/instalar', $d + ['chave' => 'errada'])->codigo === 422);
    ok('instalação recusa senha curta', $v->enviar('painel/instalar', ['senha' => 'curta', 'chave' => $chave] + $d)->codigo === 422);
    ok('instalação cria o admin', $v->enviar('painel/instalar', $d + ['chave' => $chave])->codigo === 303);
    ok('instalação fecha depois do primeiro acesso', str_ends_with($v->ir('painel/instalar')->destino, 'painel/entrar'));

    echo "Proteção sem login\n";
    $x = new Navegador();
    foreach (['painel', 'painel/planos', 'painel/planos/novo', 'painel/contato', 'painel/senha', 'painel/perguntas/1', 'painel/perguntas/1/excluir'] as $p) {
        ok("GET $p manda para o login", $x->ir($p)->codigo === 303 && str_ends_with($x->destino, 'painel/entrar'));
    }
    $tok = $x->csrf('painel/entrar');
    foreach (['painel/planos/novo' => ['nome' => 'Invasor'], 'painel/perguntas/1/excluir' => [], 'painel/contato' => ['whatsapp' => '14000000000']] as $p => $dados) {
        ok("POST $p é recusado", str_ends_with($x->ir($p, ['_csrf' => $tok] + $dados)->destino, 'painel/entrar'));
    }
    $pdo = new PDO("sqlite:$db");
    $n = fn(string $sql) => (int) $pdo->query($sql)->fetchColumn();
    ok('nada foi gravado', $n('SELECT COUNT(*) FROM planos') === 0 && $n('SELECT COUNT(*) FROM perguntas') === 6);

    echo "Login\n";
    ok('senha errada não entra', $v->enviar('painel/entrar', ['email' => $d['email'], 'senha' => 'x'])->codigo === 422);
    ok('injeção de SQL não entra', $v->enviar('painel/entrar', ['email' => "' OR 1=1 --", 'senha' => 'x'])->codigo === 422);
    ok('sem CSRF não entra', $v->ir('painel/entrar', ['email' => $d['email'], 'senha' => $senha])->codigo === 419);
    ok('senha certa entra', str_ends_with($v->enviar('painel/entrar', ['email' => $d['email'], 'senha' => $senha])->destino, '/painel'));
    ok('cookie HttpOnly e SameSite=Strict', (bool) preg_match('/Set-Cookie:.*HttpOnly; SameSite=Strict/i', $v->cab));

    echo "Conteúdo\n";
    ok('POST sem CSRF não grava', $v->ir('painel/planos/novo', ['nome' => 'Sem token'])->codigo === 419 && $n('SELECT COUNT(*) FROM planos') === 0);
    ok('preço inválido é recusado', $v->enviar('painel/planos/novo', ['nome' => 'P', 'preco_centavos' => 'dez', 'publicado' => '1'])->codigo === 422);
    $v->enviar('painel/planos/novo', ['nome' => 'Plano <b>Teste</b>', 'preco_centavos' => '1.299,90', 'periodicidade' => 'por ano', 'beneficios' => "Um\n\nDois", 'modalidades[0]' => '1', 'publicado' => '0']);
    ok('rascunho grava com relações', $n('SELECT preco_centavos FROM planos WHERE id = 1') === 129990 && $n('SELECT COUNT(*) FROM plano_beneficios') === 2 && $n('SELECT COUNT(*) FROM plano_modalidade') === 1);
    ok('rascunho não aparece no site', !str_contains($v->ir('')->corpo, '1.299,90'));
    $v->enviar('painel/planos/1', ['nome' => 'Plano <b>Teste</b>', 'preco_centavos' => '1.299,90', 'periodicidade' => 'por ano', 'beneficios' => "Um\nDois\nTrês", 'publicado' => '1']);
    ok('publicado aparece, com HTML neutralizado', str_contains($v->ir('')->corpo, 'R$ 1.299,90') && str_contains($v->corpo, 'Plano &lt;b&gt;Teste') && !str_contains($v->corpo, '<b>Teste'));
    ok('modalidade incompleta não publica', $v->enviar('painel/modalidades/3', ['nome' => 'Fisiculturismo', 'publicado' => '1'])->codigo === 422);

    echo "Imagens\n";
    $tmp = tempnam(sys_get_temp_dir(), 'img');
    file_put_contents($tmp, '<?php echo "oi"; ?>');
    $img = ['alt' => 'Foto', 'uso' => 'galeria', 'publicado' => '0'];
    ok('PHP disfarçado de JPG é recusado', $v->enviar('painel/imagens/novo', $img + ['arquivo' => new CURLFile($tmp, 'image/jpeg', 'foto.jpg')])->codigo === 422);
    file_put_contents($tmp, '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>');
    ok('SVG é recusado', $v->enviar('painel/imagens/novo', $img + ['arquivo' => new CURLFile($tmp, 'image/png', 'foto.png')])->codigo === 422);
    $g = imagecreatetruecolor(2400, 1200); imagejpeg($g, $tmp);
    file_put_contents($tmp, '<?php echo "escondido"; ?>', FILE_APPEND);
    $v->enviar('painel/imagens/novo', $img + ['arquivo' => new CURLFile($tmp, 'image/jpeg', '../../x.php')]);
    $a = $pdo->query('SELECT * FROM imagens WHERE id = 3')->fetch(PDO::FETCH_ASSOC);
    $f = "$raiz/public/uploads/{$a['arquivo']}.webp";
    ok('foto grande vira WebP de 1600 px', (int) $a['largura'] === 1600 && mime_content_type($f) === 'image/webp');
    ok('código escondido na foto some', !str_contains(file_get_contents($f), 'escondido'));
    $v->enviar('painel/imagens/3/excluir', []);
    ok('excluir remove o registro e o arquivo', $n('SELECT COUNT(*) FROM imagens') === 2 && !is_file($f));
    unlink($tmp);

    echo "Contato e horários\n";
    $v->ir('painel/contato');
    $form = [];
    $dom = new DOMDocument(); @$dom->loadHTML('<?xml encoding="utf-8"?>' . $v->corpo);
    foreach (['input', 'textarea'] as $tag) { foreach ($dom->getElementsByTagName($tag) as $el) { if ($el->getAttribute('name')) { $form[$el->getAttribute('name')] = $tag === 'input' ? $el->getAttribute('value') : $el->textContent; } } }
    ok('link inseguro é recusado', $v->ir('painel/contato', ['instagram' => 'javascript:alert(1)'] + $form)->codigo === 422);
    ok('fechamento antes da abertura é recusado', $v->ir('painel/contato', ['h[1][0][f]' => '05:00'] + $form)->codigo === 422);
    ok('salva horário partido e telefone', $v->ir('painel/contato', ['h[6][0][a]' => '08:00', 'h[6][1][a]' => '14:00', 'h[6][1][f]' => '17:30', 'whatsapp' => '+55 (14) 99999-0000', 'aviso' => 'Fechado no dia 1º'] + $form)->codigo === 303);
    $v->ir('');
    ok('site mostra os dados novos', str_contains($v->corpo, '8h às 12h e 14h às 17h30') && str_contains($v->corpo, 'wa.me/5514999990000') && str_contains($v->corpo, 'Fechado no dia 1º'));

    echo "Papéis e sessões\n";
    $pdo->prepare("INSERT INTO usuarios (nome,email,senha_hash,papel) VALUES ('Ed','ed@exemplo.test',?,'editor')")->execute([password_hash($senha, PASSWORD_DEFAULT)]);
    $e = new Navegador();
    $e->enviar('painel/entrar', ['email' => 'ed@exemplo.test', 'senha' => $senha]);
    ok('editor edita conteúdo', $e->ir('painel/planos')->codigo === 200);
    ok('editor não muda contato', $e->ir('painel/contato')->codigo === 403);
    $t = $e->csrf('painel/planos/novo');
    ok('editor não exclui', $e->ir('painel/planos/1/excluir', ['_csrf' => $t])->codigo === 403 && $n('SELECT COUNT(*) FROM planos') === 1);
    $pdo->exec("UPDATE usuarios SET ativo = 0 WHERE email = 'ed@exemplo.test'");
    ok('desativar derruba a sessão aberta', $e->ir('painel/planos')->codigo === 303);
    $nova = $senha . '-nova';
    ok('troca de senha funciona', $v->enviar('painel/senha', ['atual' => $senha, 'nova' => $nova, 'repete' => $nova])->codigo === 303 && $v->ir('painel')->codigo === 200);
    $v->ir('painel/sair', ['_csrf' => $v->csrf('painel')]);
    ok('sair encerra a sessão', $v->ir('painel')->codigo === 303);
    $b = new Navegador();
    for ($i = 0; $i < 5; $i++) { $b->enviar('painel/entrar', ['email' => $d['email'], 'senha' => 'errada']); }
    ok('sexta tentativa é bloqueada mesmo com a senha certa', str_contains($b->enviar('painel/entrar', ['email' => $d['email'], 'senha' => $nova])->corpo, 'Muitas tentativas'));
} finally {
    proc_terminate($srv);
    if (is_file($db)) {
        foreach ((new PDO("sqlite:$db"))->query('SELECT arquivo FROM imagens')->fetchAll(PDO::FETCH_COLUMN) as $a) { array_map('unlink', glob("$raiz/public/uploads/$a*.webp")); }
        array_map('unlink', glob("$db*"));
    }
}
echo "\n" . ($total - $falhas) . " de $total testes passaram.\n";
exit($falhas ? 1 : 0);
