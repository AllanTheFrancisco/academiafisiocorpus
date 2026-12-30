<?php
$zap = fn(string $m) => e(linkWhatsapp($c['whatsapp'], $m));
$ola = 'Olá! Vim pelo site da Fisio Corpus';
$externo = 'target="_blank" rel="noopener"';
$app = defined('EXPORTANDO') ? '' : env('APP_URL');
$fonte = 'fonts/barlow-condensed-latin-800-normal.woff2';
$secao = 0;
$numero = function (string $nome) use (&$secao): string {
    return '<p class="rotulo">' . sprintf('%02d', ++$secao) . ' / ' . e($nome) . '</p>';
};
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($c['seo_titulo']) ?></title>
<meta name="description" content="<?= e($c['seo_descricao']) ?>">
<meta name="theme-color" content="#111413">
<?php if (defined('EXPORTANDO')): ?>
<meta name="robots" content="noindex">
<?php endif ?>
<?php if ($app): ?>
<link rel="canonical" href="<?= e($app) ?>/">
<meta property="og:url" content="<?= e($app) ?>/">
<meta property="og:image" content="<?= e($app) ?>/assets/compartilhar.jpg">
<?php endif ?>
<meta property="og:type" content="website">
<meta property="og:locale" content="pt_BR">
<meta property="og:title" content="<?= e($c['seo_titulo']) ?>">
<meta property="og:description" content="<?= e($c['seo_descricao']) ?>">
<link rel="icon" type="image/png" href="<?= e(recurso('icone-32.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(recurso('icone-180.png')) ?>">
<link rel="preload" as="font" type="font/woff2" crossorigin href="<?= e(defined('EXPORTANDO') ? "assets/$fonte" : url("assets/$fonte")) ?>">
<link rel="stylesheet" href="<?= e(recurso('site.css')) ?>">
<script type="application/ld+json"><?= dadosEstruturados($c, $semana) ?></script>
<script src="<?= e(recurso('site.js')) ?>" defer></script>
</head>
<body>
<a class="pular" href="#conteudo">Pular para o conteúdo</a>

<header class="topo">
  <div class="faixa topo-linha">
    <a class="marca" href="#conteudo"><img src="<?= e(recurso('logo.png')) ?>" width="319" height="168" alt="<?= e($c['nome']) ?>, início"></a>
    <button class="menu-botao" type="button" aria-expanded="false" aria-controls="menu" hidden>Menu</button>
    <nav id="menu" class="menu" aria-label="Principal">
      <a href="#academia">A academia</a>
<?php if ($modalidades): ?>      <a href="#modalidades">Modalidades</a><?php endif ?>

      <a href="#planos">Planos</a>
<?php if ($equipe): ?>      <a href="#equipe">Equipe</a><?php endif ?>

      <a href="#contato">Contato</a>
<?php if (loginAtivo()): ?>      <a class="botao contorno" href="<?= e($c['portal']) ?>" <?= $externo ?>>Portal do aluno<?= icone('seta') ?></a><?php endif ?>

    </nav>
  </div>
</header>

<main id="conteudo" tabindex="-1">
<?php if ($c['aviso'] !== ''): ?>
<p class="aviso" role="note"><span class="faixa"><?= e($c['aviso']) ?></span></p>
<?php endif ?>

<section class="capa" aria-labelledby="titulo">
<?php if ($capa): ?>  <div class="capa-foto"><?= tagImagem($capa, '(max-width: 860px) 100vw, 66vw', true) ?></div><?php endif ?>

  <div class="faixa capa-miolo">
    <p class="rotulo traco">Seu movimento começa em <?= e($c['cidade']) ?></p>
    <h1 id="titulo"><?= comDestaque($c['titulo_capa']) ?></h1>
    <p class="capa-texto"><?= nl2br(e($c['texto_capa'])) ?></p>
    <p class="acoes">
      <a class="botao" href="<?= $zap("$ola e quero combinar uma visita para conhecer a academia.") ?>" <?= $externo ?>>Quero conhecer<?= icone('seta') ?></a>
<?php if ($modalidades): ?>      <a class="seguir" href="#modalidades">Explore os treinos<?= icone('direita') ?></a><?php endif ?>

    </p>
    <a class="capa-local" href="<?= e(linkRota($c)) ?>" <?= $externo ?>><?= icone('local') ?><span><?= e($c['logradouro']) ?><br><?= e("{$c['cidade']}, {$c['uf']}") ?></span></a>
    <div class="capa-pe">
      <span><?= e(implode(' + ', array_column($modalidades, 'nome'))) ?></span>
      <span class="agora" id="agora" data-semana="<?= e(json_encode($semana)) ?>" hidden></span>
    </div>
  </div>
