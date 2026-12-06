<?php
declare(strict_types=1);

/* CartaoService: Faturas de cartao: competencia, total, pagamento e reabertura. */

/** Mes (YYYY-MM) do vencimento da fatura em que uma compra feita em $data cai. */
function fatura_mes_da_compra(array $cartao, string $data): string
{
    $fech = (int) $cartao['dia_fechamento'];
    $venc = (int) $cartao['dia_vencimento'];
    $d = new DateTimeImmutable($data);
    $mesFechamento = (int) $d->format('j') > $fech ? add_meses($d->format('Y-m-01'), 1) : $d->format('Y-m-01');
    $mesVenc = $venc > $fech ? $mesFechamento : add_meses($mesFechamento, 1);
    return substr($mesVenc, 0, 7);
}

function fatura_vencimento(array $cartao, string $ym): string
{
    if (mes_valido($ym, '') === '') {
        throw new InvalidArgumentException('Competência de fatura inválida.');
    }
    $ultimo = (int) date('t', strtotime($ym . '-01'));
    return sprintf('%s-%02d', $ym, min((int) $cartao['dia_vencimento'], $ultimo));
}

/** Data de fechamento da fatura que vence em $ym (YYYY-MM). */
function fatura_fechamento(array $cartao, string $ym): string
{
    if (mes_valido($ym, '') === '') {
        throw new InvalidArgumentException('Competência de fatura inválida.');
    }
    $fech = (int) $cartao['dia_fechamento'];
    $mesFech = (int) $cartao['dia_vencimento'] > $fech ? $ym : substr(add_meses($ym . '-01', -1), 0, 7);
    $ultimo = (int) date('t', strtotime($mesFech . '-01'));
    return sprintf('%s-%02d', $mesFech, min($fech, $ultimo));
}

/** Status (RN-08): paga | vencida | fechada | aberta. */
function fatura_status(array $cartao, string $ym, bool $paga, ?string $hoje = null): string
{
    $hoje = $hoje ?: date('Y-m-d');
    if ($paga) {
        return 'paga';
    }
    if ($hoje > fatura_vencimento($cartao, $ym)) {
        return 'vencida';
    }
    return $hoje > fatura_fechamento($cartao, $ym) ? 'fechada' : 'aberta';
}

/** Fatura em destaque no cartao: a mais antiga ainda nao paga e com valor a pagar (> 0). */
function fatura_corrente(array $cartao): ?array
{
    foreach (faturas_do_cartao($cartao) as $f) {
        if (!$f['paga'] && $f['total'] > 0.004) {
            return $f;
        }
    }
    return null;
}

function total_faturas_do_mes(string $ym): float
{
    return (float) q_val(
        'SELECT COALESCE(SUM(valor),0) FROM lancamentos WHERE perfil_id = ? AND cartao_id IS NOT NULL AND tipo = ? AND fatura_mes = ?',
        [perfil_id(), 'despesa', $ym]
    );
}

function fatura_total(int $cartao_id, string $ym): float
{
    return (float) q_val(
        'SELECT COALESCE(SUM(valor),0) FROM lancamentos WHERE perfil_id = ? AND cartao_id = ? AND fatura_mes = ? AND tipo = ?',
        [perfil_id(), $cartao_id, $ym, 'despesa']
    );
}

/**
 * Filtro SQL que deixa de fora o "Saldo restante" de um pagamento parcial de fatura. Esse item so move para a fatura seguinte
 * o que ja foi contado nas compras originais: somar de novo duplicaria a despesa em totais, categorias e medias.
 * Faturas e saldos continuam contando o item (ele e uma cobranca real da proxima fatura).
 */
function sql_sem_restante(string $alias = ''): string
{
    $c = $alias === '' ? 'ajuste' : $alias . '.ajuste';
    return "($c IS NULL OR $c <> 'restante')";
}

