<?php
declare(strict_types=1);

/* =========================================================================
   ExtratoService: importacao de extratos (conta corrente ou investimento) em PDF (IA), OFX, CSV ou Excel.

   Fluxo: extrato_ler_arquivo (cada arquivo) -> extrato_montar (junta os arquivos, pareia transferencias entre extratos,
   compara com o banco e sugere o que cada linha e) -> usuario aprova -> extrato_aplicar.

   - Cada arquivo tem um DESTINO: uma conta ("c:ID") ou um investimento ("i:ID").
   - Valor do extrato: entrada (+) ou saida (-) do destino. A IA classifica a natureza de cada linha.
   - Uma saida de um destino e uma entrada em outro, de mesmo valor e datas proximas, viram UMA transferencia
     (conta -> conta, aplicacao conta -> investimento ou resgate investimento -> conta).
   - Resgate: o extrato da conta mostra o valor LIQUIDO; o bruto e calculado pelo motor de renda fixa.
   - O arquivo e a senha do PDF nunca sao guardados; so o JSON da revisao fica em uploads/tmp ate confirmar ou expirar.
   ========================================================================= */

const EXTRATO_NATUREZAS = ['receita', 'despesa', 'transferencia', 'aplicacao', 'resgate', 'rendimento', 'imposto_tarifa', 'pagamento_fatura'];
const EXTRATO_MAX_ITENS = 1500;
/** Segundos de leitura por IA num envio: depois disso, os arquivos que ainda nao comecaram a ser lidos voltam como falha (evita tela presa por varios minutos). */
const EXTRATO_ORCAMENTO_ENVIO = 240;
const EXTRATO_ACOES = [
    'receita' => 'Receita', 'despesa' => 'Despesa', 'mover' => 'Transferência / aplicação / resgate',
    'rendimento' => 'Rendimento do investimento', 'fatura' => 'Pagamento de fatura', 'ignorar' => 'Ignorar',
];

require_once __DIR__ . '/ExtratoLeituraService.php';
require_once __DIR__ . '/ExtratoConciliacaoService.php';

// ------------------------------------------------------------------------------------------------ destinos

/**
 * Durante extrato_montar, resultados que nao mudam entre as linhas (destinos, faturas em aberto) sao calculados uma vez
 * em vez de uma consulta por linha. Fora da montagem nao ha cache.
 */
function extrato_memo(string $chave, callable $fn)
{
    if (!isset($GLOBALS['FIN_EXTRATO_MEMO'])) {
        return $fn();
    }
    if (!array_key_exists($chave, $GLOBALS['FIN_EXTRATO_MEMO'])) {
        $GLOBALS['FIN_EXTRATO_MEMO'][$chave] = $fn();
    }
    return $GLOBALS['FIN_EXTRATO_MEMO'][$chave];
}

/** Destinos possiveis do extrato: contas e investimentos ativos. @return array<string, array{grupo: string, nome: string, instituicao: string}> */
function extrato_destinos(): array
{
    return extrato_memo('destinos', function () {
        return extrato_destinos_consultar();
    });
}

function extrato_destinos_consultar(): array
{
    $o = [];
    foreach (contas_do_perfil(true) as $c) {
        $o['c:' . $c['id']] = ['grupo' => 'Contas', 'nome' => (string) $c['nome'], 'instituicao' => ''];
    }
    foreach (q_all('SELECT id, nome, instituicao FROM investimentos WHERE perfil_id = ? AND ativo = 1 ORDER BY nome', [perfil_id()]) as $i) {
        $o['i:' . $i['id']] = ['grupo' => 'Investimentos', 'nome' => (string) $i['nome'], 'instituicao' => (string) ($i['instituicao'] ?? '')];
    }
    return $o;
}

