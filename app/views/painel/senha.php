<?php $titulo = 'Trocar senha'; require __DIR__ . '/_topo.php' ?>
<form method="post" class="estreito"><?= campoCsrf() ?>
<?php if ($erro): ?><p class="erro" role="alert"><?= e($erro) ?></p><?php endif ?>
<p><label for="atual">Senha atual</label><input id="atual" name="atual" type="password" required autocomplete="current-password"></p>
<p><label for="nova">Senha nova</label><input id="nova" name="nova" type="password" required autocomplete="new-password"><small>12 caracteres ou mais.</small></p>
<p><label for="repete">Repita a senha nova</label><input id="repete" name="repete" type="password" required autocomplete="new-password"></p>
<p><button class="botao">Trocar senha</button></p></form>
<?php require __DIR__ . '/_fim.php' ?>
