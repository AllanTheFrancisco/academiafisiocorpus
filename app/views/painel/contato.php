<?php $titulo = 'Contato e horários'; $aqui = 'contato'; require __DIR__ . '/_topo.php' ?>
<form method="post"><?= campoCsrf() ?>
<?php if ($erros): ?><p class="erro" role="alert">Nada foi salvo. Corrija os campos marcados.</p><?php endif ?>
<fieldset class="horarios"><legend>Horários</legend>
<p>Deixe em branco nos dias em que não abre. O segundo período é para quem fecha no almoço.</p>
<?php if (isset($erros['horarios'])): ?><p class="erro"><?= e($erros['horarios']) ?></p><?php endif ?>
<?php foreach (DIAS as $d => $dia): ?><div class="dia"><strong><?= $dia ?></strong>
<?php foreach ([0, 1] as $n): ?><span><?php foreach (['a' => 'abre', 'f' => 'fecha'] as $k => $r): ?><input type="time" name="h[<?= $d ?>][<?= $n ?>][<?= $k ?>]" aria-label="<?= $dia ?>, <?= $n ? 'segundo' : 'primeiro' ?> período, <?= $r ?>" value="<?= e($semana[$d][$n][$k === 'a' ? 0 : 1] ?? '') ?>"><?= $k === 'a' ? ' às ' : '' ?><?php endforeach ?></span><?php endforeach ?></div>
<?php endforeach ?></fieldset>
<?php foreach (CONTATO as $nome => [$rotulo, $tipo, $max, , $dica]): $v = $tipo === 'telefone' ? telefoneLegivel($valores[$nome]) : $valores[$nome]; $attr = 'id="' . $nome . '" name="' . $nome . '"' . (isset($erros[$nome]) ? ' aria-invalid="true" aria-describedby="e-' . $nome . '"' : ''); ?>
<div class="campo"><label for="<?= $nome ?>"><?= e($rotulo) ?></label>
<?php if ($tipo === 'area'): ?><textarea <?= $attr ?> rows="3"><?= e($v) ?></textarea><?php else: ?><input <?= $attr ?> value="<?= e($v) ?>"><?php endif ?>
<?php if ($dica): ?><small><?= e($dica) ?></small><?php endif ?>
<?php if (isset($erros[$nome])): ?><p class="erro" id="e-<?= $nome ?>"><?= e($erros[$nome]) ?></p><?php endif ?></div>
<?php endforeach ?>
<p><button class="botao">Salvar no site</button></p></form>
<?php require __DIR__ . '/_fim.php' ?>