/** Faturas (abertas e pagas) de um cartao, da mais antiga para a mais recente. */
function faturas_do_cartao(array $cartao): array
{
    $meses = q_all(
        'SELECT fatura_mes, SUM(valor) AS total, COUNT(*) AS qtd FROM lancamentos
         WHERE perfil_id = ? AND cartao_id = ? AND fatura_mes IS NOT NULL AND tipo = ? GROUP BY fatura_mes ORDER BY fatura_mes',
        [perfil_id(), $cartao['id'], 'despesa']
    );
    $pagas = [];
    foreach (q_all('SELECT * FROM faturas WHERE cartao_id = ?', [$cartao['id']]) as $f) {
        $pagas[$f['mes']] = $f;
    }
    $out = [];
    foreach ($meses as $m) {
        $out[] = [
            'mes' => $m['fatura_mes'], 'total' => (float) $m['total'], 'qtd' => (int) $m['qtd'],
            'vencimento' => fatura_vencimento($cartao, $m['fatura_mes']),
            'fechamento' => fatura_fechamento($cartao, $m['fatura_mes']),
            'paga' => isset($pagas[$m['fatura_mes']]), 'pagamento' => $pagas[$m['fatura_mes']] ?? null,
            'parcial' => isset($pagas[$m['fatura_mes']]) && (float) $pagas[$m['fatura_mes']]['valor_pago'] < (float) $m['total'] - 0.005,
        ];
        $ult = count($out) - 1;
        $out[$ult]['status'] = fatura_status($cartao, $m['fatura_mes'], $out[$ult]['paga']);
    }
    return $out;
}

function limite_utilizado(array $cartao): float
{
    $abertas = 0.0;
    foreach (faturas_do_cartao($cartao) as $f) {
        if (!$f['paga']) {
            $abertas += $f['total'];
        }
    }
    return $abertas;
}

/**
 * Paga a fatura $ym. $valor = null paga o total. Valor MENOR (ex.: o minimo) quita a fatura e o que sobrou vai para a
 * proxima fatura como "Saldo restante" (sem juros calculados: o banco cobra os encargos na proxima fatura; ajuste-a se precisar).
 * Valor maior que o total e recusado.
 */
