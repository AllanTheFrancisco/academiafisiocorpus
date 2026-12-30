<?php
declare(strict_types=1);

/**
 * Painel: rotas, validação e gravação.
 * Toda rota passa por exigirLogin/exigirAdmin e todo POST por exigirCsrf.
 * Nomes de tabelas e colunas vêm só de ENTIDADES, nunca do que o navegador envia.
 *
 * Campo: [rótulo, tipo, tamanho máximo, quando é obrigatório, dica]
 *   tipo: texto | area | preco | linhas:tabela:chave | marcar:tabela:chave:outra | imagem | opcoes:a=A;b=B
 *   obrigatório: 'sempre' | 'publicar' | ''
 */
const ENTIDADES = [
    'planos' => ['titulo' => 'Planos', 'novo' => 'Novo plano', 'rotulo' => 'nome', 'campos' => [
        'nome' => ['Nome do plano', 'texto', 80, 'sempre', ''],
        'preco_centavos' => ['Preço', 'preco', 12, '', 'Exemplo: 99,90. Vazio mostra “Consulte a equipe”. Não use o valor do Wellhub.'],
        'periodicidade' => ['Período do preço', 'texto', 60, '', 'Exemplo: por mês, no plano anual'],
        'beneficios' => ['Benefícios', 'linhas:plano_beneficios:plano_id', 160, '', 'Um por linha.'],
        'modalidades' => ['Modalidades incluídas', 'marcar:plano_modalidade:plano_id:modalidade_id', 0, '', ''],
        'condicoes' => ['Condições', 'area', 600, '', 'Fidelidade, taxa de matrícula, forma de pagamento.'],
    ]],
    'modalidades' => ['titulo' => 'Modalidades', 'novo' => 'Nova modalidade', 'rotulo' => 'nome', 'campos' => [
        'nome' => ['Nome', 'texto', 60, 'sempre', ''],
        'chamada' => ['Frase curta acima do nome', 'texto', 40, '', 'Exemplo: Força e constância'],
        'descricao' => ['Descrição', 'area', 500, 'publicar', ''],
        'imagem_id' => ['Imagem', 'imagem', 0, '', ''],
    ]],
    'profissionais' => ['titulo' => 'Equipe', 'novo' => 'Novo profissional', 'rotulo' => 'nome', 'campos' => [
        'nome' => ['Nome', 'texto', 80, 'sempre', ''],
        'funcao' => ['Função', 'texto', 80, 'publicar', 'Exemplo: Personal trainer'],
        'cref' => ['CREF', 'texto', 20, '', 'Confira o número antes de publicar.'],
        'bio' => ['Apresentação', 'area', 800, '', ''],
        'especialidades' => ['Especialidades', 'linhas:profissional_especialidades:profissional_id', 80, '', 'Uma por linha.'],
        'imagem_id' => ['Foto', 'imagem', 0, '', 'Envie a foto em Imagens, com uso “Só em modalidades e equipe”. Peça autorização à pessoa.'],
    ]],
    'imagens' => ['titulo' => 'Imagens', 'novo' => 'Nova imagem', 'rotulo' => 'alt', 'campos' => [
        'arquivo' => ['Arquivo', 'arquivo', 0, 'sempre', 'JPG, PNG ou WebP, até 8 MB. A localização gravada na foto é removida.'],
        'alt' => ['Descrição para quem não enxerga a foto', 'texto', 220, 'publicar', 'Diga o que aparece. Exemplo: Área de esteiras com janelas ao fundo.'],
        'legenda' => ['Legenda', 'texto', 100, '', 'Aparece embaixo da foto na galeria.'],
        'uso' => ['Onde usar', 'opcoes:capa=Capa do site;galeria=Seção O espaço;interno=Só em modalidades e equipe', 0, 'sempre', 'Se houver mais de uma capa, vale a de menor ordem.'],
        'origem' => ['Origem e autorização', 'texto', 200, '', 'Anotação interna, não aparece no site.'],
    ]],
    'comodidades' => ['titulo' => 'Comodidades', 'novo' => 'Nova comodidade', 'rotulo' => 'nome', 'campos' => [
        'nome' => ['Nome', 'texto', 60, 'sempre', ''],
    ]],
    'perguntas' => ['titulo' => 'Dúvidas', 'novo' => 'Nova pergunta', 'rotulo' => 'pergunta', 'campos' => [
        'pergunta' => ['Pergunta', 'texto', 160, 'sempre', ''],
        'resposta' => ['Resposta', 'area', 800, 'publicar', ''],
    ]],
];

