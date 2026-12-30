<?php $titulo = $ent['titulo']; $aqui = $tabela; require __DIR__ . '/_topo.php' ?>
<p><a class="botao" href="<?= e(url("painel/$tabela/novo")) ?>"><?= e($ent['novo']) ?></a></p>
<?php if (!$itens): ?><p>Nada cadastrado ainda. O que você criar pode ficar em rascunho até estar pronto.</p>
<?php else: ?>
<table><thead><tr><th>Ordem</th><th>Item</th><th>Situação</th></tr></thead><tbody>
<?php foreach ($itens as $i): ?>
<tr><td><?= (int) $i['ordem'] ?></td>
<td><a href="<?= e(url("painel/$tabela/{$i['id']}")) ?>"><?php if ($tabela === 'imagens'): ?><img src="<?= e(url("uploads/{$i['arquivo']}-p.webp")) ?>" alt="" width="96"><?php endif ?><?= e($i[$ent['rotulo']] ?: 'Sem descrição') ?></a></td>
<td><span class="<?= $i['publicado'] ? 'publicado' : 'rascunho' ?>"><?= $i['publicado'] ? 'No site' : 'Rascunho' ?></span></td></tr>
<?php endforeach ?></tbody></table>
<?php endif ?>
<?php require __DIR__ . '/_fim.php' ?>
