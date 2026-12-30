<?php $u = usuarioAtual(); $ok = $_SESSION['ok'] ?? null; unset($_SESSION['ok']); $aqui = $aqui ?? ''; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title><?= e($titulo) ?> | Painel Fisio Corpus</title>
<link rel="icon" href="<?= e(recurso('icone-32.png')) ?>">
<link rel="stylesheet" href="<?= e(recurso('painel.css')) ?>">
<script src="<?= e(recurso('painel.js')) ?>" defer></script>
</head>
<body>
<header>
  <div class="linha"><a class="nome" href="<?= e(url('painel')) ?>">Painel Fisio Corpus</a>
<?php if ($u): ?>
  <div class="conta"><a href="<?= e(url()) ?>" target="_blank" rel="noopener">Ver o site</a><a href="<?= e(url('painel/senha')) ?>">Trocar senha</a>
  <form method="post" action="<?= e(url('painel/sair')) ?>"><?= campoCsrf() ?><button class="link">Sair</button></form></div>
<?php endif ?></div>
<?php if ($u): ?>
  <nav class="linha" aria-label="Painel">
<?php foreach (($u['papel'] === 'admin' ? ['contato' => ['titulo' => 'Contato e horários']] : []) + ENTIDADES as $k => $x): ?>
    <a href="<?= e(url("painel/$k")) ?>"<?= $aqui === $k ? ' aria-current="page"' : '' ?>><?= e($x['titulo']) ?></a>
<?php endforeach ?>
  </nav>
<?php endif ?>
</header>
<main class="linha">
<?php if ($ok): ?><p class="ok" role="status"><?= e($ok) ?></p><?php endif ?>
<h1><?= e($titulo) ?></h1>
