<?php
// Uso: php bin/criar-acesso.php [admin|editor]    A senha é digitada sem aparecer na tela.
if (PHP_SAPI !== 'cli') { exit; }
require __DIR__ . '/../app/base.php';
require __DIR__ . '/../app/seguranca.php';

$papel = $argv[1] ?? 'admin';
if (!in_array($papel, ['admin', 'editor'], true)) {
    fwrite(STDERR, "Use: php bin/criar-acesso.php [admin|editor]\n");
    exit(1);
}
$ler = function (string $rotulo, bool $oculto = false): string {
    echo $rotulo;
    $tty = $oculto && DIRECTORY_SEPARATOR === '/' && stream_isatty(STDIN);
    if ($tty) { shell_exec('stty -echo'); }
    $v = rtrim((string) fgets(STDIN), "\r\n");
    if ($tty) { shell_exec('stty echo'); echo "\n"; }
    return $v;
};
$nome = $ler('Nome: ');
$email = $ler('E-mail: ');
$senha = $ler('Senha (12 caracteres ou mais): ', true);
if ($senha !== $ler('Repita a senha: ', true)) {
    fwrite(STDERR, "As senhas são diferentes. Nada foi criado.\n");
    exit(1);
}
if ($erro = criarUsuario($nome, $email, $senha, $papel)) {
    fwrite(STDERR, $erro . "\n");
    exit(1);
}
echo "Acesso criado ($papel). Entre em /painel\n";
