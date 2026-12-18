<?php
declare(strict_types=1);

/* =========================================================================
   ExtratoConciliacaoService: montagem da revisao, pareamento entre extratos, sugestao/resolucao e duplicidade.
   Submodulo carregado pela fachada ExtratoService.php.
   ========================================================================= */

// ------------------------------------------------------------------------------------------------ montagem

function extrato_hash(string $loc, array $x, int $ocorrencia): string
{
    return sha1(implode('|', ['extrato', perfil_id(), $loc, $x['data'], norm_texto($x['descricao']), number_format($x['valor'], 2, '.', ''), $ocorrencia]));
}

function extrato_dias_entre(string $a, string $b): int
{
    return (int) round(abs(strtotime($a) - strtotime($b)) / 86400);
}

/**
 * Pareia saidas de um destino com entradas de outro (mesmo valor, ate 3 dias): sao a mesma transferencia.
 * Entre investimento (saida = valor bruto) e conta, a entrada na conta pode ser menor (IR/IOF), ate 25%.
 * @param array $it itens planos com 'loc', 'sentido', 'valor', 'data', 'natureza'
 * @return array<int,int> indice da saida => indice da entrada
 */
function extrato_parear(array $it): array
{
    // entradas indexadas por data: cada saida so olha as entradas de +-3 dias (e nao todas as linhas)
    $entradas = [];
    foreach ($it as $b => $y) {
        if ($y['sentido'] === 'in' && $y['loc'] !== '') {
            $entradas[$y['data']][] = $b;
        }
    }
    $cand = [];
    foreach ($it as $a => $x) {
        if ($x['sentido'] !== 'out' || $x['loc'] === '') {
            continue;
        }
        for ($d = -3; $d <= 3; $d++) {
            foreach ($entradas[add_dias($x['data'], $d)] ?? [] as $b) {
                $y = $it[$b];
                if ($y['loc'] === $x['loc'] || $a === $b) {
                    continue;
                }
                $dias = abs($d);
                $tx = $x['loc'][0];
                $ty = $y['loc'][0];
                // conta <-> conta: so transferencia nas duas pontas; conta -> investimento: aplicacao; investimento -> conta: resgate.
                // (resgate de uma conta nao pareia com saida de OUTRA conta: o outro lado e um investimento)
                if ($tx === 'c' && $ty === 'c' && ($x['natureza'] !== 'transferencia' || $y['natureza'] !== 'transferencia')) {
                    continue;
                }
                if ($tx === 'c' && $ty === 'i' && (!in_array($x['natureza'], ['aplicacao', 'transferencia'], true) || in_array($y['natureza'], ['rendimento', 'imposto_tarifa'], true))) {
                    continue;
                }
                if ($tx === 'i' && $ty === 'c' && (!in_array($y['natureza'], ['resgate', 'transferencia'], true) || in_array($x['natureza'], ['rendimento', 'imposto_tarifa'], true))) {
                    continue;
                }
                if ($tx === 'i' && $ty === 'i') {
                    continue;
                }
                $dif = abs($x['valor'] - $y['valor']);
                $ok = $dif < 0.005 || ($tx === 'i' && $ty === 'c' && $y['valor'] < $x['valor'] && $y['valor'] >= $x['valor'] * 0.75);
                if ($ok) {
                    $cand[] = [$dif * 1000 + $dias, $a, $b];
                }
            }
        }
    }
    // empate de nota: ordem das linhas (resultado previsivel; o usort do PHP 7 nao e estavel)
    usort($cand, function ($p, $q) {
        return [$p[0], $p[1], $p[2]] <=> [$q[0], $q[1], $q[2]];
    });
    $usadoA = $usadoB = $pares = [];
    foreach ($cand as [$s, $a, $b]) {
        if (isset($usadoA[$a]) || isset($usadoB[$b]) || isset($usadoA[$b]) || isset($usadoB[$a])) {
            continue;
        }
        $usadoA[$a] = $usadoB[$b] = true;
        $pares[$a] = $b;
    }
    return $pares;
}

/**
 * Candidatos no banco para a linha (mesmo local, sentido, valor e data +-3 dias), ainda nao usados por outra linha.
 * 'nome' e a descricao do lancamento (null para movimentos de investimento, que nao tem nome para comparar).
 * @return array<int, array{k: string, nome: ?string, texto: string}>
 */
