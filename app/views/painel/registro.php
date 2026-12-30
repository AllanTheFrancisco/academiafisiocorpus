<?php $titulo = $reg ? ($reg[$ent['rotulo']] ?: 'Editar') : $ent['novo']; $aqui = $tabela; require __DIR__ . '/_topo.php';
$pub = (bool) ($reg['publicado'] ?? false); ?>
<form method="post" enctype="multipart/form-data">
<?= campoCsrf() ?>
<?php if ($erros): ?><p class="erro" role="alert">Nada foi salvo. Corrija os campos marcados.</p><?php endif ?>
<?php foreach ($ent['campos'] as $nome => $def): [$rotulo, , $max, , $dica] = $def; $t = tipoCampo($def); $v = $valores[$nome];
  $desc = trim(($dica ? "d-$nome " : '') . (isset($erros[$nome]) ? "e-$nome" : ''));
  $attr = 'id="' . $nome . '" name="' . $nome . '"' . ($desc ? ' aria-describedby="' . $desc . '"' : '') . (isset($erros[$nome]) ? ' aria-invalid="true"' : ''); ?>
<div class="campo">
<?php if ($t[0] === 'marcar'): ?>
  <fieldset><legend><?= e($rotulo) ?></legend><?php foreach ($modalidades as $m): ?><label class="opcao"><input type="checkbox" name="<?= $nome ?>[]" value="<?= (int) $m['id'] ?>"<?= in_array($m['id'], $v) ? ' checked' : '' ?>> <?= e($m['nome']) ?><?= $m['publicado'] ? '' : ' (rascunho)' ?></label><?php endforeach ?></fieldset>
<?php elseif ($t[0] === 'imagem'): ?>
  <fieldset><legend><?= e($rotulo) ?></legend><div class="fotos">
  <label class="opcao"><input type="radio" name="<?= $nome ?>" value=""<?= (string) $v === '' ? ' checked' : '' ?>> Sem imagem</label>
  <?php foreach ($imagens as $i): ?><label class="opcao"><input type="radio" name="<?= $nome ?>" value="<?= (int) $i['id'] ?>"<?= (string) $v === (string) $i['id'] ? ' checked' : '' ?>> <img src="<?= e(url("uploads/{$i['arquivo']}-p.webp")) ?>" alt="<?= e($i['alt'] ?: 'Imagem sem descrição') ?>" width="110"><?= $i['publicado'] ? '' : ' (rascunho, não aparece)' ?></label><?php endforeach ?></div></fieldset>
<?php else: ?>
  <label for="<?= $nome ?>"><?= e($rotulo) ?></label>
<?php if ($t[0] === 'area' || $t[0] === 'linhas'): ?>
  <textarea <?= $attr ?> rows="5"><?= e($v) ?></textarea>
<?php elseif ($t[0] === 'opcoes'): ?>
  <select <?= $attr ?>><?php foreach (opcoes($t[1]) as $k => $x): ?><option value="<?= e($k) ?>"<?= $v === $k ? ' selected' : '' ?>><?= e($x) ?></option><?php endforeach ?></select>
<?php elseif ($t[0] === 'arquivo'): ?>
  <?php if ($reg): ?><img src="<?= e(url("uploads/{$reg['arquivo']}-p.webp")) ?>" alt="<?= e($reg['alt']) ?>" width="240"><p>Escolha outro arquivo só se quiser trocar a foto.</p><?php endif ?>
  <input type="file" accept="image/jpeg,image/png,image/webp" <?= $attr ?>><img id="previa" alt="Prévia da foto escolhida" width="240" hidden>
<?php else: ?>
  <input <?= $attr ?> value="<?= e($v) ?>" maxlength="<?= (int) $max ?>"<?= $t[0] === 'preco' ? ' inputmode="decimal"' : '' ?>>
<?php endif ?>
<?php endif ?>
<?php if ($dica): ?><small id="d-<?= $nome ?>"><?= e($dica) ?></small><?php endif ?>
<?php if (isset($erros[$nome])): ?><p class="erro" id="e-<?= $nome ?>"><?= e($erros[$nome]) ?></p><?php endif ?>
</div>
<?php endforeach ?>
<div class="campo"><label for="ordem">Ordem no site</label><input id="ordem" name="ordem" type="number" min="0" max="9999" class="curto" value="<?= e($valores['ordem'] ?? 0) ?>"><small>Números menores aparecem primeiro.</small></div>
<div class="acoes">
<button class="botao" name="publicado" value="1"><?= $pub ? 'Salvar no site' : 'Publicar no site' ?></button>
<button class="botao claro" name="publicado" value="0"><?= $pub ? 'Tirar do site e guardar rascunho' : 'Salvar rascunho' ?></button>
<?php if ($reg && usuarioAtual()['papel'] === 'admin'): ?><a class="excluir" href="<?= e(url("painel/$tabela/{$reg['id']}/excluir")) ?>">Excluir</a><?php endif ?>
</div>
</form>
<?php require __DIR__ . '/_fim.php' ?>
