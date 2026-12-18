<?php
declare(strict_types=1);

/* =========================================================================
   ExtratoLeituraService: leitura, parsing (PDF via IA, OFX, CSV/XLSX) e normalizacao de extratos.
   Submodulo carregado pela fachada ExtratoService.php.
   ========================================================================= */

// ------------------------------------------------------------------------------------------------ leitura

function extrato_esquema(): array
{
    $texto = ['type' => 'STRING'];
    $textoNull = ['type' => 'STRING', 'nullable' => true];
    $numNull = ['type' => 'NUMBER', 'nullable' => true];
    return [
        'type' => 'OBJECT',
        'properties' => [
            'instituicao' => $texto, 'tipo_extrato' => ['type' => 'STRING', 'enum' => ['conta_corrente', 'investimento']],
            'produto' => $textoNull, 'agencia' => $textoNull, 'conta' => $textoNull,
            'periodo_inicio' => $textoNull, 'periodo_fim' => $textoNull, 'saldo_inicial' => $numNull, 'saldo_final' => $numNull,
            'observacoes' => $textoNull, 'data_posicao' => $textoNull,
            'posicoes' => ['type' => 'ARRAY', 'items' => [
                'type' => 'OBJECT',
                'properties' => ['nome' => $texto, 'tipo_ativo' => $textoNull, 'emissor' => $textoNull, 'saldo_bruto' => ['type' => 'NUMBER'],
                    'ir' => $numNull, 'iof' => $numNull, 'saldo_liquido' => $numNull],
                'required' => ['nome', 'saldo_bruto'],
            ]],
            'lancamentos' => [
                'type' => 'ARRAY',
                'items' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'data' => $texto, 'descricao' => $texto, 'valor' => ['type' => 'NUMBER'],
                        'natureza' => ['type' => 'STRING', 'enum' => EXTRATO_NATUREZAS],
                        'contraparte' => $textoNull, 'categoria' => $textoNull,
                    ],
                    'required' => ['data', 'descricao', 'valor', 'natureza'],
                ],
            ],
        ],
        'required' => ['instituicao', 'tipo_extrato', 'lancamentos'],
    ];
}

function extrato_esquema_classificacao(): array
{
    return [
        'type' => 'OBJECT',
        'properties' => ['itens' => ['type' => 'ARRAY', 'items' => [
            'type' => 'OBJECT',
            'properties' => [
                'i' => ['type' => 'INTEGER'], 'natureza' => ['type' => 'STRING', 'enum' => EXTRATO_NATUREZAS],
                'contraparte' => ['type' => 'STRING', 'nullable' => true], 'categoria' => ['type' => 'STRING', 'nullable' => true],
            ],
            'required' => ['i', 'natureza'],
        ]]],
        'required' => ['itens'],
    ];
}

/** Nomes das contas, investimentos e categorias do usuario, para a IA usar exatamente os mesmos nomes. */
function extrato_contexto_ia(): array
{
    return [
        'contas' => array_column(contas_do_perfil(true), 'nome'),
        'investimentos' => array_column(q_all('SELECT nome FROM investimentos WHERE perfil_id = ? AND ativo = 1 ORDER BY nome', [perfil_id()]), 'nome'),
        'cartoes' => array_column(cartoes_do_perfil(true), 'nome'),
        'cat_despesa' => array_values(array_unique(array_column(categorias_do_perfil('despesa'), 'nome'))),
        'cat_receita' => array_values(array_unique(array_column(categorias_do_perfil('receita'), 'nome'))),
    ];
}