function extrato_candidatos(string $loc, string $sentido, float $valor, string $data, bool $rendimento, array $usados): array
{
    [$t, $id] = extrato_loc($loc);
    $pid = perfil_id();
    $de = add_dias($data, -3);
    $ate = add_dias($data, 3);
    $out = [];
    if ($t === 'c') {
        $rows = q_all(
            'SELECT id, tipo, descricao, data, conta_id, conta_destino_id, sentido_invest, cartao_id FROM lancamentos
             WHERE perfil_id = ? AND ignorar = 0 AND ajuste IS NULL AND ABS(valor - ?) < 0.005 AND data BETWEEN ? AND ? ORDER BY id',
            [$pid, $valor, $de, $ate]
        );
        foreach ($rows as $l) {
            if (isset($usados['l' . $l['id']]) || $l['cartao_id']) {
                continue;
            }
            if ($l['tipo'] === 'receita') {
                $achou = $sentido === 'in' && (int) $l['conta_id'] === $id;
            } elseif ($l['tipo'] === 'despesa') {
                $achou = $sentido === 'out' && (int) $l['conta_id'] === $id;
            } elseif ($l['sentido_invest'] === 'resgate') {
                $achou = $sentido === 'in' && (int) $l['conta_id'] === $id;
            } elseif ($l['sentido_invest'] === 'aplicacao') {
                $achou = $sentido === 'out' && (int) $l['conta_id'] === $id;
            } else {
                $achou = ($sentido === 'out' && (int) $l['conta_id'] === $id) || ($sentido === 'in' && (int) $l['conta_destino_id'] === $id);
            }
            if ($achou) {
                $out[] = ['k' => 'l' . $l['id'], 'nome' => $l['descricao'], 'texto' => $l['descricao'] . ' (' . data_br($l['data']) . ')'];
            }
        }
    } elseif ($t === 'i') {
        $tipos = $rendimento ? "('rendimento','reajuste')" : ($sentido === 'in' ? "('aporte')" : "('resgate')");
        $rows = q_all(
            'SELECT m.id, m.tipo, m.data FROM investimento_movs m
              JOIN investimentos inv ON inv.id = m.investimento_id
              LEFT JOIN lancamentos l ON l.id = m.lancamento_id
             WHERE m.investimento_id = ? AND inv.perfil_id = ? AND m.tipo IN ' . $tipos . ' AND m.data BETWEEN ? AND ? AND (ABS(m.valor - ?) < 0.005 OR ABS(COALESCE(l.valor, -1) - ?) < 0.005) ORDER BY m.id',
            [$id, perfil_id(), $de, $ate, $valor, $valor]
        );
        foreach ($rows as $m) {
            if (!isset($usados['m' . $m['id']])) {
                $out[] = ['k' => 'm' . $m['id'], 'nome' => null, 'texto' => ucfirst((string) $m['tipo']) . ' já lançado (' . data_br($m['data']) . ')'];
            }
        }
    }
    return $out;
}

/** Acha a fatura de cartao em aberto cujo total e igual ao pagamento. Devolve a chave 'f:cartao:ym' ou null. */
function extrato_casar_fatura(float $valor, string $texto): ?string
{
    $iguais = array_values(array_filter(extrato_faturas_abertas(), function ($f) use ($valor) { return abs($f['total'] - $valor) < 0.01; }));
    if (count($iguais) === 1) {
        return $iguais[0]['cp'];
    }
    if (count($iguais) > 1) {
        $alvo = ' ' . norm_texto($texto) . ' ';
        $m = array_values(array_filter($iguais, function ($f) use ($alvo) {
            foreach (extrato_palavras($f['cartao']) as $w) {
                if (strpos($alvo, ' ' . $w . ' ') !== false) {
                    return true;
                }
            }
            return false;
        }));
        if (count($m) === 1) {
            return $m[0]['cp'];
        }
    }
    return null;
}

function extrato_categoria_id(?string $nome, string $tipo): ?int
{
    static $cache = [];
    if (!$nome) {
        return null;
    }
    $cache[$tipo] = $cache[$tipo] ?? categorias_do_perfil($tipo);
    return fatura_categoria_por_nome($nome, $cache[$tipo]);
}