/** HTML de <option> com os destinos agrupados (contas e investimentos) e, opcionalmente, as faturas em aberto. */
function extrato_opcoes_locais(?string $sel, string $vazio, bool $comFaturas = false): string
{
    $h = '<option value="">' . e($vazio) . '</option>';
    $grupos = [];
    foreach (extrato_destinos() as $k => $d) {
        $grupos[$d['grupo']][] = [$k, $d['nome']];
    }
    if ($comFaturas) {
        foreach (extrato_faturas_abertas() as $f) {
            $grupos['Faturas em aberto'][] = [$f['cp'], $f['rotulo']];
        }
    }
    foreach ($grupos as $g => $lista) {
        $h .= '<optgroup label="' . e($g) . '">';
        foreach ($lista as [$k, $n]) {
            $h .= '<option value="' . e($k) . '"' . ((string) $k === (string) $sel ? ' selected' : '') . '>' . e($n) . '</option>';
        }
        $h .= '</optgroup>';
    }
    return $h;
}

function extrato_loc(string $loc): array
{
    if (preg_match('/^([ci]):(\d+)$/', $loc, $m)) {
        return [$m[1], (int) $m[2]];
    }
    return ['', 0];
}

/** Nome do destino (sem rotulo) e do banco, usado para entender de qual banco e o extrato. */
function extrato_loc_nome_puro(string $loc): string
{
    $d = extrato_destinos();
    return isset($d[$loc]) ? $d[$loc]['nome'] . ' ' . $d[$loc]['instituicao'] : '';
}

function extrato_loc_nome(string $loc, ?array $destinos = null): string
{
    $destinos = $destinos ?? extrato_destinos();
    return isset($destinos[$loc]) ? ($loc[0] === 'i' ? 'Invest. ' : '') . $destinos[$loc]['nome'] : '—';
}

/** Palavras que identificam um cadastro (nome e instituicao), sem termos genericos nem numeros. */
function extrato_palavras(string $nome): array
{
    static $stop = ['conta', 'corrente', 'investimento', 'investimentos', 'cdb', 'rdb', 'cdi', 'banco', 'cofrinho', 'caixinha', 'poupanca',
        'fundo', 'fundos', 'lci', 'lca', 'renda', 'fixa', 'pagamento', 'de', 'do', 'da', 'dos', 'das', 'em', 'para', 'sa', 'ltda', 'cartao', 'fatura'];
    $p = [];
    foreach (explode(' ', norm_texto($nome)) as $w) {
        if (strlen($w) >= 2 && (!ctype_digit($w) || strlen($w) >= 3) && !in_array($w, $stop, true)) {
            $p[] = $w;
        }
    }
    return array_values(array_unique($p));
}

/**
 * Procura, no texto, uma conta/investimento do usuario (excluindo $excluir). Devolve a chave ('c:1'/'i:2') ou null se
 * nao houver correspondencia clara (nenhuma ou empate).
 * @param string $preferir 'c' | 'i' | '' : tipo preferido quando houver candidatos dos dois tipos
 */
function extrato_casar_local(string $texto, ?string $excluir, string $preferir = '', string $contexto = '', bool $contextoBasta = false): ?string
{
    $alvo = ' ' . norm_texto($texto) . ' ';
    $ctx = ' ' . norm_texto($contexto) . ' ';
    if (trim($alvo) === '' && trim($ctx) === '') {
        return null;
    }
    $pont = [];
    foreach (extrato_destinos() as $k => $d) {
        if ($k === $excluir) {
            continue;
        }
        $st = $sc = 0;
        foreach (extrato_palavras($d['nome'] . ' ' . $d['instituicao']) as $w) {
            if (strpos($alvo, ' ' . $w . ' ') !== false) {
                $st++;
            } elseif (strpos($ctx, ' ' . $w . ' ') !== false) {
                $sc++;
            }
        }
        // o banco do proprio extrato (contexto) so decide sozinho quando permitido (aplicacao/resgate: investimento do mesmo banco)
        if ($st > 0 || ($contextoBasta && $sc > 0 && ($preferir === '' || $k[0] === $preferir))) {
            $pont[$k] = $st * 10 + $sc;
        }
    }
    if (!$pont) {
        return null;
    }
    if ($preferir !== '') {
        $pref = array_filter($pont, function ($k) use ($preferir) { return $k[0] === $preferir; }, ARRAY_FILTER_USE_KEY);
        if ($pref) {
            $pont = $pref;
        }
    }
    arsort($pont);
    $chaves = array_keys($pont);
    if (count($chaves) > 1 && $pont[$chaves[0]] === $pont[$chaves[1]]) {
        return null;
    }
    return $chaves[0];
}