function extrato_regras_ia(array $ctx): string
{
    return "Regras de classificação (natureza) de cada movimentação:\n"
        . "- receita: dinheiro que entrou de terceiros (salário, pix recebido, depósito, reembolso, venda).\n"
        . "- despesa: dinheiro que saiu para terceiros (compra no débito, pix enviado, boleto, saque, pagamento de conta).\n"
        . "- transferencia: movimentação entre contas do próprio usuário (TED/DOC/PIX para si mesmo, ou entre bancos dele). Se a descrição traz o NOME DO PRÓPRIO TITULAR do extrato, é transferência entre contas dele; contraparte só deve ser preenchida se o banco do outro lado estiver explícito (nunca o mesmo banco do extrato); senão null.\n"
        . "- aplicacao: dinheiro que sai da conta para um investimento (CDB, RDB, cofrinho, caixinha, fundo, poupança, tesouro) ou, no extrato do investimento, o aporte recebido.\n"
        . "- resgate: dinheiro que volta de um investimento para a conta, ou, no extrato do investimento, a saída do resgate.\n"
        . "- rendimento: juros/rendimento creditados (conta remunerada, cofrinho, CDB). No extrato de investimento é o ganho diário/mensal.\n"
        . "- imposto_tarifa: IR, IOF e tarifas bancárias (inclusive IR/IOF retidos em resgates).\n"
        . "- pagamento_fatura: pagamento da fatura do cartão de crédito debitado da conta. Inclui débito automático de fatura e boleto pago a emissor de cartão (ex.: 'PAGAMENTO DE BOLETO BANCO BRADESCARD', Itaucard, Santander Cartões), mesmo sem a palavra 'fatura'.\n"
        . "- contraparte: quem está do outro lado, quando identificável (nome da pessoa, empresa ou banco, por exemplo 'Itaú', 'Nubank', 'BV'). "
        . "Se o outro lado for uma conta, investimento ou cartão do usuário, use EXATAMENTE o nome da lista abaixo.\n"
        . 'Contas do usuário: ' . ($ctx['contas'] ? implode(', ', $ctx['contas']) : '(nenhuma)') . "\n"
        . 'Investimentos do usuário: ' . ($ctx['investimentos'] ? implode(', ', $ctx['investimentos']) : '(nenhum)') . "\n"
        . 'Cartões do usuário: ' . ($ctx['cartoes'] ? implode(', ', $ctx['cartoes']) : '(nenhum)') . "\n"
        . "- categoria: escolha UMA categoria da lista que melhor descreve a movimentação (despesas e receitas comuns), ou null.\n"
        . 'Categorias de despesa: ' . ($ctx['cat_despesa'] ? implode(', ', $ctx['cat_despesa']) : '(nenhuma)') . "\n"
        . 'Categorias de receita: ' . ($ctx['cat_receita'] ? implode(', ', $ctx['cat_receita']) : '(nenhuma)') . "\n";
}

function extrato_prompt_leitura(array $ctx): string
{
    return "Você extrai dados de extratos bancários brasileiros (conta corrente ou investimento) e responde SOMENTE com JSON no esquema pedido.\n"
        . "- instituicao: banco/instituição (ex.: Itaú, Nubank, BV, PicPay, Sicredi). tipo_extrato: conta_corrente ou investimento (CDB, RDB, cofrinho, caixinha, fundos, renda fixa). produto: nome do produto, se houver. agencia e conta: como aparecem, se houver.\n"
        . "- periodo_inicio, periodo_fim, saldo_inicial e saldo_final do período, quando o extrato informar (datas em AAAA-MM-DD).\n"
        . "- posicoes: SOMENTE para extratos de custódia/posição de investimentos (saldo por produto, sem movimentações): uma entrada por caixinha/ativo com nome (ex.: 'Turbo Croma'), tipo_ativo (ex.: RDB, CDB), emissor, saldo_bruto, ir e iof estimados e saldo_liquido; data_posicao em AAAA-MM-DD. Nesse caso lancamentos fica vazio. Em extratos com movimentações, posicoes fica vazio.\n"
        . "- saldo_inicial e saldo_final: use null quando o extrato não informar; não invente 0.\n"
        . "- lancamentos: UMA linha por movimentação. NÃO inclua linhas de saldo (saldo anterior, saldo do dia, saldo final), totais ou resumos.\n"
        . "- data: AAAA-MM-DD; se o extrato mostra só dia/mês, infira o ano pelo período.\n"
        . "- valor: número decimal com ponto, em reais, COM SINAL: entrada no destino = positivo, saída = negativo. Em extrato de investimento, aplicação/aporte e rendimento são positivos; resgate e impostos são negativos.\n"
        . "- descricao: o texto da movimentação como aparece, sem inventar.\n"
        . "- Os valores podem estar em colunas separadas da descrição: associe cada valor à sua linha pela posição visual.\n"
        . "- AUTOCONFERÊNCIA: saldo_inicial + soma dos valores deve ser igual ao saldo_final; releia e corrija antes de responder se não bater.\n"
        . extrato_regras_ia($ctx)
        . '- observacoes: avisos relevantes (ex.: itens ilegíveis); senão nulo.';
}