</section>

<div class="fita" aria-hidden="true">
  <div class="faixa"><span>Comece no seu ritmo</span><?= icone('estrela') ?><span>Mantenha o movimento</span><?= icone('estrela') ?><span>Fisio Corpus</span><?= icone('estrela') ?></div>
</div>

<section id="academia" class="bloco" aria-labelledby="t-academia">
  <div class="faixa">
    <div class="duas">
      <div>
        <?= $numero('A academia') ?>
        <h2 id="t-academia">Um espaço.<br>Muitos <em>começos.</em></h2>
      </div>
      <div class="duas-texto">
        <p class="lide">Seu espaço para colocar o movimento na rotina, em <?= e($c['cidade']) ?>. Conheça a Fisio Corpus, converse sobre seus objetivos e encontre sua forma de treinar.</p>
        <p>O primeiro passo pode ser uma conversa. Venha conhecer o espaço e tirar suas dúvidas com a equipe.</p>
        <a class="seguir linha" href="<?= $zap("$ola e quero marcar uma visita.") ?>" <?= $externo ?>>Vamos marcar uma visita<?= icone('seta') ?></a>
      </div>
    </div>
    <div class="mosaico">
<?php foreach ($galeria as $g): ?>
      <figure><?= tagImagem($g, '(max-width: 860px) 92vw, 640px') ?><?php if ($g['legenda'] !== ''): ?><figcaption><?= e($g['legenda']) ?></figcaption><?php endif ?></figure>
<?php endforeach ?>
      <div class="quadro">
        <?= icone('halter') ?>
        <h3>O seu treino<br>tem lugar aqui.</h3>
<?php if ($comodidades): ?>
        <ul class="lista-certo comodidades">
<?php foreach ($comodidades as $k): ?>
          <li><?= icone('certo') ?><?= e($k['nome']) ?></li>
<?php endforeach ?>
        </ul>
<?php endif ?>
        <a class="seguir linha" href="<?= e($c['instagram']) ?>" <?= $externo ?>>Veja o dia a dia<?= icone('camera') ?></a>
      </div>
    </div>
  </div>
</section>

<?php if ($modalidades): ?>
<section id="modalidades" class="bloco claro" aria-labelledby="t-modalidades">
  <div class="faixa">
    <?= $numero('Modalidades') ?>
    <div class="cabeca">
      <h2 id="t-modalidades">Encontre<br>seu <em>movimento.</em></h2>
      <p>Cada rotina tem seu ritmo.<br>Conheça as modalidades da academia.</p>
    </div>
    <ul class="cartoes">
<?php foreach ($modalidades as $i => $m): ?>
      <li>
<?php if ($m['imagem']): ?>        <?= tagImagem($m['imagem'], '(max-width: 860px) 92vw, 590px') ?><?php endif ?>

        <div class="cartao-topo"><span><?= sprintf('%02d', $i + 1) ?></span><?= icone($i % 2 ? 'pulso' : 'halter') ?></div>
        <div class="cartao-nome">
          <h3><?= e($m['nome']) ?></h3>
<?php if ($m['chamada'] !== ''): ?>          <p class="rotulo neutro"><?= e($m['chamada']) ?></p><?php endif ?>

        </div>
        <p><?= nl2br(e($m['descricao'])) ?></p>
        <a class="seguir" href="<?= $zap("$ola e quero saber mais sobre " . mb_strtolower($m['nome']) . '.') ?>" <?= $externo ?>><span>Saiba mais<span class="so-leitor"> sobre <?= e(mb_strtolower($m['nome'])) ?></span> com a equipe</span><?= icone('seta') ?></a>
      </li>
<?php endforeach ?>
    </ul>
  </div>
</section>
<?php endif ?>

<section id="planos" class="bloco" aria-labelledby="t-planos">
  <div class="faixa">
    <div class="duas">
      <div>
        <?= $numero('Planos') ?>
        <h2 id="t-planos">Seu objetivo.<br>Seu <em>próximo passo.</em></h2>
        <p class="abaixo">Vamos encontrar a melhor opção para sua rotina?<br>Converse com a equipe sobre os planos disponíveis.</p>
      </div>