/** Sugere o destino de um arquivo pela instituicao/produto do extrato. */
function extrato_sugerir_destino(array $meta): string
{
    $texto = trim($meta['instituicao'] . ' ' . ($meta['produto'] ?? ''));
    $invest = $meta['tipo_extrato'] === 'investimento';
    $melhor = extrato_casar_local($texto, null, $invest ? 'i' : 'c');
    if ($melhor === null) {
        return '';
    }
    // extrato de conta nao pode ir para investimento (e vice-versa) por sugestao automatica
    return ($invest ? $melhor[0] === 'i' : $melhor[0] === 'c') ? $melhor : '';
}

/** Faturas de cartao em aberto (nao pagas e com valor). @return array<int, array{cp: string, cartao_id: int, ym: string, total: float, rotulo: string, cartao: string}> */
function extrato_faturas_abertas(): array
{
    return extrato_memo('faturas_abertas', function () {
        return extrato_faturas_abertas_consultar();
    });
}

function extrato_faturas_abertas_consultar(): array
{
    $out = [];
    foreach (cartoes_do_perfil(true) as $c) {
        foreach (faturas_do_cartao($c) as $f) {
            if (!$f['paga'] && $f['total'] > 0.004) {
                $out[] = ['cp' => 'f:' . $c['id'] . ':' . $f['mes'], 'cartao_id' => (int) $c['id'], 'ym' => $f['mes'], 'total' => $f['total'], 'cartao' => (string) $c['nome'],
                    'rotulo' => $c['nome'] . ' · ' . mes_label($f['mes']) . ' · ' . brl($f['total'])];
            }
        }
    }
    return $out;
}

// ------------------------------------------------------------------------------------------------ aplicacao

/** Bruto a resgatar para que o LIQUIDO (apos IR/IOF) seja $liquido. Devolve null quando e o resgate total. */
function extrato_bruto_do_liquido(int $invId, float $liquido, string $data): ?float
{
    return rf_bruto_do_liquido($invId, $liquido, $data);
}

function extrato_marcar_hashes(?int $lancId, array $hashes): void
{
    $lista = array_values(array_unique(array_filter(array_map('strval', $hashes), static function ($h) {
        return $h !== '';
    })));
    if (!$lista) {
        return;
    }
    $pid = perfil_id();
    if ($lancId) {
        q('UPDATE lancamentos SET hash_unico = ? WHERE id = ? AND perfil_id = ?', [$lista[0], $lancId, $pid]);
    }
    foreach ($lista as $h) {
        q_insert('INSERT INTO extrato_hashes (perfil_id, hash_unico) VALUES (?, ?)', [$pid, $h]);
    }
}

function extrato_marcar_hash(?int $lancId, string $hash): void
{
    extrato_marcar_hashes($lancId, $hash !== '' ? [$hash] : []);
}