function extrato_ia_configurada(): bool
{
    return isset($GLOBALS['FIN_IA_MOCK']) || trim((string) getenv('GEMINI_API_KEY')) !== '';
}

/** Le um extrato em PDF com a IA. */
function extrato_ia_pdf(string $pdfPath, array $ctx): array
{
    fatura_pdf_chave_ia_ou_mock();
    $conteudo = (string) file_get_contents($pdfPath);
    if ($conteudo === '' || strncmp($conteudo, '%PDF', 4) !== 0) {
        throw new InvalidArgumentException('O arquivo enviado não é um PDF válido.');
    }
    return ia_gemini_json([
        ['text' => extrato_prompt_leitura($ctx)],
        ['inline_data' => ['mime_type' => 'application/pdf', 'data' => base64_encode($conteudo)]],
    ], extrato_esquema(), 'lancamentos', 'Não foi possível ler o extrato com a IA');
}

/** Le um extrato em formato tabular (CSV/Excel) enviado como texto. */
function extrato_ia_texto(string $texto, array $ctx): array
{
    fatura_pdf_chave_ia_ou_mock();
    return ia_gemini_json([
        ['text' => extrato_prompt_leitura($ctx)],
        ['text' => "Conteúdo do arquivo (colunas separadas por ' | '):\n" . $texto],
    ], extrato_esquema(), 'lancamentos', 'Não foi possível ler o extrato com a IA');
}

/** Converte CSV/Excel em texto tabular para a IA (limitado). */
function extrato_tabela_como_texto(string $caminho, string $ext, array &$avisos = []): string
{
    if ($ext === 'xlsx') {
        $linhas = [];
        foreach (XlsxReader::ler($caminho) as $aba => $rows) {
            foreach ($rows as $r) {
                $linhas[] = $r;
            }
        }
    } else {
        $linhas = importar_ler_csv($caminho);
    }
    if (count($linhas) > 2500) {
        $avisos[] = 'O arquivo possui mais de 2.500 linhas; apenas as primeiras 2.500 foram consideradas.';
    }
    $out = [];
    foreach (array_slice($linhas, 0, 2500) as $r) {
        $l = trim(implode(' | ', array_map('trim', $r)), " |\t");
        if ($l !== '') {
            $out[] = $l;
        }
    }
    $txt = implode("\n", $out);
    if ($txt === '') {
        throw new InvalidArgumentException('O arquivo está vazio.');
    }
    if (mb_strlen($txt) > 250000) {
        $avisos[] = 'O conteúdo do arquivo excedeu o limite de texto e foi truncado.';
    }
    return mb_substr($txt, 0, 250000);
}

