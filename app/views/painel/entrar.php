<?php $titulo = $instalacao ? 'Criar o primeiro acesso' : 'Entrar'; require __DIR__ . '/_topo.php' ?>
<form method="post" class="estreito">
<?= campoCsrf() ?>
<?php if ($erro): ?><p class="erro" role="alert"><?= e($erro) ?></p><?php endif ?>
<?php if ($instalacao): ?>
<p><label for="chave">Chave de instalação (do arquivo .env)</label><input id="chave" name="chave" type="password" required autocomplete="off"></p>
<p><label for="nome">Seu nome</label><input id="nome" name="nome" required autocomplete="name" value="<?= e(campo('nome')) ?>"></p>
<?php endif ?>
<p><label for="email">E-mail</label><input id="email" name="email" type="email" required autocomplete="username" value="<?= e(campo('email')) ?>"></p>
<p><label for="senha">Senha</label><input id="senha" name="senha" type="password" required autocomplete="<?= $instalacao ? 'new-password' : 'current-password' ?>">
<?php if ($instalacao): ?><small>12 caracteres ou mais.</small><?php endif ?></p>
<p><button class="botao"><?= $instalacao ? 'Criar acesso' : 'Entrar' ?></button></p>
</form>
<?php require __DIR__ . '/_fim.php' ?>