/** O texto da movimentacao cita fatura, cartao ou um emissor de cartao (Bradescard, Itaucard, Nubank...)? */
function extrato_texto_emissor_cartao(string $texto): bool
{
    return preg_match('/\b(fatura|cartao|cartoes|\w*card|nubank|nu pagamentos|amex|american express)\b/', norm_texto($texto)) === 1;
}

/** Sugere o que fazer com uma linha. @return array{acao: string, cp: string} */
function extrato_sugerir_acao(array $r): array
{
    [$t, $id] = extrato_loc($r['loc']);
    $nat = $r['natureza'];
    $texto = $r['descricao'] . ' ' . ($r['contraparte_txt'] ?? '');
    if (!empty($r['par_loc'])) {
        return ['acao' => 'mover', 'cp' => $r['par_loc']];
    }
    if ($t === 'i') {
        if ($nat === 'rendimento') {
            $inv = q_one('SELECT indexador FROM investimentos WHERE id = ? AND perfil_id = ?', [$id, perfil_id()]);
            return ['acao' => ($inv && $inv['indexador'] === 'manual') ? 'rendimento' : 'ignorar', 'cp' => ''];
        }
        if ($nat === 'imposto_tarifa') {
            return ['acao' => 'ignorar', 'cp' => ''];
        }
        $cp = extrato_casar_local($texto, $r['loc'], 'c', extrato_loc_nome_puro($r['loc'])) ?? '';
        if ($cp !== '' && $cp[0] !== 'c') {
            $cp = '';
        }
        return ['acao' => 'mover', 'cp' => $cp];
    }
    if ($t !== 'c') {
        return ['acao' => 'ignorar', 'cp' => ''];
    }
    if ($nat === 'pagamento_fatura') {
        $f = $r['sentido'] === 'out' ? extrato_casar_fatura($r['valor'], $texto) : null;
        return $f ? ['acao' => 'fatura', 'cp' => $f] : ['acao' => 'ignorar', 'cp' => ''];
    }
    if (in_array($nat, ['aplicacao', 'resgate', 'transferencia'], true)) {
        $cp = extrato_casar_local($texto, $r['loc'], $nat === 'transferencia' ? 'c' : 'i', extrato_loc_nome_puro($r['loc']), $nat !== 'transferencia');
        if ($cp !== null && $nat !== 'transferencia' && $cp[0] !== 'i') {
            $cp = null; // aplicacao e resgate sao com um investimento cadastrado, nao com uma conta
        }
        if ($cp !== null) {
            return ['acao' => 'mover', 'cp' => $cp];
        }
        if ($nat !== 'transferencia') {
            return ['acao' => 'mover', 'cp' => '']; // aplicacao/resgate: o usuario escolhe o investimento
        }
    }
    if ($r['sentido'] === 'out' && in_array($nat, ['despesa', 'transferencia'], true) && extrato_texto_emissor_cartao($texto)) {
        // a IA nao marcou como pagamento de fatura (ex.: "PAGAMENTO DE BOLETO BANCO BRADESCARD"), mas o texto cita um emissor de cartao
        // e o valor e igual ao total de uma fatura em aberto: sugere pagar essa fatura (o usuario pode trocar a acao)
        $f = extrato_casar_fatura($r['valor'], $texto);
        if ($f) {
            return ['acao' => 'fatura', 'cp' => $f];
        }
    }
    if ($nat === 'receita' || $nat === 'rendimento' || ($nat === 'transferencia' && $r['sentido'] === 'in')) {
        return ['acao' => $r['sentido'] === 'in' ? 'receita' : 'despesa', 'cp' => ''];
    }
    return ['acao' => $r['sentido'] === 'out' ? 'despesa' : 'receita', 'cp' => ''];
}

/**
 * Valida a acao escolhida e devolve a operacao a executar ou o motivo de nao ser possivel.
 * @return array{op?: string, erro?: string, ...}
 */
