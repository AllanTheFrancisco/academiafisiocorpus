<?php
// Uso: php bin/trocar-senha.php email@exemplo.com    Encerra também as sessões abertas dessa pessoa.
if (PHP_SAPI !== 'cli') { exit; }
require __DIR__ . '/../app/base.php';
require __DIR__ . '/../app/seguranca.php';

$tty = DIRECTORY_SEPARATOR === '/' && stream_isatty(STDIN);
echo 'Nova senha: ';
if ($tty) { shell_exec('stty -echo'); }
$senha = rtrim((string) fgets(STDIN), "\r\n");
if ($tty) { shell_exec('stty echo'); }
echo "\n";
if ($erro = validarSenhaNova($senha)) { fwrite(STDERR, "$erro\n"); exit(1); }
$n = executar('UPDATE usuarios SET senha_hash = ? WHERE email = ?', [password_hash($senha, PASSWORD_DEFAULT), $argv[1] ?? '']);
echo $n ? "Senha trocada.\n" : "Não encontrei esse e-mail.\n";
exit($n ? 0 : 1);
