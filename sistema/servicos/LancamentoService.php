<?php
declare(strict_types=1);

/* LancamentoService: Receitas, despesas e transferencias: validacao, repeticao/parcelas, edicao e exclusao. */

/**
 * Valida e normaliza os dados de um lancamento. Lanca InvalidArgumentException se algo for invalido.
 * Entrada: tipo, descricao, valor (positivo), data, efetivado, conta_id, conta_destino_id, cartao_id, categoria_id, tags.
 */
function validar_lancamento(array $d): array
{
    $tipo = (string) ($d['tipo'] ?? '');
    if (!in_array($tipo, ['receita', 'despesa', 'transferencia'], true)) {
        throw new InvalidArgumentException('Tipo de lançamento inválido.');
    }
    $desc = trim((string) ($d['descricao'] ?? ''));
    if ($desc === '') {
        throw new InvalidArgumentException('Informe a descrição.');
    }
    $desc = mb_substr($desc, 0, 160);
    $valor = round(abs(parse_valor($d['valor'] ?? 0)), 2);
    if ($valor <= 0) {
        throw new InvalidArgumentException('Informe um valor maior que zero.');
    }
    $data = parse_data($d['data'] ?? '');
    if (!$data) {
        throw new InvalidArgumentException('Data inválida.');
    }

    $conta = !empty($d['conta_id']) ? (int) $d['conta_id'] : null;
    $destino = !empty($d['conta_destino_id']) ? (int) $d['conta_destino_id'] : null;
    $cartao = !empty($d['cartao_id']) ? (int) $d['cartao_id'] : null;
    $cat = !empty($d['categoria_id']) ? (int) $d['categoria_id'] : null;

    if ($conta && !pertence_ao_perfil('contas', $conta)) {
        throw new InvalidArgumentException('Conta inválida.');
    }
    if ($destino && !pertence_ao_perfil('contas', $destino)) {
        throw new InvalidArgumentException('Conta de destino inválida.');
    }
    $tipoCat = $cat ? q_val('SELECT tipo FROM categorias WHERE id = ? AND perfil_id = ?', [$cat, perfil_id()]) : null;
    if ($cat && !$tipoCat) {
        throw new InvalidArgumentException('Categoria inválida.');
    }
    $cartaoRow = null;
    if ($cartao) {
        $cartaoRow = q_one('SELECT * FROM cartoes WHERE id = ? AND perfil_id = ?', [$cartao, perfil_id()]);
        if (!$cartaoRow) {
            throw new InvalidArgumentException('Cartão inválido.');
        }
    }

    if ($tipo === 'receita' && !$conta) {
        throw new InvalidArgumentException('Selecione a conta que recebe a receita.');
    }
    if ($tipo === 'despesa' && !$conta && !$cartao) {
        throw new InvalidArgumentException('Selecione a conta ou o cartão da despesa.');
    }
    if ($tipo === 'despesa' && $cartao) {
        $conta = null;
    }
    if ($tipo === 'transferencia') {
        if (!$conta || !$destino || $conta === $destino) {
            throw new InvalidArgumentException('Escolha duas contas diferentes para a transferência.');
        }
        $cartao = $cartaoRow = $cat = null;
    } else {
        $destino = null;
    }
    if ($tipo === 'receita') {
        $cartao = $cartaoRow = null;
    }
    if ($cat && $tipoCat !== $tipo) {
        throw new InvalidArgumentException('A categoria escolhida é de ' . $tipoCat . ' e o lançamento é de ' . $tipo . '.');
    }

    $faturaBruta = trim((string) ($d['fatura_mes'] ?? ''));
    if ($faturaBruta !== '' && !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $faturaBruta)) {
        throw new InvalidArgumentException('Mês de fatura inválido.');
    }
    $faturaManual = $faturaBruta !== '' ? $faturaBruta : null;
    $obs = mb_substr(trim((string) ($d['observacao'] ?? '')), 0, 255);
    $tags = mb_substr(trim((string) ($d['tags'] ?? '')), 0, 255);

    return [
        'fatura_mes' => $cartaoRow ? $faturaManual : null,
        'tipo' => $tipo, 'descricao' => $desc, 'valor' => $valor, 'data' => $data, 'conta_id' => $conta,
        'conta_destino_id' => $destino, 'cartao_id' => $cartao, 'cartao' => $cartaoRow, 'categoria_id' => $cat,
        'observacao' => $obs !== '' ? $obs : null,
        'tags' => $tags !== '' ? $tags : null, 'efetivado' => !empty($d['efetivado']) && !$cartao ? 1 : 0,
    ];
}