function extrato_resolver(array $r, string $acao, string $cp): array
{
    [$tl, $il] = extrato_loc($r['loc']);
    $out = $r['sentido'] === 'out';
    switch ($acao) {
        case 'ignorar':
            return ['op' => 'ignorar'];
        case 'receita':
        case 'despesa':
            if ($tl !== 'c') {
                return ['erro' => 'Receita e despesa são lançadas em conta. Em extrato de investimento use aplicação/resgate ou rendimento.'];
            }
            if (($acao === 'despesa') !== $out) {
                return ['erro' => $out ? 'É uma saída: escolha Despesa ou Transferência.' : 'É uma entrada: escolha Receita ou Transferência.'];
            }
            return ['op' => $acao, 'conta' => $il, 'valor' => $r['valor']];
        case 'rendimento':
            if ($tl !== 'i' || $out) {
                return ['erro' => 'Rendimento é uma entrada no extrato de um investimento.'];
            }
            return ['op' => 'rendimento', 'inv' => $il, 'valor' => $r['valor']];
        case 'fatura':
            if ($tl !== 'c' || !$out || !preg_match('/^f:(\d+):(\d{4}-\d{2})$/', $cp, $m)) {
                return ['erro' => 'Pagamento de fatura: saída de uma conta; escolha a fatura em aberto.'];
            }
            return ['op' => 'fatura', 'conta' => $il, 'cartao' => (int) $m[1], 'ym' => $m[2], 'valor' => $r['valor']];
        case 'mover':
            [$tc, $ic] = extrato_loc($cp);
            if ($cp === $r['loc']) {
                return ['erro' => 'Origem e destino são o mesmo lugar.'];
            }
            $A = $out ? [$tl, $il] : [$tc, $ic];
            $B = $out ? [$tc, $ic] : [$tl, $il];
            $vOut = $r['valor_out'];
            $vIn = $r['valor_in'];
            if ($A[0] === 'c' && $B[0] === 'c') {
                return ['op' => 'transferir', 'de' => $A[1], 'para' => $B[1], 'valor' => $vOut];
            }
            if ($A[0] === 'c' && ($B[0] === 'i' || $B[0] === '')) {
                if ($B[0] === '') {
                    return ['erro' => 'Escolha o investimento de destino da aplicação.'];
                }
                return ['op' => 'aplicar', 'conta' => $A[1], 'inv' => $B[1], 'valor' => $vOut];
            }
            if ($A[0] === '' && $B[0] === 'c') {
                return ['erro' => 'Escolha a conta ou o investimento de origem.'];
            }
            if ($A[0] === 'i' && $B[0] === 'c') {
                return ['op' => 'resgatar', 'inv' => $A[1], 'conta' => $B[1], 'liquido' => $vIn];
            }
            if ($A[0] === 'i' && $B[0] === '') {
                return ['op' => 'resgatar', 'inv' => $A[1], 'conta' => 0, 'bruto' => $vOut];
            }
            if ($A[0] === '' && $B[0] === 'i') {
                return ['op' => 'aplicar', 'conta' => 0, 'inv' => $B[1], 'valor' => $vIn];
            }
            if ($A[0] === 'i' && $B[0] === 'i') {
                return ['erro' => 'Entre dois investimentos não é suportado: resgate para a conta e aplique no outro.'];
            }
            return ['erro' => 'Escolha a conta ou o investimento do outro lado.'];
    }
    return ['erro' => 'Ação inválida.'];
}

/**
 * Junta os arquivos, pareia transferencias e compara com o banco.
 * @param array $arquivos  lista de ['nome', 'meta', 'itens']
 * @param array $destinos  indice do arquivo => 'c:ID'|'i:ID'|''
 * @param array $over      chave da linha => ['acao' =>, 'cp' =>, 'cat' =>] (escolhas do usuario)
 * @param string $corte    AAAA-MM-DD: movimentacoes anteriores a esta data sao descartadas
 * @return array<int, array> linhas da revisao
 */
function extrato_montar(array $arquivos, array $destinos, array $over = [], string $corte = '', ?int &$repetidas = null): array
{
    $GLOBALS['FIN_EXTRATO_MEMO'] = []; // destinos e faturas em aberto: uma consulta por montagem, nao por linha
    $repetidas = 0;
    try {
        return extrato_montar_interno($arquivos, $destinos, $over, $corte, $repetidas);
    } finally {
        unset($GLOBALS['FIN_EXTRATO_MEMO']);
    }
}