<?php if (!$planos): ?>
      <div>
        <div class="oferta">
          <p class="rotulo fino">Comece por uma conversa</p>
          <h3>Seu plano começa aqui.</h3>
          <p>Receba os valores, as opções de contratação e as condições atualizadas diretamente da equipe.</p>
          <ul class="lista-certo">
            <li><?= icone('certo') ?>Consulte planos e mensalidades</li>
            <li><?= icone('certo') ?>Tire dúvidas sobre a matrícula</li>
            <li><?= icone('certo') ?>Conheça as opções de acompanhamento</li>
          </ul>
          <a class="botao" href="<?= $zap("$ola e quero saber os planos, os valores e as condições.") ?>" <?= $externo ?>>Consultar planos no WhatsApp<?= icone('seta') ?></a>
        </div>
      </div>
<?php endif ?>
    </div>
<?php if ($planos): ?>
    <ul class="planos">
<?php foreach ($planos as $p): ?>
      <li class="oferta">
        <h3><?= e($p['nome']) ?></h3>
        <p class="preco"><?php if ($p['preco_centavos']): ?><?= e(preco((int) $p['preco_centavos'])) ?><?php if ($p['periodicidade'] !== ''): ?> <small><?= e($p['periodicidade']) ?></small><?php endif ?><?php else: ?>Consulte a equipe<?php endif ?></p>
<?php if ($p['modalidades']): ?><p>Inclui <?= e(mb_strtolower(implode(' e ', $p['modalidades']))) ?>.</p><?php endif ?>
<?php if ($p['beneficios']): ?><ul class="lista-certo"><?php foreach ($p['beneficios'] as $b): ?><li><?= icone('certo') ?><?= e($b) ?></li><?php endforeach ?></ul><?php endif ?>
<?php if ($p['condicoes'] !== ''): ?><p class="miudo"><?= nl2br(e($p['condicoes'])) ?></p><?php endif ?>
        <a class="botao" href="<?= $zap("$ola e tenho interesse no plano {$p['nome']}.") ?>" <?= $externo ?>>Quero este plano<?= icone('seta') ?></a>
      </li>
<?php endforeach ?>
    </ul>
<?php endif ?>
  </div>
</section>

<?php if ($equipe): ?>
<section id="equipe" class="bloco claro" aria-labelledby="t-equipe">
  <div class="faixa">
    <?= $numero('Equipe') ?>
    <h2 id="t-equipe">Quem treina<br>com <em>você.</em></h2>
    <ul class="equipe">
<?php foreach ($equipe as $p): ?>
      <li>
<?php if ($p['imagem']): ?><?= tagImagem($p['imagem'], '(max-width: 860px) 92vw, 380px') ?><?php endif ?>
        <h3><?= e($p['nome']) ?></h3>
        <p class="funcao"><?= e($p['funcao']) ?><?= $p['cref'] !== '' ? ', CREF ' . e($p['cref']) : '' ?></p>
<?php if ($p['bio'] !== ''): ?><p><?= nl2br(e($p['bio'])) ?></p><?php endif ?>
<?php if ($p['especialidades']): ?><p><?= e(implode(', ', $p['especialidades'])) ?></p><?php endif ?>
        <a class="seguir" href="<?= $zap("$ola e quero saber sobre o acompanhamento com {$p['nome']}.") ?>" <?= $externo ?>>Falar sobre acompanhamento<?= icone('seta') ?></a>
      </li>
<?php endforeach ?>
    </ul>
  </div>
</section>
<?php endif ?>

<section class="bloco verde" aria-labelledby="t-acompanhamento">
  <div class="faixa duas">
    <div>
      <?= $numero('Acompanhamento') ?>
      <h2 id="t-acompanhamento">Uma conversa<br>faz a diferença.</h2>
    </div>
    <div class="duas-texto">
      <p>Conte à equipe o que você procura. Tire dúvidas sobre orientação nos treinos e disponibilidade de personal trainer.</p>
      <a class="botao escuro" href="<?= $zap("$ola e quero saber sobre treino com personal trainer: profissionais, horários e valores.") ?>" <?= $externo ?>>Falar sobre acompanhamento<?= icone('seta') ?></a>
    </div>
  </div>
</section>