/** Le um OFX (SGML ou XML): conta, saldo e transacoes. Sem IA. @return array{meta: array, itens: array} */
function extrato_parse_ofx(string $texto): array
{
    if (!mb_check_encoding($texto, 'UTF-8')) {
        $texto = mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');
    }
    $campo = function (string $bloco, string $tag): string {
        return preg_match('/<' . $tag . '>\s*([^<\r\n]*)/i', $bloco, $m) ? trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8')) : '';
    };
    $meta = ['instituicao' => $campo($texto, 'ORG'), 'tipo_extrato' => stripos($texto, '<INVSTMTMSGSRSV1') !== false ? 'investimento' : 'conta_corrente',
        'produto' => '', 'agencia' => $campo($texto, 'BRANCHID'), 'conta' => $campo($texto, 'ACCTID'),
        'periodo_inicio' => null, 'periodo_fim' => null, 'saldo_inicial' => null, 'saldo_final' => null];
    if ($meta['instituicao'] === '') {
        $meta['instituicao'] = $campo($texto, 'BANKID');
    }
    if (preg_match('/<LEDGERBAL>(.*?)(?:<\/LEDGERBAL>|(?=<AVAILBAL>|<\/BANKMSGSRSV1>|<\/CCSTMTRS>|<\/STMTRS>|$))/is', $texto, $m) && $campo($m[1], 'BALAMT') !== '') {
        $meta['saldo_final'] = round(parse_valor($campo($m[1], 'BALAMT')), 2);
    }
    $itens = [];
    if (preg_match_all('/<STMTTRN>(.*?)(?:<\/STMTTRN>|(?=<STMTTRN>|<\/BANKTRANLIST>|<\/INVTRANLIST>|$))/is', $texto, $blocos)) {
        foreach ($blocos[1] as $b) {
            $dt = preg_replace('/\D/', '', $campo($b, 'DTPOSTED'));
            $data = strlen($dt) >= 8 ? substr($dt, 0, 4) . '-' . substr($dt, 4, 2) . '-' . substr($dt, 6, 2) : '';
            $valor = round(parse_valor($campo($b, 'TRNAMT')), 2);
            $desc = $campo($b, 'MEMO') !== '' ? $campo($b, 'MEMO') : $campo($b, 'NAME');
            $fitid = $campo($b, 'FITID');
            if ($data === '' || $valor == 0.0) {
                continue;
            }
            $itens[] = [
                'data' => $data, 'descricao' => $desc, 'valor' => $valor,
                'natureza' => $valor > 0 ? 'receita' : 'despesa', 'contraparte' => null, 'categoria' => null,
                'fitid' => $fitid !== '' ? $fitid : null,
            ];
        }
    }
    if (!$itens) {
        throw new InvalidArgumentException('Nenhuma transação encontrada no arquivo OFX.');
    }
    $datas = array_column($itens, 'data');
    $meta['periodo_inicio'] = min($datas);
    $meta['periodo_fim'] = max($datas);
    return ['meta' => $meta, 'itens' => $itens];
}

/** Classifica itens ja lidos (OFX) com a IA; sem IA, mantem a natureza pelo sinal. Devolve o aviso, se houver. */
function extrato_classificar(array &$itens, array $meta, array $ctx): ?string
{
    if (!extrato_ia_configurada()) {
        return 'IA não configurada: as linhas foram classificadas só pelo sinal (entrada/saída). Ajuste na revisão.';
    }
    $lista = [];
    foreach ($itens as $i => $x) {
        $lista[] = ['i' => $i, 'data' => $x['data'], 'descricao' => $x['descricao'], 'valor' => $x['valor']];
    }
    try {
        $r = ia_gemini_json([
            ['text' => 'Classifique cada movimentação de um extrato de ' . ($meta['tipo_extrato'] === 'investimento' ? 'investimento' : 'conta corrente')
                . ' (' . $meta['instituicao'] . "). Valor positivo = entrada, negativo = saída. Responda SOMENTE com JSON no esquema.\n" . extrato_regras_ia($ctx)],
            ['text' => json_encode($lista, JSON_UNESCAPED_UNICODE)],
        ], extrato_esquema_classificacao(), 'itens', 'Não foi possível classificar as linhas com a IA');
    } catch (RuntimeException $e) {
        return $e->getMessage() . ' As linhas foram classificadas só pelo sinal.';
    }
    foreach ((array) $r['itens'] as $c) {
        $i = (int) ($c['i'] ?? -1);
        if (isset($itens[$i]) && in_array($c['natureza'] ?? '', EXTRATO_NATUREZAS, true)) {
            $itens[$i]['natureza'] = $c['natureza'];
            $itens[$i]['contraparte'] = isset($c['contraparte']) ? trim((string) $c['contraparte']) : null;
            $itens[$i]['categoria'] = isset($c['categoria']) ? trim((string) $c['categoria']) : null;
        }
    }
    return null;
}