/** Quais dos hashes ja estao gravados (uma consulta por lote, em vez de uma por linha). @return array<string,true> */
function extrato_hashes_existentes(array $hashes): array
{
    $out = [];
    $pid = perfil_id();
    foreach (array_chunk(array_values(array_unique(array_filter($hashes))), 400) as $lote) {
        $marcas = implode(',', array_fill(0, count($lote), '?'));
        $params = array_merge([$pid], $lote);
        foreach (q_all("SELECT hash_unico FROM lancamentos WHERE perfil_id = ? AND hash_unico IN ($marcas)", $params) as $r) {
            $out[$r['hash_unico']] = true;
        }
        foreach (q_all("SELECT hash_unico FROM extrato_hashes WHERE perfil_id = ? AND hash_unico IN ($marcas)", $params) as $r) {
            $out[$r['hash_unico']] = true;
        }
    }
    return $out;
}

function extrato_montar_interno(array $arquivos, array $destinos, array $over, string $corte, int &$repetidas = 0): array
{
    $plano = [];
    $vistos = [];
    foreach ($arquivos as $f => $a) {
        $loc = (string) ($destinos[$f] ?? '');
        $ocorr = [];
        foreach ($a['itens'] as $i => $x) {
            $h0 = extrato_hash($loc, $x, 0);
            $ocorr[$h0] = ($ocorr[$h0] ?? -1) + 1;
            if ($corte !== '' && $x['data'] < $corte) {
                continue; // fica de fora, mas conta nas ocorrencias para o hash das demais linhas nao mudar
            }
            $hash = extrato_hash($loc, $x, $ocorr[$h0]);
            if (isset($vistos[$hash])) {
                $repetidas++; // mesma movimentacao (mesmo destino, data, descricao, valor e ocorrencia) ja veio de outro arquivo da selecao
                continue;
            }
            $vistos[$hash] = true;
            $plano[] = ['f' => $f, 'i' => $i, 'loc' => $loc, 'data' => $x['data'], 'descricao' => $x['descricao'], 'valor' => abs($x['valor']),
                'sentido' => $x['valor'] > 0 ? 'in' : 'out', 'natureza' => $x['natureza'], 'contraparte_txt' => (string) ($x['contraparte'] ?? ''),
                'categoria_txt' => (string) ($x['categoria'] ?? ''), 'hash' => $hash];
        }
    }
    $pares = extrato_parear($plano);
    $existentes = extrato_hashes_existentes(array_column($plano, 'hash'));
    $consumidos = array_flip(array_values($pares));
    $destinosLista = extrato_destinos();
    $usados = [];
    $linhas = [];
    $duvidas = [];
    $posDuvida = [];
    foreach ($plano as $n => $x) {
        if (isset($consumidos[$n])) {
            continue;
        }
        $r = $x;
        $r['k'] = $x['f'] . '_' . $x['i'];
        $r['valor_out'] = $r['valor_in'] = $x['valor'];
        $r['data_in'] = $x['data'];
        $r['par_loc'] = '';
        $r['hashes'] = [$x['hash']];
        $parecidos = [];
        if (isset($pares[$n])) {
            $y = $plano[$pares[$n]];
            $r['par_loc'] = $y['loc'];
            $r['valor_in'] = $y['valor'];
            $r['data_in'] = $y['data'];
            $r['par_descricao'] = $y['descricao'];
            $r['hashes'][] = $y['hash'];
            $r['contraparte_txt'] = trim($r['contraparte_txt'] . ' ' . $y['contraparte_txt']);
        }
        $sug = extrato_sugerir_acao($r);
        $o = $over[$r['k']] ?? [];
        $acao = isset($o['acao']) && isset(EXTRATO_ACOES[$o['acao']]) ? $o['acao'] : $sug['acao'];
        $cp = (isset($o['cp']) && $o['cp'] !== '') ? (string) $o['cp'] : ($acao === $sug['acao'] ? $sug['cp'] : '');
        $r['acao'] = $acao;
        $r['cp'] = $cp;
        $tipoCat = $acao === 'receita' ? 'receita' : 'despesa';
        $r['categoria_id'] = array_key_exists('cat', $o) ? ((int) $o['cat'] ?: null) : (in_array($acao, ['receita', 'despesa'], true) ? extrato_categoria_id($x['categoria_txt'], $tipoCat) : null);
        $r['op'] = extrato_resolver($r, $acao, $cp);
        // situacao frente ao banco
        $r['status'] = 'novo';
        $r['parecido'] = '';
        foreach ($r['hashes'] as $h) {
            if ($h && isset($existentes[$h])) {
                $r['status'] = 'existe';
                $r['parecido'] = 'Já importado anteriormente';
                break;
            }
        }
        if ($r['status'] === 'novo' && $r['loc'] !== '') {
            $cands = extrato_candidatos($r['loc'], $r['sentido'], $r['valor'], $r['data'], $acao === 'rendimento', $usados);
            if ($r['par_loc'] !== '') {
                $cands = array_merge($cands, extrato_candidatos($r['par_loc'], 'in', $r['valor_in'], $r['data_in'], false, $usados));
            }
            foreach ($cands as &$c) {
                $c['score'] = $c['nome'] === null ? null : fatura_nome_similaridade($r['descricao'], $c['nome']);
            }
            unset($c);
            usort($cands, function ($p, $q) { return ($q['score'] ?? 0.5) <=> ($p['score'] ?? 0.5); });
            if ($cands && ($cands[0]['score'] === null || $cands[0]['score'] >= FATURA_NOME_CERTO)) {
                // mesmo valor, local e data com nome igual/semelhante (ou movimento sem nome): provavel, e "existe" quando o nome confere
                $usados[$cands[0]['k']] = true;
                $r['status'] = $cands[0]['score'] === null ? 'provavel' : 'existe';
                $r['parecido'] = $cands[0]['texto'];
            } elseif ($cands) {
                $duvidas[$n] = array_slice($cands, 0, 3);
            }
        }
        $r['loc_nome'] = extrato_loc_nome($r['loc'], $destinosLista);
        $r['par_nome'] = $r['par_loc'] !== '' ? extrato_loc_nome($r['par_loc'], $destinosLista) : '';
        $linhas[] = $r;
        if (isset($duvidas[$n])) {
            $posDuvida[$n] = count($linhas) - 1;
        }
    }
    if ($duvidas) {
        extrato_resolver_duvidas($linhas, $duvidas, $posDuvida, $usados);
    }
    usort($linhas, function ($a, $b) { return [$a['data'], $a['f'], $a['i']] <=> [$b['data'], $b['f'], $b['i']]; });
    return $linhas;
}