/** Executa uma linha aprovada dentro de transacao atomica (hash_unico incluso). Devolve um texto curto do que foi feito. Lanca excecao em caso de erro. */
function extrato_executar(array $r): string
{
    $op = $r['op'];
    if (isset($op['erro'])) {
        throw new InvalidArgumentException($op['erro']);
    }
    $hoje = date('Y-m-d');
    $obs = 'Extrato';
    $hashes = (array) ($r['hashes'] ?? []);
    $desc = $r['descricao'];
    // Calcula bruto do resgate ANTES da transacao para nao manter transacao aberta durante eventual chamada HTTP ao BCB (indices_garantir)
    $brutoResgate = null;
    if ($op['op'] === 'resgatar' && !empty($op['conta'])) {
        $brutoResgate = extrato_bruto_do_liquido((int) $op['inv'], (float) $op['liquido'], (string) $r['data_in']);
    }
    $pdo = db();
    $iniciou = !$pdo->inTransaction();
    if ($iniciou) {
        $pdo->beginTransaction();
    }
    try {
        $rot = '';
        $lancId = null;
        switch ($op['op']) {
            case 'receita':
            case 'despesa':
                $ids = criar_lancamento_ids(['tipo' => $op['op'], 'descricao' => $desc, 'valor' => $op['valor'], 'data' => $r['data'], 'efetivado' => $r['data'] <= $hoje ? 1 : 0,
                    'conta_id' => $op['conta'], 'categoria_id' => $r['categoria_id'], 'observacao' => $obs]);
                $lancId = $ids[0];
                $rot = ucfirst($op['op']);
                break;
            case 'transferir':
                $ids = criar_lancamento_ids(['tipo' => 'transferencia', 'descricao' => $desc, 'valor' => $op['valor'], 'data' => $r['data'], 'efetivado' => $r['data'] <= $hoje ? 1 : 0,
                    'conta_id' => $op['de'], 'conta_destino_id' => $op['para'], 'observacao' => $obs]);
                $lancId = $ids[0];
                $rot = 'Transferência';
                break;
            case 'aplicar':
                $data = $op['conta'] ? $r['data'] : $r['data_in'];
                $lid = rf_aplicar((int) $op['conta'], (int) $op['inv'], $op['valor'], $data, $data <= $hoje, $obs);
                $lancId = $lid ?: null;
                $rot = 'Aplicação';
                break;
            case 'resgatar':
                $data = $r['data_in'];
                if ($op['conta']) {
                    $res = rf_resgatar((int) $op['inv'], (int) $op['conta'], $brutoResgate, $data, $data <= $hoje, $obs);
                    if (!empty($res['lancamento_id'])) {
                        // o extrato da conta e a referencia: o credito fica exatamente como o banco mostrou
                        q('UPDATE lancamentos SET valor = ? WHERE id = ? AND perfil_id = ?', [round((float) $op['liquido'], 2), $res['lancamento_id'], perfil_id()]);
                        $lancId = (int) $res['lancamento_id'];
                    }
                } else {
                    rf_resgatar((int) $op['inv'], 0, $op['bruto'], $r['data'], $r['data'] <= $hoje, $obs);
                }
                $rot = 'Resgate';
                break;
            case 'rendimento':
                if (!pertence_ao_perfil('investimentos', (int) $op['inv'])) {
                    throw new InvalidArgumentException('Investimento inválido.');
                }
                q_insert('INSERT INTO investimento_movs (investimento_id, data, tipo, valor, obs) VALUES (?,?,?,?,?)', [(int) $op['inv'], $r['data'], 'rendimento', $op['valor'], $obs]);
                $rot = 'Rendimento';
                break;
            case 'fatura':
                $valFat = isset($op['valor']) && (float) $op['valor'] > 0 ? (float) $op['valor'] : null;
                $lancId = pagar_fatura((int) $op['cartao'], (string) $op['ym'], (int) $op['conta'], $r['data'], $valFat);
                $rot = 'Pagamento de fatura';
                break;
        }
        extrato_marcar_hashes($lancId, $hashes);
        if ($iniciou) {
            $pdo->commit();
        }
        return $rot;
    } catch (Throwable $t) {
        if ($iniciou && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $t;
    }
}

/**
 * Aplica as linhas aprovadas (cada uma em sua transacao). @param array $linhas resultado de extrato_montar, ja filtrado
 * @return array{feitos: int, erros: string[], resumo: array<string,int>}
 */
function extrato_aplicar(array $linhas): array
{
    $res = ['feitos' => 0, 'erros' => [], 'resumo' => []];
    $mov = [];
    foreach ($linhas as $r) {
        $op = $r['op'] ?? [];
        if (($op['op'] ?? '') === 'ignorar') {
            continue;
        }
        try {
            $chave = null;
            $arqAtual = $r['arquivo'] ?? null;
            if (in_array($op['op'] ?? '', ['transferir', 'aplicar', 'resgatar'], true)) {
                // a mesma movimentacao entre dois lugares aparece nos dois extratos: nao lancar duas vezes
                $chave = implode('|', [$op['op'], $op['de'] ?? $op['conta'] ?? 0, $op['para'] ?? $op['inv'] ?? 0, $op['op'] === 'resgatar' ? ($op['conta'] ?? 0) : 0, round((float) ($op['valor'] ?? $op['liquido'] ?? $op['bruto'] ?? 0), 2)]);
                foreach ($mov[$chave] ?? [] as $reg) {
                    if ($arqAtual !== null && $reg['arquivo'] !== null && $arqAtual === $reg['arquivo']) {
                        continue; // duas movimentacoes identicas no mesmo arquivo sao distintas
                    }
                    if (extrato_dias_entre($reg['data'], $r['data']) <= 3) {
                        throw new InvalidArgumentException('Já lançado nesta importação (a mesma movimentação aparece nos dois extratos).');
                    }
                }
            }
            $rot = extrato_executar($r);
            if ($chave !== null) {
                $mov[$chave][] = ['data' => $r['data'], 'arquivo' => $arqAtual];
            }
            $res['feitos']++;
            $res['resumo'][$rot] = ($res['resumo'][$rot] ?? 0) + 1;
        } catch (Throwable $e) {
            $res['erros'][] = data_br($r['data']) . ' ' . mb_substr($r['descricao'], 0, 40) . ' (' . brl($r['valor']) . '): ' . $e->getMessage();
        }
    }
    return $res;
}

// ------------------------------------------------------------------------------------------------ posicoes (extrato de custodia)

/** Posicoes de investimentos dos arquivos (extrato de custodia), com o investimento sugerido pelo nome. */
function extrato_posicoes(array $arquivos): array
{
    $out = [];
    foreach ($arquivos as $f => $a) {
        foreach ($a['meta']['posicoes'] ?? [] as $i => $p) {
            // so sugere quando TODAS as palavras do produto estao no nome do investimento (ex.: "Turbo Croma")
            $pal = extrato_palavras($p['nome']);
            $cands = [];
            foreach (extrato_destinos() as $k => $dst) {
                if ($k[0] === 'i' && $pal && !array_diff($pal, extrato_palavras($dst['nome'] . ' ' . $dst['instituicao']))) {
                    $cands[] = (int) substr($k, 2);
                }
            }
            $out[] = $p + ['k' => $f . '_' . $i, 'data' => $a['meta']['data_posicao'] ?: date('Y-m-d'), 'arquivo' => $a['nome'],
                'sugestao' => count($cands) === 1 ? $cands[0] : 0];
        }
    }
    return $out;
}

/**
 * Aplica as posicoes aprovadas: investimento existente = reajuste do saldo BRUTO; "novo" = cria o investimento (CDI) com
 * a posicao inicial equivalente (IR estimado do extrato). @param array $itens cada um: posicao + 'inv' (id|'novo') + 'pct'
 * @return array{feitos: int, erros: string[]}
 */
function extrato_aplicar_posicoes(array $itens): array
{
    $res = ['feitos' => 0, 'erros' => []];
    foreach ($itens as $p) {
        try {
            if ($p['inv'] === 'novo') {
                $produto = stripos($p['tipo_ativo'], 'cdb') !== false ? 'cdb' : 'rdb';
                $nome = trim(($p['emissor'] !== '' ? $p['emissor'] . ' · ' : '') . $p['nome']);
                $pdo = db();
                $iniciou = !$pdo->inTransaction();
                if ($iniciou) {
                    $pdo->beginTransaction();
                }
                try {
                    $id = investimento_salvar(['nome' => $nome, 'produto' => $produto, 'instituicao' => $p['emissor'], 'indexador' => 'cdi',
                        'percentual_cdi' => $p['pct'] > 0 ? $p['pct'] : 100, 'liquidez' => 'diaria']);
                    rf_posicao_inicial($id, (float) $p['bruto'], $p['ir']);
                    if ($iniciou) {
                        $pdo->commit();
                    }
                } catch (Throwable $t) {
                    if ($iniciou && $pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $t;
                }
            } else {
                try {
                    rf_reajustar((int) $p['inv'], $p['bruto'], $p['data'], 'Posição do extrato de custódia', 'bruto');
                } catch (InvalidArgumentException $e) {
                    if (strpos($e->getMessage(), 'já é o saldo') === false) {
                        throw $e;
                    }
                }
            }
            $res['feitos']++;
        } catch (Throwable $e) {
            $res['erros'][] = $p['nome'] . ': ' . $e->getMessage();
        }
    }
    return $res;
}
