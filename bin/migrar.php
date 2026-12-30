<?php
// Aplica migrações pendentes. O site também faz isso sozinho no primeiro acesso.
if (PHP_SAPI !== 'cli') { exit; }
require __DIR__ . '/../app/base.php';
$antes = is_file(env('BANCO_CAMINHO', RAIZ . '/storage/site.sqlite'));
banco();
echo ($antes ? 'Banco atualizado' : 'Banco criado com os dados iniciais') . ': versão ' . banco()->query('PRAGMA user_version')->fetchColumn() . "\n";