/**
 * Linhas cujo candidato tem valor/local/data iguais mas nome diferente: a IA decide numa unica chamada se e a mesma transacao.
 * Sim = "ja existe"; nao = segue como nova; sem resposta (IA indisponivel) = "possivel duplicado" com o melhor candidato.
 */
function extrato_resolver_duvidas(array &$linhas, array $duvidas, array $pos, array &$usados): void
{
    $pares = [];
    foreach ($duvidas as $n => $cands) {
        foreach ($cands as $c) {
            $r = $linhas[$pos[$n]];
            $pares[$n . ':' . $c['k']] = ['novo' => $r['descricao'], 'gravado' => (string) $c['nome'], 'valor' => (float) $r['valor'],
                'detalhe' => ($r['sentido'] === 'in' ? 'entrada' : 'saída') . ' em ' . data_br($r['data']) . ', mesma conta'];
        }
    }
    $veredito = ia_mesma_transacao($pares, 'Extrato bancário.');
    foreach ($duvidas as $n => $cands) {
        $achou = null;
        $semDecisao = false;
        foreach ($cands as $c) {
            $v = $veredito[$n . ':' . $c['k']] ?? null;
            if ($v === true && !isset($usados[$c['k']])) {
                $achou = $c;
                break;
            }
            $semDecisao = $semDecisao || $v === null;
        }
        $i = $pos[$n];
        if ($achou) {
            $usados[$achou['k']] = true;
            $linhas[$i]['status'] = 'existe';
            $linhas[$i]['parecido'] = $achou['texto'] . ' · confirmado pela IA';
        } elseif ($semDecisao) {
            $linhas[$i]['status'] = 'provavel';
            $linhas[$i]['parecido'] = $cands[0]['texto'];
        }
    }
}