const CONTATO = [
    'aviso' => ['Aviso no topo do site', 'texto', 200, false, 'Use em feriados e recessos. Vazio não aparece.'],
    'titulo_capa' => ['Título da capa', 'texto', 50, true, 'A última palavra aparece em verde.'],
    'texto_capa' => ['Texto da capa', 'area', 300, true, ''],
    'whatsapp' => ['WhatsApp', 'telefone', 20, true, 'Recebe todas as mensagens do site.'],
    'telefone_2' => ['Outro telefone', 'telefone', 20, false, ''],
    'instagram' => ['Instagram', 'url', 200, true, ''],
    'portal' => ['Portal do aluno', 'url', 200, true, ''],
    'logradouro' => ['Rua e número', 'texto', 120, true, ''],
    'bairro' => ['Bairro', 'texto', 80, true, ''],
    'cidade' => ['Cidade', 'texto', 80, true, ''],
    'uf' => ['Estado', 'uf', 2, true, ''],
    'cep' => ['CEP', 'cep', 9, true, ''],
    'nome' => ['Nome da academia', 'texto', 80, true, ''],
    'seo_titulo' => ['Título no Google', 'texto', 90, true, ''],
    'seo_descricao' => ['Descrição no Google', 'area', 200, true, ''],
];

function atenderPainel(string $metodo, array $rota): never
{
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    iniciarSessao();
    $post = $metodo === 'POST';
    if (!$post && !in_array($metodo, ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD, POST');
        responder(405, 'Método não permitido.');
    }
    $a = $rota[0] ?? '';

    // Rotas sem login
    if ($a === 'entrar' && count($rota) === 1) {
        if (usuarioAtual()) {
            redirecionar('painel');
        }
        $erro = null;
        if ($post) {
            exigirCsrf();
            $erro = entrar(campo('email'), campo('senha', false));
            if (!$erro) {
                redirecionar('painel');
            }
        }
        responder($erro ? 422 : 200, mostrar('painel/entrar', ['erro' => $erro, 'instalacao' => false]));
    }
    if ($a === 'instalar' && count($rota) === 1 && instalacaoLiberada()) {
        $erro = null;
        if ($post) {
            exigirCsrf();
            $erro = hash_equals(env('CHAVE_INSTALACAO'), campo('chave'))
                ? criarUsuario(campo('nome'), campo('email'), campo('senha', false), 'admin')
                : 'A chave de instalação não confere.';
            if (!$erro) {
                $_SESSION['ok'] = 'Acesso criado. Apague CHAVE_INSTALACAO do arquivo .env.';
                redirecionar('painel/entrar');
            }
            sleep(1);
        }
        responder($erro ? 422 : 200, mostrar('painel/entrar', ['erro' => $erro, 'instalacao' => true]));
    }

    // Daqui em diante, só com login
    exigirLogin();
    if ($post) {
        exigirCsrf();
    }
    if ($a === '' && !$post) {
        $resumo = [];
        foreach (ENTIDADES as $k => $ent) {
            $resumo[$k] = consultar("SELECT COUNT(*) total, COALESCE(SUM(publicado),0) publicados FROM $k")[0] + ['titulo' => $ent['titulo']];
        }
        responder(200, mostrar('painel/inicio', ['resumo' => $resumo]));
    }
    if ($a === 'sair' && $post) {
        session_unset();
        session_destroy();
        setcookie(session_name(), '', ['expires' => 1, 'path' => caminhoBase()]);
        redirecionar('painel/entrar');
    }
    if ($a === 'senha' && count($rota) === 1) {
        telaSenha($post);
    }
    if ($a === 'contato' && count($rota) === 1) {
        exigirAdmin();
        telaContato($post);
    }
    if (isset(ENTIDADES[$a])) {
        $id = $rota[1] ?? null;
        if ($id === null && !$post) {
            responder(200, mostrar('painel/lista', ['tabela' => $a, 'ent' => ENTIDADES[$a], 'itens' => consultar("SELECT * FROM $a ORDER BY ordem, id")]));
        }
        if ($id === 'novo' && count($rota) === 2) {
            telaRegistro($a, null, $post);
        }
        if ($id !== null && ctype_digit($id)) {
            $reg = consultar("SELECT * FROM $a WHERE id = ?", [(int) $id])[0] ?? null;
            if ($reg && count($rota) === 2) {
                telaRegistro($a, $reg, $post);
            }
            if ($reg && ($rota[2] ?? '') === 'excluir' && count($rota) === 3) {
                exigirAdmin();
                if ($post) {
                    executar("DELETE FROM $a WHERE id = ?", [$reg['id']]);
                    if ($a === 'imagens') {
                        apagarImagem($reg['arquivo']);
                    }
                    auditar('excluir', $a, (int) $reg['id']);
                    $_SESSION['ok'] = 'Excluído.';
                    redirecionar("painel/$a");
                }
                responder(200, mostrar('painel/excluir', ['tabela' => $a, 'reg' => $reg, 'rotulo' => $reg[ENTIDADES[$a]['rotulo']]]));
            }
        }
    }
    responder(404, mostrar('painel/mensagem', ['titulo' => 'Página não encontrada', 'texto' => 'Esse item pode ter sido excluído.']));
}

function campo(string $nome, bool $aparar = true): string
{
    $v = $_POST[$nome] ?? '';
    if (!is_string($v) || !mb_check_encoding($v, 'UTF-8')) {
        return '';
    }
    return $aparar ? trim(str_replace("\r\n", "\n", $v)) : $v;
}

function tipoCampo(array $def): array
{
    return explode(':', $def[1], 2)[0] === 'opcoes' ? ['opcoes', substr($def[1], 7)] : explode(':', $def[1]);
}

function opcoes(string $texto): array
{
    $r = [];
    foreach (explode(';', $texto) as $o) {
        [$k, $v] = explode('=', $o, 2);
        $r[$k] = $v;
    }
    return $r;
}

/** Aceita 99,90 / 1.299,00 / 120. Devolve centavos, null se vazio ou false se inválido. */
function lerPreco(string $t): int|null|false
{
    $t = trim(str_replace(['R$', ' ', "\u{A0}"], '', $t));
    if ($t === '') {
        return null;
    }
    if (!preg_match('/^(\d{1,3}(?:\.\d{3})+|\d{1,6})(?:,(\d{2}))?$/', $t, $m)) {
        return false;
    }
    $c = (int) str_replace('.', '', $m[1]) * 100 + (int) ($m[2] ?? 0);
    return $c > 0 ? $c : false;
}

/** Junta o registro com os itens das tabelas relacionadas, no formato do formulário. */
function valoresDoFormulario(string $tabela, ?array $reg): array
{
    $v = $reg ?? [];
    foreach (ENTIDADES[$tabela]['campos'] as $nome => $def) {
        $t = tipoCampo($def);
        $v[$nome] ??= '';
        if ($t[0] === 'linhas') {
            $v[$nome] = $reg ? implode("\n", array_column(consultar("SELECT texto FROM {$t[1]} WHERE {$t[2]} = ? ORDER BY ordem", [$reg['id']]), 'texto')) : '';
        } elseif ($t[0] === 'marcar') {
            $v[$nome] = $reg ? array_column(consultar("SELECT {$t[3]} x FROM {$t[1]} WHERE {$t[2]} = ?", [$reg['id']]), 'x') : [];
        } elseif ($t[0] === 'preco') {
            $v[$nome] = $v[$nome] !== '' ? number_format($v[$nome] / 100, 2, ',', '.') : '';
        }
    }
    return $v;
}

function telaRegistro(string $tabela, ?array $reg, bool $post): never
{
    $ent = ENTIDADES[$tabela];
    $valores = valoresDoFormulario($tabela, $reg);
    $erros = [];
    if ($post) {
        $publicar = campo('publicado') === '1';
        $colunas = ['publicado' => (int) $publicar, 'ordem' => max(0, min(9999, (int) campo('ordem')))];
        $valores['ordem'] = $colunas['ordem'];
        $relacoes = [];
        foreach ($ent['campos'] as $nome => $def) {
            [$rotulo, , $max, $obrig] = $def;
            $t = tipoCampo($def);
            $texto = campo($nome);
            $exigido = $obrig === 'sempre' || ($obrig === 'publicar' && $publicar);
            switch ($t[0]) {
                case 'arquivo':
                    break; // tratado depois que o resto estiver válido
                case 'linhas':
                    $linhas = array_values(array_filter(array_map('trim', explode("\n", $texto)), 'strlen'));
                    if (count($linhas) > 20 || array_filter($linhas, fn($l) => mb_strlen($l) > $max)) {
                        $erros[$nome] = "Use até 20 linhas, com até $max caracteres cada.";
                    }
                    $relacoes[$nome] = $linhas;
                    $valores[$nome] = $texto;
                    break;
                case 'marcar':
                    $ids = array_values(array_unique(array_map('intval', is_array($_POST[$nome] ?? null) ? $_POST[$nome] : [])));
                    $existentes = array_column(consultar('SELECT id FROM modalidades'), 'id');
                    $relacoes[$nome] = $valores[$nome] = array_values(array_intersect($ids, $existentes));
                    break;
                case 'imagem':
                    $colunas[$nome] = $texto === '' ? null : (int) $texto;
                    if ($texto !== '' && !consultar('SELECT 1 FROM imagens WHERE id = ?', [(int) $texto])) {
                        $erros[$nome] = 'Essa imagem não existe mais. Escolha outra.';
                    }
                    $valores[$nome] = $texto;
                    break;
                case 'opcoes':
                    if (!isset(opcoes($t[1])[$texto])) {
                        $erros[$nome] = 'Escolha uma das opções.';
                    }
                    $colunas[$nome] = $valores[$nome] = $texto;
                    break;
                case 'preco':
                    $colunas[$nome] = lerPreco($texto);
                    if ($colunas[$nome] === false) {
                        $erros[$nome] = 'Escreva o preço como 99,90.';
                    }
                    $valores[$nome] = $texto;
                    break;
                default:
                    if ($exigido && $texto === '') {
                        $erros[$nome] = $obrig === 'publicar' ? 'Preencha para publicar, ou salve como rascunho.' : 'Preencha este campo.';
                    } elseif (mb_strlen($texto) > $max) {
                        $erros[$nome] = "Use até $max caracteres.";
                    }
                    $colunas[$nome] = $valores[$nome] = $texto;
            }
        }
        $nova = null;
        if ($tabela === 'imagens') {
            $f = $_FILES['arquivo'] ?? null;
            $codigo = is_array($f) && is_int($f['error'] ?? null) ? $f['error'] : UPLOAD_ERR_NO_FILE;
            if ($codigo === UPLOAD_ERR_NO_FILE) {
                if (!$reg) {
                    $erros['arquivo'] = 'Escolha uma foto.';
                }
            } elseif ($codigo !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
                $erros['arquivo'] = 'O envio falhou. A foto pode passar do limite de tamanho do servidor.';
            } elseif (!$erros) {
                try {
                    $nova = gravarImagem($f['tmp_name']);
                    $colunas = $nova + $colunas;
                } catch (ErroImagem $e) {
                    $erros['arquivo'] = $e->getMessage();
                }
            }
        }
        if (!$erros) {
            $db = banco();
            $db->beginTransaction();
            try {
                $colunas['atualizado_em'] = gmdate('Y-m-d H:i:s');
                $nomes = array_keys($colunas);
                if ($reg) {
                    $id = (int) $reg['id'];
                    executar("UPDATE $tabela SET " . implode(', ', array_map(fn($n) => "$n = ?", $nomes)) . ' WHERE id = ?', [...array_values($colunas), $id]);
                } else {
                    executar("INSERT INTO $tabela (" . implode(', ', $nomes) . ') VALUES (' . implode(',', array_fill(0, count($nomes), '?')) . ')', array_values($colunas));
                    $id = (int) $db->lastInsertId();
                }
                foreach ($relacoes as $nome => $itens) {
                    $t = tipoCampo($ent['campos'][$nome]);
                    executar("DELETE FROM {$t[1]} WHERE {$t[2]} = ?", [$id]);
                    foreach ($itens as $i => $item) {
                        $t[0] === 'linhas'
                            ? executar("INSERT INTO {$t[1]} ({$t[2]}, texto, ordem) VALUES (?,?,?)", [$id, $item, $i])
                            : executar("INSERT INTO {$t[1]} ({$t[2]}, {$t[3]}) VALUES (?,?)", [$id, $item]);
                    }
                }
                auditar($reg ? 'editar' : 'criar', $tabela, $id);
                $db->commit();
            } catch (Throwable $e) {
                $db->rollBack();
                if ($nova) {
                    apagarImagem($nova['arquivo']);
                }
                throw $e;
            }
            if ($nova && $reg) {
                apagarImagem($reg['arquivo']);
            }
            $_SESSION['ok'] = $publicar ? 'Publicado. Já aparece no site.' : 'Salvo como rascunho. Não aparece no site.';
            redirecionar("painel/$tabela");
        }
    }
    responder($erros ? 422 : 200, mostrar('painel/registro', [
        'tabela' => $tabela, 'ent' => $ent, 'reg' => $reg, 'valores' => $valores, 'erros' => $erros,
        'imagens' => consultar('SELECT * FROM imagens ORDER BY ordem, id'),
        'modalidades' => consultar('SELECT id, nome, publicado FROM modalidades ORDER BY ordem, id'),
    ]));
}

function telaContato(bool $post): never
{
    $valores = configuracoes();
    $semana = horariosPorDia();
    $erros = [];
    if ($post) {
        foreach (CONTATO as $nome => [, $tipo, $max, $obrig]) {
            $v = campo($nome);
            if ($tipo === 'telefone') {
                $v = preg_replace('/\D/', '', $v);
                $v = preg_replace('/^55(?=\d{10,11}$)/', '', $v);
            } elseif ($tipo === 'uf') {
                $v = strtoupper($v);
            }
            $valores[$nome] = $v;
            $erro = match (true) {
                $v === '' => $obrig ? 'Preencha este campo.' : null,
                mb_strlen($v) > $max => "Use até $max caracteres.",
                $tipo === 'telefone' && !preg_match('/^\d{10,11}$/', $v) => 'Informe DDD e número. Exemplo: (14) 99999-9999.',
                $tipo === 'url' && (!filter_var($v, FILTER_VALIDATE_URL) || !str_starts_with($v, 'https://')) => 'Use um endereço completo, começando com https://.',
                $tipo === 'cep' && !preg_match('/^\d{5}-\d{3}$/', $v) => 'Use o formato 00000-000.',
                $tipo === 'uf' && !preg_match('/^[A-Z]{2}$/', $v) => 'Use a sigla. Exemplo: SP.',
                default => null,
            };
            if ($erro) {
                $erros[$nome] = $erro;
            }
        }
        $h = is_array($_POST['h'] ?? null) ? $_POST['h'] : [];
        foreach (DIAS as $dia => $nomeDia) {
            $semana[$dia] = [];
            foreach ([0, 1] as $n) {
                $a = $h[$dia][$n]['a'] ?? '';
                $f = $h[$dia][$n]['f'] ?? '';
                if ($a === '' && $f === '') {
                    continue;
                }
                $hhmm = '/^([01]\d|2[0-3]):[0-5]\d$/';
                if (!is_string($a) || !is_string($f) || !preg_match($hhmm, $a) || !preg_match($hhmm, $f) || $a >= $f) {
                    $erros['horarios'] = "$nomeDia: informe a abertura e o fechamento, com o fechamento depois.";
                    continue;
                }
                $semana[$dia][] = [$a, $f];
            }
            sort($semana[$dia]);
            if (count($semana[$dia]) === 2 && $semana[$dia][0][1] > $semana[$dia][1][0]) {
                $erros['horarios'] = "$nomeDia: os dois períodos se sobrepõem.";
            }
        }
        if (!$erros) {
            $db = banco();
            $db->beginTransaction();
            try {
                foreach (array_keys(CONTATO) as $k) {
                    executar('INSERT INTO configuracoes (chave, valor) VALUES (?, ?) ON CONFLICT(chave) DO UPDATE SET valor = excluded.valor', [$k, $valores[$k]]);
                }
                executar('DELETE FROM horarios');
                foreach ($semana as $dia => $int) {
                    foreach ($int as [$a, $f]) {
                        executar('INSERT INTO horarios (dia, abre, fecha) VALUES (?,?,?)', [$dia, $a, $f]);
                    }
                }
                auditar('editar', 'contato');
                $db->commit();
            } catch (Throwable $e) {
                $db->rollBack();
                throw $e;
            }
            $_SESSION['ok'] = 'Salvo. O site já mostra os dados novos.';
            redirecionar('painel/contato');
        }
    }
    responder($erros ? 422 : 200, mostrar('painel/contato', ['valores' => $valores, 'semana' => $semana, 'erros' => $erros]));
}

function telaSenha(bool $post): never
{
    $u = usuarioAtual();
    $erro = null;
    if ($post) {
        $nova = campo('nova', false);
        $erro = match (true) {
            !password_verify(campo('atual', false), $u['senha_hash']) => 'A senha atual não confere.',
            $nova !== campo('repete', false) => 'As senhas novas são diferentes.',
            default => validarSenhaNova($nova),
        };
        if ($erro) {
            sleep(1);
        } else {
            $u['senha_hash'] = password_hash($nova, PASSWORD_DEFAULT);
            executar('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [$u['senha_hash'], $u['id']]);
            auditar('trocar senha', 'usuarios', (int) $u['id']);
            abrirSessaoDe($u);
            $_SESSION['ok'] = 'Senha trocada. Os outros aparelhos foram desconectados.';
            redirecionar('painel');
        }
    }
    responder($erro ? 422 : 200, mostrar('painel/senha', ['erro' => $erro]));
}