function pagar_fatura(int $cartao_id, string $ym, int $conta_id, string $data, $valor = null): int
{
    $pid = perfil_id();
    $cartao = q_one('SELECT * FROM cartoes WHERE id = ? AND perfil_id = ?', [$cartao_id, $pid]);
    $contaAtiva = (bool) q_val('SELECT id FROM contas WHERE id = ? AND perfil_id = ? AND ativa = 1', [$conta_id, $pid]);
    if (!$cartao || !$contaAtiva || mes_valido($ym, '') === '') {
        throw new InvalidArgumentException('Cartão, conta ou fatura inválidos.');
    }
    $dataNorm = parse_data($data);
    if (!$dataNorm) {
        throw new InvalidArgumentException('Data de pagamento inválida.');
    }
    $pdo = db();
    $iniciou = !$pdo->inTransaction();
    if ($iniciou) {
        $pdo->beginTransaction();
    }
    $fid = null;
    try {
        if (fatura_esta_paga($cartao_id, $ym)) {
            throw new InvalidArgumentException('Esta fatura já está paga.');
        }
        $total = round(fatura_total($cartao_id, $ym), 2);
        if ($total <= 0) {
            throw new InvalidArgumentException('Fatura sem valor a pagar.');
        }
        $pago = ($valor === null || $valor === '') ? $total : round(parse_valor($valor), 2);
        if ($pago <= 0) {
            throw new InvalidArgumentException('Informe um valor de pagamento maior que zero.');
        }
        if ($pago > $total + 0.005) {
            throw new InvalidArgumentException('O valor (' . brl($pago) . ') é maior que a fatura (' . brl($total) . '). Para antecipar a próxima fatura, pague-a depois que ela existir.');
        }
        $restante = round($total - $pago, 2);
        if ($restante > 0.004) {
            $prox = substr(add_meses($ym . '-01', 1), 0, 7);
            if (fatura_esta_paga($cartao_id, $prox)) {
                throw new InvalidArgumentException('Não é possível fazer pagamento parcial porque a fatura seguinte (' . mes_label($prox) . ') já está paga. Reabra-a antes.');
            }
        }
        $fid = q_insert('INSERT INTO faturas (cartao_id, mes, valor_pago, data_pagamento, conta_id) VALUES (?,?,?,?,?)', [$cartao_id, $ym, $pago, $dataNorm, $conta_id]);
        $lancId = q_insert(
            'INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, conta_id, fatura_id) VALUES (?,?,?,?,?,?,?,?)',
            [$pid, 'despesa', 'Fatura ' . $cartao['nome'] . ' ' . mes_label($ym) . ($restante > 0.004 ? ' (pagamento parcial)' : ''), $pago, $dataNorm, 1, $conta_id, $fid]
        );
        if ($restante > 0.004) {
            q_insert(
                'INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, cartao_id, fatura_mes, ajuste, observacao) VALUES (?,?,?,?,?,?,?,?,?,?)',
                [$pid, 'despesa', 'Saldo restante da fatura ' . mes_label($ym), $restante, fatura_vencimento($cartao, $ym), 0, $cartao_id, $prox, 'restante', 'restante:' . $ym]
            );
        }
        if ($iniciou) {
            $pdo->commit();
        }
        return (int) $lancId;
    } catch (PDOException $e) {
        if ($iniciou && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($fid === null && (string) $e->getCode() === '23000') {
            throw new InvalidArgumentException('Esta fatura já está paga.');
        }
        throw $e;
    } catch (Throwable $t) {
        if ($iniciou && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $t;
    }
}

/** Informa se a fatura $ym do cartao $cartao_id ja foi paga (escopado pelo perfil). */
function fatura_esta_paga(int $cartao_id, string $ym): bool
{
    return (bool) q_val(
        'SELECT f.id FROM faturas f JOIN cartoes c ON c.id = f.cartao_id WHERE f.cartao_id = ? AND f.mes = ? AND c.perfil_id = ? LIMIT 1',
        [$cartao_id, $ym, perfil_id()]
    );
}

function reabrir_fatura(int $cartao_id, string $ym): void
{
    $pid = perfil_id();
    $pdo = db();
    $iniciou = !$pdo->inTransaction();
    if ($iniciou) {
        $pdo->beginTransaction();
    }
    $arquivosAnexos = [];
    try {
        $f = q_one(
            'SELECT f.id FROM faturas f JOIN cartoes c ON c.id = f.cartao_id WHERE f.cartao_id = ? AND f.mes = ? AND c.perfil_id = ?',
            [$cartao_id, $ym, $pid]
        );
        if (!$f) {
            if ($iniciou) {
                $pdo->commit();
            }
            return;
        }
        $fSegPaga = q_val(
            "SELECT l.fatura_mes FROM lancamentos l
              JOIN faturas f ON f.cartao_id = l.cartao_id AND f.mes = l.fatura_mes
             WHERE l.perfil_id = ? AND l.cartao_id = ? AND l.ajuste = 'restante' AND l.observacao = ?
             LIMIT 1",
            [$pid, $cartao_id, 'restante:' . $ym]
        );
        if ($fSegPaga) {
            throw new InvalidArgumentException('A fatura seguinte (' . mes_label((string) $fSegPaga) . ') que recebeu o saldo restante já está paga. Reabra-a antes de reabrir esta.');
        }
        $pgtoIds = array_column(q_all('SELECT id FROM lancamentos WHERE fatura_id = ? AND perfil_id = ?', [$f['id'], $pid]), 'id');
        if ($pgtoIds && function_exists('anexos_arquivos_de_lancamentos')) {
            $arquivosAnexos = anexos_arquivos_de_lancamentos($pgtoIds);
        }
        q('DELETE FROM lancamentos WHERE fatura_id = ? AND perfil_id = ?', [$f['id'], $pid]);
        q("DELETE FROM lancamentos WHERE perfil_id = ? AND cartao_id = ? AND ajuste = 'restante' AND observacao = ?", [$pid, $cartao_id, 'restante:' . $ym]);
        q('DELETE FROM faturas WHERE id = ?', [$f['id']]);
        if ($iniciou) {
            $pdo->commit();
        }
    } catch (Throwable $t) {
        if ($iniciou && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $t;
    }
    if ($arquivosAnexos && function_exists('anexos_apagar_arquivos_lista')) {
        anexos_apagar_arquivos_lista($arquivosAnexos);
    }
}

/** Rotulo e classe de badge para o status da fatura. @return array{0: string, 1: string} */
function fatura_status_visual(string $status): array
{
    $mapa = [
        'paga' => ['Paga', 'success'], 'vencida' => ['Vencida', 'danger'],
        'fechada' => ['Fechada', 'warning'], 'aberta' => ['Aberta', 'info'],
    ];
    return $mapa[$status] ?? [$status, 'secondary'];
}

/** Cartao com historico: ja tem compra com data ate hoje ou fatura paga. Nao pode ser excluido, so inativado. */
function cartao_tem_historico(int $cartaoId): bool
{
    $pid = perfil_id();
    return (bool) q_val('SELECT COUNT(*) FROM lancamentos WHERE cartao_id = ? AND perfil_id = ? AND data <= ?', [$cartaoId, $pid, date('Y-m-d')])
        || (bool) q_val('SELECT COUNT(*) FROM faturas f JOIN cartoes c ON c.id = f.cartao_id WHERE f.cartao_id = ? AND c.perfil_id = ?', [$cartaoId, $pid]);
}

/** Itens de fatura ainda a vencer (fatura nao paga com vencimento depois de hoje). @return array{ids: int[], total: float} */
function cartao_itens_a_vencer(int $cartaoId): array
{
    $c = q_one('SELECT * FROM cartoes WHERE id = ? AND perfil_id = ?', [$cartaoId, perfil_id()]);
    if (!$c) {
        return ['ids' => [], 'total' => 0.0];
    }
    $hoje = date('Y-m-d');
    $pagas = array_column(q_all('SELECT mes FROM faturas WHERE cartao_id = ?', [$cartaoId]), 'mes');
    $ids = [];
    $total = 0.0;
    foreach (q_all('SELECT id, valor, fatura_mes FROM lancamentos WHERE cartao_id = ? AND perfil_id = ? AND fatura_id IS NULL AND fatura_mes IS NOT NULL', [$cartaoId, perfil_id()]) as $l) {
        if (!in_array($l['fatura_mes'], $pagas, true) && fatura_vencimento($c, $l['fatura_mes']) > $hoje) {
            $ids[] = (int) $l['id'];
            $total += (float) $l['valor'];
        }
    }
    return ['ids' => $ids, 'total' => round($total, 2)];
}

/** Atualiza cadastro do cartao; reclassifica compras abertas apenas se fechamento/vencimento mudarem, nunca movendo para fatura paga. */
function cartao_atualizar(int $id, string $nome, float $limite, int $fech, int $venc, ?int $conta): bool
{
    if ($fech < 1 || $fech > 31 || $venc < 1 || $venc > 31) {
        throw new InvalidArgumentException('Dias de fechamento e vencimento devem estar entre 1 e 31.');
    }
    if ($conta !== null && $conta > 0 && !pertence_ao_perfil('contas', $conta)) {
        throw new InvalidArgumentException('Conta de pagamento inválida.');
    }
    $conta = ($conta !== null && $conta > 0) ? $conta : null;
    $pid = perfil_id();
    $antes = q_one('SELECT * FROM cartoes WHERE id = ? AND perfil_id = ?', [$id, $pid]);
    if (!$antes) {
        throw new InvalidArgumentException('Cartão inválido.');
    }
    $mudouCiclo = ((int) $antes['dia_fechamento'] !== $fech) || ((int) $antes['dia_vencimento'] !== $venc);
    $pdo = db();
    $iniciou = !$pdo->inTransaction();
    if ($iniciou) {
        $pdo->beginTransaction();
    }
    try {
        q(
            'UPDATE cartoes SET nome=?, limite=?, dia_fechamento=?, dia_vencimento=?, conta_pagamento_id=? WHERE id=? AND perfil_id=?',
            [$nome, $limite, $fech, $venc, $conta, $id, $pid]
        );
        if ($mudouCiclo) {
            $c = q_one('SELECT * FROM cartoes WHERE id = ? AND perfil_id = ?', [$id, $pid]);
            $pagas = array_column(q_all('SELECT f.mes FROM faturas f JOIN cartoes c ON c.id = f.cartao_id WHERE f.cartao_id = ? AND c.perfil_id = ?', [$id, $pid]), 'mes');
            $ymParaInt = static function (string $ym): int {
                return ((int) substr($ym, 0, 4)) * 12 + (int) substr($ym, 5, 2);
            };
            $gruposMensais = [];
            foreach (q_all('SELECT id, data, fatura_mes, grupo_id, recorrencia, parcela_num FROM lancamentos WHERE cartao_id = ? AND perfil_id = ? AND ajuste IS NULL AND importacao_id IS NULL ORDER BY data, parcela_num, id', [$id, $pid]) as $l) {
                $mensal = ($l['grupo_id'] !== null && $l['grupo_id'] !== '')
                    && ($l['recorrencia'] === 'parcelada' || $l['recorrencia'] === 'fixa' || $l['parcela_num'] !== null);
                if ($mensal) {
                    $gruposMensais[$l['grupo_id']][] = $l;
                    continue;
                }
                if (in_array($l['fatura_mes'], $pagas, true)) {
                    continue;
                }
                $novoMes = fatura_mes_da_compra($c, $l['data']);
                if ($novoMes === $l['fatura_mes'] || in_array($novoMes, $pagas, true)) {
                    continue;
                }
                q('UPDATE lancamentos SET fatura_mes = ? WHERE id = ? AND perfil_id = ?', [$novoMes, $l['id'], $pid]);
            }
            foreach ($gruposMensais as $itensGrupo) {
                $prim = $itensGrupo[0];
                if (empty($prim['fatura_mes'])) {
                    continue;
                }
                $novoMesPrim = fatura_mes_da_compra($c, $prim['data']);
                $delta = $ymParaInt($novoMesPrim) - $ymParaInt((string) $prim['fatura_mes']);
                if ($delta === 0) {
                    continue;
                }
                $updates = [];
                $mesesFinais = [];
                $conflito = false;
                foreach ($itensGrupo as $l) {
                    $mesAtual = (string) ($l['fatura_mes'] ?? '');
                    if ($mesAtual === '' || in_array($mesAtual, $pagas, true)) {
                        if ($mesAtual !== '') {
                            if (isset($mesesFinais[$mesAtual])) {
                                $conflito = true;
                                break;
                            }
                            $mesesFinais[$mesAtual] = true;
                        }
                        continue;
                    }
                    $novoMes = substr(add_meses($mesAtual . '-01', $delta), 0, 7);
                    $mesDestino = in_array($novoMes, $pagas, true) ? $mesAtual : $novoMes;
                    if (isset($mesesFinais[$mesDestino])) {
                        $conflito = true;
                        break;
                    }
                    $mesesFinais[$mesDestino] = true;
                    if ($mesDestino !== $mesAtual) {
                        $updates[(int) $l['id']] = $mesDestino;
                    }
                }
                if (!$conflito) {
                    foreach ($updates as $lid => $novoMes) {
                        q('UPDATE lancamentos SET fatura_mes = ? WHERE id = ? AND perfil_id = ?', [$novoMes, $lid, $pid]);
                    }
                }
            }
            foreach (q_all("SELECT id, fatura_mes FROM lancamentos WHERE cartao_id = ? AND perfil_id = ? AND ajuste IN ('fatura', 'restante') AND fatura_mes IS NOT NULL", [$id, $pid]) as $aj) {
                if (!in_array($aj['fatura_mes'], $pagas, true)) {
                    q('UPDATE lancamentos SET data = ? WHERE id = ? AND perfil_id = ?', [fatura_vencimento($c, (string) $aj['fatura_mes']), (int) $aj['id'], $pid]);
                }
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
    return $mudouCiclo;
}

/** Inativa o cartao e encerra suas series fixas quando todas as faturas estiverem pagas e sem saldo restante pendente. */
function cartao_inativar(int $cartaoId): int
{
    $pid = perfil_id();
    $c = q_one('SELECT * FROM cartoes WHERE id = ? AND perfil_id = ?', [$cartaoId, $pid]);
    if (!$c) {
        return 0;
    }
    $temRestantePendente = (bool) q_val(
        "SELECT 1 FROM lancamentos l
          LEFT JOIN faturas f ON f.cartao_id = l.cartao_id AND f.mes = l.fatura_mes
         WHERE l.perfil_id = ? AND l.cartao_id = ? AND l.ajuste = 'restante' AND f.id IS NULL
         LIMIT 1",
        [$pid, $cartaoId]
    );
    if ($temRestantePendente) {
        throw new InvalidArgumentException('Não é possível inativar o cartão enquanto houver saldo restante pendente.');
    }
    foreach (faturas_do_cartao($c) as $f) {
        if (!$f['paga']) {
            throw new InvalidArgumentException('Não é possível inativar o cartão enquanto houver faturas em aberto (' . mes_label($f['mes']) . '). Pague todas as faturas antes de inativar.');
        }
    }
    $pdo = db();
    $iniciou = !$pdo->inTransaction();
    if ($iniciou) {
        $pdo->beginTransaction();
    }
    try {
        // Encerra series fixas do cartao para que recorrencias_estender() nao recrie cobrancas futuras
        q("UPDATE lancamentos SET recorrencia = NULL WHERE perfil_id = ? AND cartao_id = ? AND recorrencia = 'fixa'", [$pid, $cartaoId]);
        q('UPDATE cartoes SET ativo = 0 WHERE id = ? AND perfil_id = ?', [$cartaoId, $pid]);
        if ($iniciou) {
            $pdo->commit();
        }
    } catch (Throwable $t) {
        if ($iniciou && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $t;
    }
    return 0;
}
