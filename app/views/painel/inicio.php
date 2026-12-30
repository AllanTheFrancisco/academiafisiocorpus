<?php $titulo = 'O que está no site'; require __DIR__ . '/_topo.php' ?>
<ul class="resumo">
<?php foreach ($resumo as $k => $r): $ras = $r['total'] - $r['publicados']; ?>
<li><a href="<?= e(url("painel/$k")) ?>"><?= e($r['titulo']) ?></a>
<span><?= (int) $r['publicados'] ?> no site<?= $ras ? ', ' . $ras . ' em rascunho' : '' ?></span></li>
<?php endforeach ?>
</ul>
<?php if (!$resumo['planos']['publicados']): ?><p>Sem plano publicado, o site mostra “Consulte a equipe” e o botão do WhatsApp.</p><?php endif ?>
<?php if (!$resumo['profissionais']['publicados']): ?><p>Sem profissional publicado, o site mostra só o convite para perguntar sobre personal trainer.</p><?php endif ?>
<?php require __DIR__ . '/_fim.php' ?>
