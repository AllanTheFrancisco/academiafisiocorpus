<?php
declare(strict_types=1);

/** Tudo que o site público mostra. Só registros publicados saem daqui. */

const DIAS = [1 => 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo'];

function dadosDoSite(): array
{
    $imagens = consultar('SELECT * FROM imagens WHERE publicado = 1 ORDER BY ordem, id');
    $porId = array_column($imagens, null, 'id');
    $capas = array_filter($imagens, fn($i) => $i['uso'] === 'capa');

    $planos = consultar('SELECT * FROM planos WHERE publicado = 1 ORDER BY ordem, id');
    foreach ($planos as &$p) {
        $p['beneficios'] = array_column(consultar('SELECT texto FROM plano_beneficios WHERE plano_id = ? ORDER BY ordem', [$p['id']]), 'texto');
        $p['modalidades'] = array_column(consultar('SELECT m.nome FROM modalidades m JOIN plano_modalidade pm ON pm.modalidade_id = m.id WHERE pm.plano_id = ? AND m.publicado = 1 ORDER BY m.ordem', [$p['id']]), 'nome');
    }
    unset($p);

    $equipe = consultar('SELECT * FROM profissionais WHERE publicado = 1 ORDER BY ordem, id');
    foreach ($equipe as &$p) {
        $p['especialidades'] = array_column(consultar('SELECT texto FROM profissional_especialidades WHERE profissional_id = ? ORDER BY ordem', [$p['id']]), 'texto');
        $p['imagem'] = $porId[$p['imagem_id']] ?? null;
    }
    unset($p);

    $modalidades = consultar('SELECT * FROM modalidades WHERE publicado = 1 ORDER BY ordem, id');
    foreach ($modalidades as &$m) {
        $m['imagem'] = $porId[$m['imagem_id']] ?? null;
    }
    unset($m);

    $semana = horariosPorDia();
    return [
        'c' => configuracoes(),
        'capa' => reset($capas) ?: null,
        'galeria' => array_values(array_filter($imagens, fn($i) => $i['uso'] === 'galeria')),
        'planos' => $planos,
        'equipe' => $equipe,
        'modalidades' => $modalidades,
        'comodidades' => consultar('SELECT nome FROM comodidades WHERE publicado = 1 ORDER BY ordem, id'),
        'perguntas' => consultar('SELECT pergunta, resposta FROM perguntas WHERE publicado = 1 ORDER BY ordem, id'),
        'semana' => $semana,
        'gruposHorario' => agruparHorarios($semana),
    ];
}

/** [1 => [['06:00','21:00']], ..., 7 => []] */
function horariosPorDia(): array
{
    $semana = array_fill(1, 7, []);
    foreach (consultar('SELECT dia, abre, fecha FROM horarios ORDER BY dia, abre') as $h) {
        $semana[$h['dia']][] = [$h['abre'], $h['fecha']];
    }
    return $semana;
}

/** 06:00 vira 6h; 06:30 vira 6h30. */
function hora(string $h): string
{
    [$a, $b] = explode(':', $h);
    return (int) $a . 'h' . ($b !== '00' ? $b : '');
}

function faixas(array $intervalos): string
{
    return $intervalos ? implode(' e ', array_map(fn($i) => hora($i[0]) . ' às ' . hora($i[1]), $intervalos)) : 'Fechado';
}

/** Junta dias seguidos com o mesmo horário: "Segunda a sexta" => "6h às 21h". */
function agruparHorarios(array $semana): array
{
    $grupos = [];
    foreach ($semana as $dia => $int) {
        $ultimo = array_key_last($grupos);
        if ($ultimo !== null && $grupos[$ultimo]['int'] === $int) {
            $grupos[$ultimo]['fim'] = $dia;
        } else {
            $grupos[] = ['ini' => $dia, 'fim' => $dia, 'int' => $int];
        }
    }
    return array_map(fn($g) => [
        'dias' => DIAS[$g['ini']] . ($g['fim'] > $g['ini'] ? ($g['fim'] === $g['ini'] + 1 ? ' e ' : ' a ') . mb_strtolower(DIAS[$g['fim']]) : ''),
        'horas' => faixas($g['int']),
    ], $grupos);
}

/** Destaca a última palavra em verde: "O próximo passo é seu." */
function comDestaque(string $texto): string
{
    $palavras = preg_split('/\s+/', trim($texto));
    $ultima = array_pop($palavras);
    return e(implode(' ', $palavras)) . ' <em>' . e($ultima) . '</em>';
}

function icone(string $nome): string
{
    $tracos = [
        'seta' => '<path d="M6 18 18 6M8 6h10v10"/>',
        'direita' => '<path d="M4 12h16M14 6l6 6-6 6"/>',
        'local' => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.500C5 14.800 12 21 12 21z"/><circle cx="12" cy="9.500" r="2.500"/>',
        'relogio' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5h4"/>',
        'conversa' => '<path d="M4 20l1.400-4.200A8.500 8.500 0 1 1 8.600 19z"/>',
        'camera' => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.300"/>',
        'halter' => '<path d="M8 12h8M5 7v10M8 5v14M16 5v14M19 7v10M2.500 10v4M21.500 10v4"/>',
        'pulso' => '<path d="M2 13h5l3-8 4 14 3-6h5"/>',
        'certo' => '<path d="M4 12.500 9.500 18 20 6.500"/>',
        'estrela' => '<path d="M12 2v20M2 12h20M5 5l14 14M19 5 5 19"/>',
        'cadeado' => '<path d="M5 11h14v9H5zM8 11V8a4 4 0 0 1 8 0v3"/>',
    ];
    return '<svg class="icone" viewBox="0 0 24 24" aria-hidden="true">' . $tracos[$nome] . '</svg>';
}

function enderecoCompleto(array $c): string
{
    return "{$c['logradouro']}, {$c['bairro']}, {$c['cidade']} - {$c['uf']}, {$c['cep']}";
}

/**
 * Só rua, número e cidade. Testado no Google Maps em 30/12/2026: com o nome da academia ele
 * leva ao endereço antigo, e com bairro e CEP ele não encontra o lugar.
 */
function linkRota(array $c): string
{
    return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode("{$c['logradouro']}, {$c['cidade']} - {$c['uf']}");
}

function preco(int $centavos): string
{
    return 'R$ ' . number_format($centavos / 100, 2, ',', '.');
}

function dadosEstruturados(array $c, array $semana): string
{
    $en = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $horas = [];
    foreach ($semana as $dia => $int) {
        foreach ($int as [$a, $f]) {
            $horas[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $en[$dia], 'opens' => $a, 'closes' => $f];
        }
    }
    return json_encode(array_filter([
        '@context' => 'https://schema.org', '@type' => 'ExerciseGym', 'name' => $c['nome'],
        'url' => env('APP_URL') && !defined('EXPORTANDO') ? env('APP_URL') . '/' : null,
        'image' => env('APP_URL') && !defined('EXPORTANDO') ? env('APP_URL') . '/assets/compartilhar.jpg' : null,
        'telephone' => '+55' . $c['whatsapp'], 'sameAs' => [$c['instagram']],
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => "{$c['logradouro']}, {$c['bairro']}", 'addressLocality' => $c['cidade'], 'addressRegion' => $c['uf'], 'postalCode' => $c['cep'], 'addressCountry' => 'BR'],
        'openingHoursSpecification' => $horas,
    ]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR);
}