/** Grava um lancamento (com repeticao fixa/parcelada). Retorna a quantidade criada. */
function criar_lancamento(array $d): int
{
    return count(criar_lancamento_ids($d));
}

/** Como criar_lancamento, mas devolve os IDs criados. Adicional: repeticao (unico|fixa|parcelado), qtd, periodo (dia|semana|mes|ano). */
function criar_lancamento_ids(array $d): array
{
    $v = validar_lancamento($d);
    ['tipo' => $tipo, 'descricao' => $desc, 'valor' => $valor, 'data' => $data, 'conta_id' => $conta,
        'conta_destino_id' => $destino, 'cartao_id' => $cartao, 'cartao' => $cartaoRow, 'categoria_id' => $cat,
        'tags' => $tags, 'efetivado' => $efetivado, 'fatura_mes' => $faturaManual, 'observacao' => $obs] = $v;
    $periodo = (string) ($d['periodo'] ?? 'mes');
    $periodo = in_array($periodo, ['dia', 'semana', 'mes', 'ano'], true) ? $periodo : 'mes';
    $ids = [];
    $rep = (string) ($d['repeticao'] ?? 'unico');
    if (!in_array($rep, ['unico', 'fixa', 'parcelado'], true)) {
        throw new InvalidArgumentException('Tipo de repetição inválido.');
    }
    $qtd = max(1, min(480, (int) ($d['qtd'] ?? 1)));
    if ($rep === 'unico') {
        $qtd = 1;
    }
    // fixa sem quantidade = sem fim: gera ate o horizonte e o sistema estende sozinho (ver recorrencias_estender)
    $infinita = $rep === 'fixa' && (int) ($d['qtd'] ?? 0) < 2;
    if ($infinita) {
        $limite = add_meses(date('Y-m-d'), RECORRENCIA_HORIZONTE_MESES);
        $qtd = 1;
        while ($qtd < RECORRENCIA_MAX_POR_SERIE && add_periodo($data, $qtd, $periodo) <= $limite) {
            $qtd++;
        }
    }
    $grupo = $qtd > 1 || $infinita ? bin2hex(random_bytes(8)) : null;

    $valores = array_fill(0, $qtd, $valor);
    if ($rep === 'parcelado' && $qtd > 1) {
        $centavos = (int) round($valor * 100);
        $base = intdiv($centavos, $qtd);
        if ($base <= 0) {
            throw new InvalidArgumentException('O valor total é pequeno demais para dividir em ' . $qtd . ' parcelas.');
        }
        $resto = $centavos - $base * $qtd;
        foreach ($valores as $i => $_) {
            $valores[$i] = ($base + ($i === 0 ? $resto : 0)) / 100;
        }
    }

    if ((int) q_val('SELECT COUNT(*) FROM lancamentos WHERE perfil_id = ?', [perfil_id()]) + $qtd > LANCAMENTOS_MAX_POR_PERFIL) {
        throw new InvalidArgumentException('Limite de ' . number_format(LANCAMENTOS_MAX_POR_PERFIL, 0, ',', '.') . ' lançamentos atingido. Exclua lançamentos antigos para criar novos.');
    }
    $faturaBase = $cartaoRow ? ($faturaManual ?: fatura_mes_da_compra($cartaoRow, $data)) : null;
    $offsetMesManual = 0;
    if ($cartaoRow && $faturaManual !== null && ($periodo === 'dia' || $periodo === 'semana')) {
        $calcIni = fatura_mes_da_compra($cartaoRow, $data);
        $offsetMesManual = ((int) substr($faturaManual, 0, 4) - (int) substr($calcIni, 0, 4)) * 12
            + ((int) substr($faturaManual, 5, 2) - (int) substr($calcIni, 5, 2));
    }
    $pdo = db();
    $iniciou = !$pdo->inTransaction();
    if ($iniciou) {
        $pdo->beginTransaction();
    }
    try {
        for ($i = 0; $i < $qtd; $i++) {
            $dt = add_periodo($data, $i, $periodo);
            $faturaMesI = null;
            if ($cartaoRow) {
                if ($periodo === 'mes') {
                    $faturaMesI = substr(add_meses($faturaBase . '-01', $i), 0, 7);
                } elseif ($periodo === 'ano') {
                    $faturaMesI = substr(add_meses($faturaBase . '-01', $i * 12), 0, 7);
                } else {
                    $calcI = fatura_mes_da_compra($cartaoRow, $dt);
                    $faturaMesI = $offsetMesManual !== 0 ? substr(add_meses($calcI . '-01', $offsetMesManual), 0, 7) : $calcI;
                }
            }
            if ($cartaoRow && $faturaMesI !== null && fatura_esta_paga($cartao, $faturaMesI)) {
                throw new InvalidArgumentException('A fatura de ' . mes_label($faturaMesI) . ' já está paga. Reabra-a antes de lançar compras nela.');
            }
            $descI = $desc;
            if ($rep === 'parcelado' && $qtd > 1 && !preg_match('/\(\d+\/\d+\)\s*$/', $desc)) {
                $sufixo = sprintf(' (%d/%d)', $i + 1, $qtd);
                $descI = mb_substr($desc, 0, 160 - mb_strlen($sufixo)) . $sufixo;
            }
            $ids[] = q_insert(
                'INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, conta_id, conta_destino_id, cartao_id,
                    fatura_mes, categoria_id, tags, grupo_id, parcela_num, parcela_total, recorrencia, periodo, observacao)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [
                    perfil_id(), $tipo, $descI, $valores[$i], $dt, $i === 0 ? $efetivado : 0, $conta, $destino, $cartao,
                    $faturaMesI, $cat, $tags, $grupo,
                    $rep === 'parcelado' && $qtd > 1 ? $i + 1 : null, $rep === 'parcelado' && $qtd > 1 ? $qtd : null,
                    $infinita ? 'fixa' : null, $infinita ? $periodo : null, $obs,
                ]
            );
        }
        if ($iniciou) {
            $pdo->commit();
        }
    } catch (Throwable $t) {
        if ($iniciou && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $t;
    }
    return $ids;
}

