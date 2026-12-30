<?php
declare(strict_types=1);

/** Sessão, login, limite de tentativas, CSRF e autorização. */

const SESSAO_INATIVA = 7200;      // 2 horas
const JANELA_TENTATIVAS = 900;    // 15 minutos
const MAX_POR_EMAIL = 5;
const MAX_POR_IP = 20;
const SENHA_MINIMA = 12;

function cabecalhosSeguranca(): void
{
    header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' blob: data:; font-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header_remove('X-Powered-By');
}

function iniciarSessao(): void
{
    ini_set('session.use_strict_mode', '1');
    session_name('fc_painel');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => caminhoBase(), 'secure' => !ambienteLocal(),
        'httponly' => true, 'samesite' => 'Strict',
    ]);
    session_start();
    if (time() - ($_SESSION['visto'] ?? time()) > SESSAO_INATIVA) {
        session_unset();
        session_regenerate_id(true);
    }
    $_SESSION['visto'] = time();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function campoCsrf(): string
{
    return '<input type="hidden" name="_csrf" value="' . e($_SESSION['csrf']) . '">';
}

function exigirCsrf(): void
{
    $enviado = $_POST['_csrf'] ?? '';
    if (!is_string($enviado) || !hash_equals($_SESSION['csrf'], $enviado)) {
        // Também acontece quando o envio passa do limite do servidor e o PHP descarta os campos.
        responder(419, mostrar('painel/mensagem', [
            'titulo' => 'O formulário expirou',
            'texto' => 'Nada foi salvo. Volte, recarregue a página e tente de novo. Se estava enviando uma foto, use um arquivo menor.',
        ]));
    }
}

/** Lê o usuário no banco a cada requisição: desativar ou trocar a senha encerra as sessões abertas. */
function usuarioAtual(): ?array
{
    static $u = false;
    if ($u !== false) {
        return $u;
    }
    $u = null;
    if (!empty($_SESSION['usuario_id'])) {
        $r = consultar('SELECT * FROM usuarios WHERE id = ? AND ativo = 1', [$_SESSION['usuario_id']])[0] ?? null;
        if ($r && hash_equals($_SESSION['selo'] ?? '', hash('sha256', $r['senha_hash']))) {
            $u = $r;
        }
    }
    return $u;
}

function exigirLogin(): array
{
    return usuarioAtual() ?? redirecionar('painel/entrar');
}

function exigirAdmin(): array
{
    $u = exigirLogin();
    if ($u['papel'] !== 'admin') {
        responder(403, mostrar('painel/mensagem', ['titulo' => 'Acesso restrito', 'texto' => 'Só um administrador pode fazer isso.']));
    }
    return $u;
}

/** Devolve null se entrou, ou a mensagem de erro. */
function entrar(string $email, string $senha): ?string
{
    $agora = time();
    executar('DELETE FROM tentativas_login WHERE criado_em < ?', [$agora - JANELA_TENTATIVAS]);
    $chaves = [
        hash('sha256', 'email:' . mb_strtolower($email)) => MAX_POR_EMAIL,
        hash('sha256', 'ip:' . ($_SERVER['REMOTE_ADDR'] ?? '')) => MAX_POR_IP,
    ];
    foreach ($chaves as $chave => $max) {
        if ((int) consultar('SELECT COUNT(*) n FROM tentativas_login WHERE chave = ?', [$chave])[0]['n'] >= $max) {
            return 'Muitas tentativas. Espere 15 minutos e tente de novo.';
        }
    }
    $u = consultar('SELECT * FROM usuarios WHERE email = ? AND ativo = 1', [$email])[0] ?? null;
    // Sem usuário, compara com um hash qualquer para o tempo de resposta não revelar quais e-mails existem.
    $hash = $u['senha_hash'] ?? password_hash('sem-usuario', PASSWORD_DEFAULT);
    $ok = password_verify($senha, $hash);
    if (!$u || !$ok) {
        foreach (array_keys($chaves) as $chave) {
            executar('INSERT INTO tentativas_login (chave, criado_em) VALUES (?, ?)', [$chave, $agora]);
        }
        return 'E-mail ou senha incorretos.';
    }
    if (password_needs_rehash($u['senha_hash'], PASSWORD_DEFAULT)) {
        $u['senha_hash'] = password_hash($senha, PASSWORD_DEFAULT);
        executar('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [$u['senha_hash'], $u['id']]);
    }
    executar('DELETE FROM tentativas_login WHERE chave = ?', [array_key_first($chaves)]);
    abrirSessaoDe($u);
    return null;
}

function abrirSessaoDe(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = $u['id'];
    $_SESSION['selo'] = hash('sha256', $u['senha_hash']);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function validarSenhaNova(string $senha): ?string
{
    if (mb_strlen($senha) < SENHA_MINIMA) {
        return 'Use uma senha com pelo menos ' . SENHA_MINIMA . ' caracteres.';
    }
    return strlen($senha) > 72 ? 'Use uma senha com até 72 caracteres.' : null;
}

/** Cria um acesso. Devolve null se criou, ou a mensagem de erro. */
function criarUsuario(string $nome, string $email, string $senha, string $papel): ?string
{
    if (trim($nome) === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Informe um nome e um e-mail válido.';
    }
    if ($erro = validarSenhaNova($senha)) {
        return $erro;
    }
    if (consultar('SELECT 1 FROM usuarios WHERE email = ?', [$email])) {
        return 'Já existe um acesso com esse e-mail.';
    }
    executar('INSERT INTO usuarios (nome, email, senha_hash, papel) VALUES (?,?,?,?)',
        [trim($nome), $email, password_hash($senha, PASSWORD_DEFAULT), $papel]);
    return null;
}

/** A instalação pelo navegador só existe sem nenhum usuário e com CHAVE_INSTALACAO definida. */
function instalacaoLiberada(): bool
{
    return strlen(env('CHAVE_INSTALACAO')) >= 32 && !consultar('SELECT 1 FROM usuarios LIMIT 1');
}

function auditar(string $acao, string $entidade, ?int $id = null): void
{
    executar('INSERT INTO auditoria (usuario_id, acao, entidade, registro_id) VALUES (?,?,?,?)', [usuarioAtual()['id'] ?? null, $acao, $entidade, $id]);
}