<section id="contato" class="bloco" aria-labelledby="t-contato">
  <div class="faixa">
    <?= $numero('Venha conhecer') ?>
    <div class="cabeca">
      <h2 id="t-contato">Pertinho de você.<br>Em <em><?= e($c['cidade']) ?>.</em></h2>
      <a class="botao contorno" href="<?= $zap("$ola e quero combinar uma visita.") ?>" <?= $externo ?>>Combine sua visita<?= icone('seta') ?></a>
    </div>
    <div class="tres">
      <div>
        <?= icone('local') ?>
        <h3>Nosso endereço</h3>
        <p class="forte"><?= e($c['logradouro']) ?><br><?= e($c['bairro']) ?><br><?= e("{$c['cidade']} - {$c['uf']}, {$c['cep']}") ?></p>
        <a class="seguir" href="<?= e(linkRota($c)) ?>" <?= $externo ?>>Traçar rota no Google Maps<?= icone('seta') ?></a>
        <button class="seguir so-js" type="button" id="copiar" data-texto="<?= e(enderecoCompleto($c)) ?>" hidden>Copiar endereço</button>
        <span id="copiado" role="status"></span>
      </div>
      <div>
        <?= icone('relogio') ?>
        <h3>Seu horário de treinar</h3>
        <dl class="horarios">
<?php foreach ($gruposHorario as $g): ?>
          <div><dt><?= e($g['dias']) ?></dt><dd><?= e($g['horas']) ?></dd></div>
<?php endforeach ?>
        </dl>
        <p class="miudo">Em feriados, consulte a equipe.</p>
      </div>
      <div>
        <?= icone('conversa') ?>
        <h3>Vamos conversar?</h3>
<?php foreach (array_filter([$c['whatsapp'], $c['telefone_2']]) as $t): ?>
        <a class="telefone" href="tel:+55<?= e($t) ?>"><?= e(telefoneLegivel($t)) ?></a>
<?php endforeach ?>
        <a class="seguir" href="<?= $zap("$ola e gostaria de mais informações.") ?>" <?= $externo ?>>Abrir WhatsApp<?= icone('seta') ?></a>
        <a class="seguir" href="<?= e($c['instagram']) ?>" <?= $externo ?>><?= icone('camera') ?>Instagram da academia</a>
      </div>
    </div>
  </div>
</section>

<?php if ($perguntas): ?>
<section id="duvidas" class="bloco claro" aria-labelledby="t-duvidas">
  <div class="faixa duvidas">
    <div>
      <p class="rotulo">Antes de começar</p>
      <h2 id="t-duvidas">Ainda tem<br><em>dúvidas?</em></h2>
      <p class="abaixo">A equipe pode ajudar.</p>
      <a class="seguir linha" href="<?= $zap("$ola e tenho uma dúvida.") ?>" <?= $externo ?>>Chame no WhatsApp<?= icone('seta') ?></a>
    </div>
    <div>
<?php foreach ($perguntas as $q): ?>
      <details><summary><?= e($q['pergunta']) ?></summary><p><?= nl2br(e($q['resposta'])) ?></p></details>
<?php endforeach ?>
    </div>
  </div>
</section>
<?php endif ?>

<section class="bloco final" aria-labelledby="t-final">
  <div class="faixa">
    <p class="rotulo neutro">Um passo de cada vez.</p>
    <h2 id="t-final">O primeiro<br>pode ser <em>hoje.</em></h2>
    <a class="botao" href="<?= $zap("$ola e quero conhecer a academia.") ?>" <?= $externo ?>>Vem conhecer a Fisio Corpus<?= icone('seta') ?></a>
  </div>
</section>
</main>

<footer class="rodape">
  <div class="faixa rodape-linha">
    <img src="<?= e(recurso('logo.png')) ?>" width="319" height="168" alt="" loading="lazy">
    <p>Movimento que faz parte da sua rotina.<br><?= e("{$c['cidade']}, {$c['uf']}") ?></p>
    <p class="rodape-links">
      <a class="seguir" href="<?= e($c['instagram']) ?>" <?= $externo ?>>Instagram<?= icone('seta') ?></a>
<?php if (loginAtivo()): ?>      <a class="seguir" href="<?= e($c['portal']) ?>" <?= $externo ?>>Portal do aluno<?= icone('seta') ?></a><?php endif ?>

    </p>
  </div>
  <div class="faixa rodape-fim">
    <span>© <?= date('Y') ?> <?= e($c['nome']) ?></span>
<?php if (loginAtivo() && !defined('EXPORTANDO')): ?>    <a href="<?= e(url('painel')) ?>" rel="nofollow"><?= icone('cadeado') ?>Gestão</a><?php endif ?>

  </div>
</footer>

<nav aria-label="Contato rápido"><a class="flutuante" href="<?= $zap("$ola e gostaria de mais informações.") ?>" <?= $externo ?>><?= icone('conversa') ?>WhatsApp</a></nav>
</body>
</html>
