<?php
/*
 * Carga inicial. Só dados encontrados em fontes públicas em 30/12/2026 (veja FONTES.md).
 * Planos e profissionais ficam vazios de propósito: nada foi confirmado.
 */
return [
    'configuracoes' => [
        'nome'            => 'Academia Fisio Corpus',
        'titulo_capa'     => 'O próximo passo é seu.',
        'texto_capa'      => "Mais movimento na sua rotina.\nMais tempo para cuidar de você.\nVem para a Fisio Corpus.",
        'aviso'           => '',
        'whatsapp'        => '14996193390',
        'telefone_2'      => '14996901527',
        'instagram'       => 'https://www.instagram.com/academia_fisiocorpus/',
        'portal'          => 'https://academiafisiocorpus1.sitesca.com/',
        'logradouro'      => 'Rua Moacyr Schiavo, 126',
        'bairro'          => 'Residencial Carolina',
        'cidade'          => 'Duartina',
        'uf'              => 'SP',
        'cep'             => '17471-036',
        'seo_titulo'      => 'Academia Fisio Corpus em Duartina, SP: musculação e treino híbrido',
        'seo_descricao'   => 'Academia em Duartina, SP, com musculação, treino híbrido e personal trainer. Veja horários, endereço no Residencial Carolina e fale pelo WhatsApp.',
    ],
    'horarios' => [
        [1, '06:00', '21:00'], [2, '06:00', '21:00'], [3, '06:00', '21:00'],
        [4, '06:00', '21:00'], [5, '06:00', '21:00'], [6, '09:00', '12:00'],
    ],
    // arquivo de origem, alt, legenda, origem, uso
    'imagens' => [
        ['salao.png', 'Salão de musculação visto de cima: aparelhos sobre piso de borracha preto, esteiras ao fundo e uma faixa de grama sintética verde.', 'Salão de musculação', 'Galeria da academia no Wellhub (baixa resolução; trocar pela original)', 'capa'],
        ['corredor.png', 'Corredor da academia com aparelhos dos dois lados, banco de lombar em primeiro plano e escada ao fundo.', 'Aparelhos e área de cabos', 'Galeria da academia no Wellhub (baixa resolução; trocar pela original)', 'galeria'],
    ],
    // nome, chamada, descrição, publicado
    'modalidades' => [
        ['Musculação', 'Força e constância', 'Treino de força com aparelhos, cabos e anilhas. Conte à equipe se você está começando, voltando ou já treina.', 1],
        ['Treino híbrido', 'Movimento e variedade', 'Musculação e treino funcional na mesma rotina: uma parte com carga, outra com movimento e condicionamento.', 1],
        ['Fisiculturismo', '', '', 0], // aparece como etiqueta no Wellhub; confirmar se é uma modalidade oferecida
    ],
    'comodidades' => ['Ar-condicionado', 'Vestiário', 'Chuveiro', 'Armários', 'Wi-Fi', 'Cafeteria', 'Mini bar', 'Espaço adaptado para cadeira de rodas'],
    'perguntas' => [
        ['Preciso agendar para treinar?', 'Não. As atividades não exigem agendamento. Para a primeira visita, vale avisar pelo WhatsApp para a equipe receber você.'],
        ['Quanto custa a mensalidade?', 'Os valores e as condições são informados pela equipe. Chame no WhatsApp e diga o que você procura.'],
        ['A academia aceita Wellhub (antigo Gympass)?', 'Sim, a academia aparece no Wellhub a partir do plano Basic. Essa assinatura é contratada com o Wellhub e não é a mensalidade da academia.'],
        ['Tem personal trainer?', 'Sim. Fale com a equipe para saber quem atende, em quais horários e quanto custa.'],
        ['Já sou aluno. Onde acesso minha conta?', 'No portal do aluno, pelo link no topo e no rodapé deste site.', 0], // rascunho enquanto SITE_LOGIN=nao
        ['Funciona em feriados?', 'O horário pode mudar em feriados. Confirme pelo WhatsApp antes de sair de casa.'],
    ],
];