const RECORRENCIA_HORIZONTE_MESES = 24;
const LANCAMENTOS_MAX_POR_PERFIL = 150000; // teto por perfil: criacao em massa e series fixas nao esgotam banco e CPU do servidor
const RECORRENCIA_MAX_POR_SERIE = 800;

/**
 * Receitas/despesas FIXAS sao sem fim: o sistema mantem as ocorrencias ate $meses a frente e gera as proximas conforme o
 * tempo passa. A serie acaba quando o usuario a exclui (ou exclui "este e os proximos").
 * @return int ocorrencias criadas
 */
function recorrencias_estender(int $meses = RECORRENCIA_HORIZONTE_MESES): int
{
    // duas requisicoes simultaneas nao podem gerar as mesmas ocorrencias: quem nao consegue a trava deixa para a outra (MariaDB)
    $trava = db_driver() === 'mysql' ? 'fin_rec_' . perfil_id() : null;
    if ($trava !== null && !(int) q_val('SELECT GET_LOCK(?, 0)', [$trava])) {
        return 0;
    }
    try {
        return recorrencias_gerar($meses);
    } finally {
        if ($trava !== null) {
            q('SELECT RELEASE_LOCK(?)', [$trava]);
        }
    }
}

/** Gera as ocorrencias que faltam ate o horizonte (use recorrencias_estender, que cuida da concorrencia). */
function recorrencias_gerar(int $meses): int
{
    $pid = perfil_id();
    $limite = add_meses(date('Y-m-d'), max(1, $meses));
    $grupos = q_all(
        "SELECT grupo_id, MIN(data) AS ini, MAX(data) AS fim FROM lancamentos WHERE perfil_id = ? AND recorrencia = 'fixa' AND grupo_id IS NOT NULL
         GROUP BY grupo_id HAVING MAX(data) < ?",
        [$pid, $limite]
    );
    if (!$grupos) {
        return 0;
    }
    $totalAtual = (int) q_val('SELECT COUNT(*) FROM lancamentos WHERE perfil_id = ?', [$pid]);
    $pdo = db();
    $iniciou = !$pdo->inTransaction();
    if ($iniciou) {
        $pdo->beginTransaction();
    }
    $criadas = 0;
    try {
        foreach ($grupos as $g) {
            $ult = q_one('SELECT * FROM lancamentos WHERE perfil_id = ? AND grupo_id = ? ORDER BY data DESC, id DESC LIMIT 1', [$pid, $g['grupo_id']]);
            if (!$ult) {
                continue;
            }
            $periodo = in_array($ult['periodo'], ['dia', 'semana', 'mes', 'ano'], true) ? $ult['periodo'] : 'mes';
            $cartao = null;
            if (!empty($ult['cartao_id'])) {
                $cartao = q_one('SELECT * FROM cartoes WHERE id = ? AND perfil_id = ? AND ativo = 1', [$ult['cartao_id'], $pid]);
                if (!$cartao) {
                    continue;
                }
            }
            if (!empty($ult['conta_id']) && !q_val('SELECT id FROM contas WHERE id = ? AND perfil_id = ? AND ativa = 1', [$ult['conta_id'], $pid])) {
                continue;
            }
            if (!empty($ult['conta_destino_id']) && !q_val('SELECT id FROM contas WHERE id = ? AND perfil_id = ? AND ativa = 1', [$ult['conta_destino_id'], $pid])) {
                continue;
            }
            $faturaBaseRec = null;
            if ($cartao && ($periodo === 'mes' || $periodo === 'ano')) {
                $primFat = q_val('SELECT fatura_mes FROM lancamentos WHERE perfil_id = ? AND grupo_id = ? ORDER BY data ASC, id ASC LIMIT 1', [$pid, $g['grupo_id']]);
                $faturaBaseRec = $primFat ? (string) $primFat : fatura_mes_da_compra($cartao, $g['ini']);
            }
            // datas ancoradas na primeira ocorrencia (31/01 -> 28/02 -> 31/03, sem "escorregar")
            if ($periodo === 'dia') {
                $k = $g['fim'] >= $g['ini']
                    ? max(0, (int) (new DateTimeImmutable($g['ini']))->diff(new DateTimeImmutable($g['fim']))->days + 1)
                    : 0;
            } else {
                $k = 0;
                while (add_periodo($g['ini'], $k, $periodo) <= $g['fim']) {
                    $k++;
                }
            }
            $n = 0;
            while ($n < RECORRENCIA_MAX_POR_SERIE) {
                $idxRec = $k++;
                $dt = add_periodo($g['ini'], $idxRec, $periodo);
                if ($dt > $limite) {
                    break;
                }
                $faturaMes = null;
                if ($cartao) {
                    if ($periodo === 'mes') {
                        $faturaMes = substr(add_meses($faturaBaseRec . '-01', $idxRec), 0, 7);
                    } elseif ($periodo === 'ano') {
                        $faturaMes = substr(add_meses($faturaBaseRec . '-01', $idxRec * 12), 0, 7);
                    } else {
                        $faturaMes = fatura_mes_da_compra($cartao, $dt);
                    }
                }
                if ($cartao && $faturaMes !== null && fatura_esta_paga((int) $ult['cartao_id'], $faturaMes)) {
                    $n++;
                    continue;
                }
                if ($totalAtual + $criadas + 1 > LANCAMENTOS_MAX_POR_PERFIL) {
                    throw new InvalidArgumentException('Limite de ' . number_format(LANCAMENTOS_MAX_POR_PERFIL, 0, ',', '.') . ' lançamentos atingido. Exclua lançamentos antigos para criar novos.');
                }
                q_insert(
                    'INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, conta_id, conta_destino_id, cartao_id, fatura_mes,
                        categoria_id, tags, grupo_id, recorrencia, periodo, observacao) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    [$pid, $ult['tipo'], $ult['descricao'], $ult['valor'], $dt, 0, $ult['conta_id'], $ult['conta_destino_id'], $ult['cartao_id'],
                        $faturaMes, $ult['categoria_id'], $ult['tags'], $g['grupo_id'], 'fixa', $periodo, $ult['observacao']]
                );
                $n++;
                $criadas++;
            }
        }
        if ($iniciou) {
            $pdo->commit();
        }
    } catch (Throwable $t) {
        if ($iniciou && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $t;
    }
    return $criadas;
}

