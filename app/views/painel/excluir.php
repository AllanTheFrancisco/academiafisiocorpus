<?php $titulo = 'Excluir para sempre?'; $aqui = $tabela; require __DIR__ . '/_topo.php' ?>
<p><strong><?= e($rotulo ?: 'Item sem descrição') ?></strong></p>
<p>Não dá para desfazer. Para só tirar do site, volte e salve como rascunho.</p>
<form method="post" class="acoes"><?= campoCsrf() ?><button class="botao perigo">Excluir</button><a class="botao claro" href="<?= e(url("painel/$tabela/{$reg['id']}")) ?>">Voltar</a></form>
<?php require __DIR__ . '/_fim.php' ?>