/**
 * Valida e normaliza a resposta da IA (ou do OFX). @return array{meta: array, itens: array, avisos: array}
 */
function extrato_normalizar(array $d): array
{
    $avisos = [];
    $itens = [];
    $brutos = (array) ($d['lancamentos'] ?? $d['itens'] ?? []);
    if (count($brutos) > EXTRATO_MAX_ITENS) {
        $avisos[] = 'O extrato possui mais de ' . EXTRATO_MAX_ITENS . ' lançamentos; apenas os primeiros ' . EXTRATO_MAX_ITENS . ' foram considerados.';
    }
    foreach (array_slice($brutos, 0, EXTRATO_MAX_ITENS) as $n => $x) {
        $data = parse_data($x['data'] ?? '');
        $valor = round((float) ($x['valor'] ?? 0), 2);
        $desc = trim((string) ($x['descricao'] ?? ''));
        if (!$data || $desc === '' || $valor == 0.0) {
            $avisos[] = 'Linha ' . ($n + 1) . ' ignorada (dados incompletos).';
            continue;
        }
        if (preg_match('/^\s*(saldo|sdo)\b/iu', $desc) || preg_match('/^\s*total\b/iu', $desc)) {
            continue; // linhas de saldo/total nao sao movimentacao
        }
        $nat = in_array($x['natureza'] ?? '', EXTRATO_NATUREZAS, true) ? $x['natureza'] : ($valor > 0 ? 'receita' : 'despesa');
        // IR/IOF retidos no resgate: o sistema calcula o imposto; nao e um resgate nem uma despesa a mais
        if ($valor < 0 && in_array($nat, ['resgate', 'despesa', 'transferencia'], true) && preg_match('/^\s*(ir|irrf|iof|imposto)(?![\p{L}\d])/iu', $desc)) {
            $nat = 'imposto_tarifa';
        }
        $itens[] = ['data' => $data, 'descricao' => mb_substr($desc, 0, 160), 'valor' => $valor, 'natureza' => $nat,
            'contraparte' => ($c = trim((string) ($x['contraparte'] ?? ''))) !== '' ? mb_substr($c, 0, 80) : null,
            'categoria' => ($c = trim((string) ($x['categoria'] ?? ''))) !== '' ? mb_substr($c, 0, 80) : null];
    }
    $posicoes = [];
    foreach (array_slice((array) ($d['posicoes'] ?? []), 0, 100) as $x) {
        $nome = trim((string) ($x['nome'] ?? ''));
        $bruto = round((float) ($x['saldo_bruto'] ?? 0), 2);
        if ($nome === '' || $bruto <= 0) {
            continue;
        }
        $posicoes[] = ['nome' => mb_substr($nome, 0, 100), 'tipo_ativo' => trim((string) ($x['tipo_ativo'] ?? '')), 'emissor' => trim((string) ($x['emissor'] ?? '')),
            'bruto' => $bruto, 'ir' => isset($x['ir']) && $x['ir'] !== null ? round((float) $x['ir'], 2) : null,
            'iof' => isset($x['iof']) && $x['iof'] !== null ? round((float) $x['iof'], 2) : null,
            'liquido' => isset($x['saldo_liquido']) && $x['saldo_liquido'] !== null ? round((float) $x['saldo_liquido'], 2) : null];
    }
    if (!$itens && !$posicoes) {
        throw new RuntimeException('Nenhuma movimentação nem posição de investimento foi encontrada no extrato.');
    }
    $meta = $d['meta'] ?? [
        'instituicao' => trim((string) ($d['instituicao'] ?? '')), 'tipo_extrato' => ($d['tipo_extrato'] ?? '') === 'investimento' ? 'investimento' : 'conta_corrente',
        'produto' => trim((string) ($d['produto'] ?? '')), 'agencia' => trim((string) ($d['agencia'] ?? '')), 'conta' => trim((string) ($d['conta'] ?? '')),
        'periodo_inicio' => parse_data($d['periodo_inicio'] ?? ''), 'periodo_fim' => parse_data($d['periodo_fim'] ?? ''),
        'saldo_inicial' => isset($d['saldo_inicial']) && $d['saldo_inicial'] !== null ? round((float) $d['saldo_inicial'], 2) : null,
        'saldo_final' => isset($d['saldo_final']) && $d['saldo_final'] !== null ? round((float) $d['saldo_final'], 2) : null,
    ];
    $meta['posicoes'] = $posicoes;
    $meta['data_posicao'] = parse_data($d['data_posicao'] ?? '') ?: ($meta['periodo_fim'] ?? null);
    $soma = round(array_sum(array_column($itens, 'valor')), 2);
    $meta['soma'] = $soma;
    $meta['entradas'] = round(array_sum(array_filter(array_column($itens, 'valor'), function ($v) { return $v > 0; })), 2);
    $meta['saidas'] = round(abs(array_sum(array_filter(array_column($itens, 'valor'), function ($v) { return $v < 0; }))), 2);
    $meta['modelo'] = $d['_modelo'] ?? '';
    if ($itens && $meta['saldo_inicial'] !== null && $meta['saldo_final'] !== null) {
        $dif = round($meta['saldo_final'] - $meta['saldo_inicial'] - $soma, 2);
        $meta['diferenca'] = $dif;
        if (abs($dif) >= 0.01) {
            $avisos[] = 'A soma das movimentações (' . brl($soma) . ') difere da variação de saldo do extrato (' . brl($meta['saldo_final'] - $meta['saldo_inicial']) . ') em ' . brl($dif) . '. Confira os valores.';
        }
    }
    if (!empty($d['observacoes'])) {
        $avisos[] = 'IA: ' . mb_substr((string) $d['observacoes'], 0, 200);
    }
    usort($itens, function ($a, $b) { return strcmp($a['data'], $b['data']); });
    if (!$itens) {
        $meta['periodo_inicio'] = $meta['periodo_fim'] = $meta['data_posicao'];
    }
    return ['meta' => $meta, 'itens' => $itens, 'avisos' => $avisos];
}