/** Atualiza um unico lancamento (mesmas validacoes de criar_lancamento, sem repeticao). */
function atualizar_lancamento(int $id, array $d): void
{
    $atual = q_one('SELECT * FROM lancamentos WHERE id = ? AND perfil_id = ?', [$id, perfil_id()]);
    if (!$atual) {
        throw new InvalidArgumentException('Lançamento não encontrado.');
    }
    if ($atual['fatura_id']) {
        throw new InvalidArgumentException('Este lançamento é o pagamento de uma fatura. Reabra a fatura para alterá-lo.');
    }
    if ($atual['ajuste'] === 'restante') {
        throw new InvalidArgumentException('Este lançamento é um saldo restante de fatura. Reabra a fatura de origem para alterá-lo.');
    }
    if ($atual['ajuste'] === 'fatura') {
        throw new InvalidArgumentException('Este lançamento é um reajuste de fatura. Ajuste-o pela tela da fatura.');
    }
    if ($atual['investimento_id']) {
        throw new InvalidArgumentException('Esta transferência é uma aplicação/resgate de investimento. Exclua-a e refaça pela tela de Investimentos.');
    }
    if (!empty($atual['cartao_id']) && !empty($atual['fatura_mes']) && fatura_esta_paga((int) $atual['cartao_id'], (string) $atual['fatura_mes'])) {
        throw new InvalidArgumentException('Esta fatura já está paga. Reabra-a para alterar seus itens.');
    }
    $v = validar_lancamento($d);
    if ($atual['ajuste'] === 'saldo' && ($v['tipo'] !== $atual['tipo'] || (int) $v['conta_id'] !== (int) $atual['conta_id'] || $v['cartao_id'] !== null || (int) $v['efetivado'] !== 1)) {
        throw new InvalidArgumentException('Reajuste de saldo não pode mudar de tipo, de conta nem ficar pendente.');
    }
    $faturaNova = $v['cartao'] ? ($v['fatura_mes'] ?: fatura_mes_da_compra($v['cartao'], $v['data'])) : null;
    if ($v['cartao'] && $faturaNova !== null && fatura_esta_paga((int) $v['cartao_id'], $faturaNova)) {
        throw new InvalidArgumentException('A fatura de ' . mes_label($faturaNova) . ' já está paga. Reabra-a antes de mover este item para ela.');
    }
    // DEC-002: preserva o sinal negativo ao editar creditos/estornos ou reajustes negativos de cartao
    $valorGravar = ((float) $atual['valor'] < 0 && !empty($atual['cartao_id']) && $v['cartao_id'] && $v['tipo'] === 'despesa')
        ? -$v['valor']
        : $v['valor'];
    q(
        'UPDATE lancamentos SET tipo=?, descricao=?, valor=?, data=?, efetivado=?, conta_id=?, conta_destino_id=?, cartao_id=?,
            fatura_mes=?, categoria_id=?, tags=?, observacao=? WHERE id = ? AND perfil_id = ?',
        [$v['tipo'], $v['descricao'], $valorGravar, $v['data'], $v['efetivado'], $v['conta_id'], $v['conta_destino_id'], $v['cartao_id'],
            $faturaNova, $v['categoria_id'], $v['tags'], $v['observacao'], $id, perfil_id()]
    );
}

/**
 * Exclui um lancamento. $escopo (so vale para series: fixa, parcelada ou repeticao):
 *  'um'      somente este;
 *  'futuras' este e os proximos AINDA NAO CONFIRMADOS (os confirmados ficam); numa serie fixa, encerra a serie;
 *  'todas'   toda a serie, inclusive os ja confirmados.
 * @return int quantidade excluida
 */
function excluir_lancamento(int $id, $escopo = 'um'): int
{
    $escopo = $escopo === true ? 'futuras' : ($escopo === false ? 'um' : (string) $escopo);
    $l = q_one('SELECT * FROM lancamentos WHERE id = ? AND perfil_id = ?', [$id, perfil_id()]);
    if (!$l) {
        return 0;
    }
    if ($l['fatura_id']) {
        $f = q_one('SELECT cartao_id, mes FROM faturas WHERE id = ?', [$l['fatura_id']]);
        if ($f) {
            reabrir_fatura((int) $f['cartao_id'], $f['mes']);
        }
        return 1;
    }
    if ($l['ajuste'] === 'restante') {
        throw new InvalidArgumentException('Este lançamento é um saldo restante de fatura. Reabra a fatura de origem para excluí-lo.');
    }
    if (!empty($l['cartao_id']) && !empty($l['fatura_mes']) && fatura_esta_paga((int) $l['cartao_id'], (string) $l['fatura_mes'])) {
        throw new InvalidArgumentException('Esta fatura já está paga. Reabra-a para excluir seus itens.');
    }
    $pid = perfil_id();
    $naoFaturaPaga = 'NOT (cartao_id IS NOT NULL AND EXISTS (SELECT 1 FROM faturas f WHERE f.cartao_id = lancamentos.cartao_id AND f.mes = lancamentos.fatura_mes))';
    $pdo = db();
    $iniciou = !$pdo->inTransaction();
    if ($iniciou) {
        $pdo->beginTransaction();
    }
    $arquivosAnexos = [];
    try {
        if ($l['grupo_id'] && in_array($escopo, ['futuras', 'todas'], true)) {
            if ($escopo === 'todas') {
                $where = "perfil_id = ? AND grupo_id = ? AND $naoFaturaPaga";
                $par = [$pid, $l['grupo_id']];
            } else {
                // este (confirmado ou nao) + os seguintes ainda nao confirmados; itens de fatura paga nunca sao apagados
                $where = "perfil_id = ? AND grupo_id = ? AND ((id = ?) OR (data >= ? AND efetivado = 0)) AND $naoFaturaPaga";
                $par = [$pid, $l['grupo_id'], $id, $l['data']];
            }
            $idsDel = array_column(q_all("SELECT id FROM lancamentos WHERE $where", $par), 'id');
            $arquivosAnexos = function_exists('anexos_arquivos_de_lancamentos') ? anexos_arquivos_de_lancamentos($idsDel) : [];
            $n = q("DELETE FROM lancamentos WHERE $where", $par)->rowCount();
            if ($l['recorrencia'] === 'fixa' && in_array($escopo, ['futuras', 'todas'], true)) {
                // a serie terminou aqui: o que sobrou (passado/confirmado ou fatura paga) nao deve ser estendido de novo
                q("UPDATE lancamentos SET recorrencia = NULL WHERE perfil_id = ? AND grupo_id = ?", [$pid, $l['grupo_id']]);
            }
            if ($iniciou) {
                $pdo->commit();
            }
            if ($arquivosAnexos && function_exists('anexos_apagar_arquivos_lista')) {
                anexos_apagar_arquivos_lista($arquivosAnexos);
            }
            return $n;
        }
        $fimSeries = series_fixas_fim([$id]);
        $arquivosAnexos = function_exists('anexos_arquivos_de_lancamentos') ? anexos_arquivos_de_lancamentos([$id]) : [];
        $n = q('DELETE FROM lancamentos WHERE id = ? AND perfil_id = ?', [$id, $pid])->rowCount();
        series_fixas_encerrar_se_cortadas($fimSeries);
        if ($iniciou) {
            $pdo->commit();
        }
        if ($arquivosAnexos && function_exists('anexos_apagar_arquivos_lista')) {
            anexos_apagar_arquivos_lista($arquivosAnexos);
        }
        return $n;
    } catch (Throwable $t) {
        if ($iniciou && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $t;
    }
}

/**
 * Fim (ultima data) de cada serie fixa que tem algum dos $ids. Chame antes de excluir e passe o resultado a
 * series_fixas_encerrar_se_cortadas depois. @return array<string,string> grupo_id => ultima data
 */
function series_fixas_fim(array $ids): array
{
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) {
        return [];
    }
    $out = [];
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    foreach (q_all("SELECT DISTINCT grupo_id FROM lancamentos WHERE perfil_id = ? AND recorrencia = 'fixa' AND grupo_id IS NOT NULL AND id IN ($marcas)", array_merge([perfil_id()], $ids)) as $g) {
        $out[(string) $g['grupo_id']] = (string) q_val('SELECT MAX(data) FROM lancamentos WHERE perfil_id = ? AND grupo_id = ?', [perfil_id(), $g['grupo_id']]);
    }
    return $out;
}