/** Fluxo completo de um arquivo: desprotege, le (IA/OFX) e normaliza. @return array{meta, itens, avisos, nome} */
function extrato_ler_arquivo(string $caminho, string $nomeOriginal, string $senha = ''): array
{
    $ext = strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION));
    $ctx = extrato_contexto_ia();
    $avisoIa = null;
    if ($ext === 'pdf') {
        $tmp = [];
        try {
            $legivel = fatura_pdf_desproteger($caminho, $senha, $tmp);
            $r = extrato_normalizar(extrato_ia_pdf($legivel, $ctx));
        } finally {
            foreach ($tmp as $t) {
                @unlink($t);
            }
        }
    } elseif ($ext === 'ofx') {
        $o = extrato_parse_ofx((string) file_get_contents($caminho));
        $avisoIa = extrato_classificar($o['itens'], $o['meta'], $ctx);
        $r = extrato_normalizar(['meta' => $o['meta'], 'itens' => $o['itens']]);
    } elseif (in_array($ext, ['csv', 'txt', 'xlsx'], true)) {
        $avisosTxt = [];
        $r = extrato_normalizar(extrato_ia_texto(extrato_tabela_como_texto($caminho, $ext, $avisosTxt), $ctx));
        if ($avisosTxt) {
            $r['avisos'] = array_merge($avisosTxt, $r['avisos']);
        }
    } elseif ($ext === 'xls') {
        throw new InvalidArgumentException('Arquivos .xls (Excel antigo) não são lidos. Salve como .xlsx ou .csv.');
    } else {
        throw new InvalidArgumentException('Formato não suportado. Envie PDF, OFX, CSV ou Excel (.xlsx).');
    }
    if ($avisoIa) {
        $r['avisos'][] = $avisoIa;
    }
    $r['nome'] = basename($nomeOriginal);
    return $r;
}