/** Se a exclusao tirou o fim de uma serie fixa, a serie acabou ali (sem isso o sistema recriaria as ocorrencias removidas). */
function series_fixas_encerrar_se_cortadas(array $fimAntes): void
{
    foreach ($fimAntes as $grupo => $fim) {
        $resta = q_val('SELECT MAX(data) FROM lancamentos WHERE perfil_id = ? AND grupo_id = ?', [perfil_id(), (string) $grupo]);
        if ($resta !== null && (string) $resta < $fim) {
            q('UPDATE lancamentos SET recorrencia = NULL WHERE perfil_id = ? AND grupo_id = ?', [perfil_id(), (string) $grupo]);
        }
    }
}

/**
 * Totais da lista de lancamentos (RN-17): com filtro de conta, transferencias que entram contam como receita e as que saem
 * como despesa. O pagamento de fatura so conta no filtro por conta (e a saida do dinheiro); nos demais casos as compras do
 * cartao ja contam. O "Saldo restante" nunca conta (sql_sem_restante). $where usa o alias "l".
 * @return array{n: int, rec: float, desp: float}
 */
function lancamentos_totais(string $where, array $params, int $contaId = 0): array
{
    $conta = max(0, $contaId);
    $conta_ok = sql_sem_restante('l') . ($conta ? '' : ' AND l.fatura_id IS NULL');
    $t = q_one(
        "SELECT COUNT(*) AS n,
            COALESCE(SUM(CASE WHEN $conta_ok AND (l.tipo='receita' OR (l.tipo='transferencia' AND (l.conta_destino_id = ? OR (l.sentido_invest = 'resgate' AND l.conta_id = ?)))) THEN l.valor END),0) AS rec,
            COALESCE(SUM(CASE WHEN $conta_ok AND (l.tipo='despesa' OR (l.tipo='transferencia' AND l.conta_id = ? AND COALESCE(l.sentido_invest, '') <> 'resgate')) THEN l.valor END),0) AS desp
         FROM lancamentos l WHERE $where",
        array_merge([$conta, $conta, $conta], $params)
    );
    return ['n' => (int) $t['n'], 'rec' => (float) $t['rec'], 'desp' => (float) $t['desp']];
}

function alternar_efetivado(int $id): void
{
    q("UPDATE lancamentos SET efetivado = 1 - efetivado WHERE id = ? AND perfil_id = ? AND cartao_id IS NULL AND fatura_id IS NULL AND COALESCE(ajuste, '') NOT IN ('restante', 'saldo')", [$id, perfil_id()]);
}
