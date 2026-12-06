<?php
declare(strict_types=1);

/* AjusteService: reajuste de saldo de conta e reajuste de fatura de cartao (regras RN-04, RN-05, RN-11, RN-12). */

function ajuste_validar_valor($valor): float
{
    if (is_int($valor) || is_float($valor)) {
        if (!is_finite((float) $valor)) {
            throw new InvalidArgumentException('Informe um valor numérico válido.');
        }
        return round((float) $valor, 2);
    }
    if (!is_string($valor) || trim($valor) === '' || !preg_match('/\d/', $valor)) {
        throw new InvalidArgumentException('Informe um valor numérico válido.');
    }
    $limpo = preg_replace('/[^\d,.\-]/u', '', trim($valor)) ?? '';
    if ($limpo === '' || !preg_match('/^-?[\d.,]+$/', $limpo)) {
        throw new InvalidArgumentException('Informe um valor numérico válido.');
    }
    return round(parse_valor($valor), 2);
}

/**
 * Reajusta o saldo de uma conta para $novo_saldo.
 * modo "transacao": cria receita/despesa efetivada de ajuste (categoria Reajuste) com a diferenca.
 * modo "saldo_inicial": altera o saldo inicial da conta pela diferenca (nao cria transacao).
 * @return array{diferenca: float, modo: string, anterior: float}
 */
function reajustar_saldo(int $conta_id, $novo_saldo, string $modo = 'transacao', string $descricao = '', ?string $data = null): array
{
    if (!pertence_ao_perfil('contas', $conta_id)) {
        throw new InvalidArgumentException('Conta inválida.');
    }
    if (!in_array($modo, ['transacao', 'saldo_inicial'], true)) {
        throw new InvalidArgumentException('Modo de reajuste inválido.');
    }
    $data = $data ? parse_data($data) : date('Y-m-d');
    if (!$data) {
        throw new InvalidArgumentException('Data inválida.');
    }
    $novo = ajuste_validar_valor($novo_saldo);
    $pid = perfil_id();
    $pdo = db();
    $sqlForUpd = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
    $iniciou = !$pdo->inTransaction();
    if ($iniciou) {
        $pdo->beginTransaction();
    }
    try {
        q_one('SELECT id FROM contas WHERE id = ? AND perfil_id = ?' . $sqlForUpd, [$conta_id, $pid]);
        $atual = round(saldos_por_conta()[$conta_id] ?? 0.0, 2);
        $dif = round($novo - $atual, 2);
        if (abs($dif) < 0.005) {
            throw new InvalidArgumentException('O saldo informado já é o saldo atual da conta.');
        }
        if ($modo === 'saldo_inicial') {
            q('UPDATE contas SET saldo_inicial = saldo_inicial + ? WHERE id = ? AND perfil_id = ?', [$dif, $conta_id, $pid]);
        } else {
            $tipo = $dif > 0 ? 'receita' : 'despesa';
            q_insert(
                'INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, conta_id, categoria_id, ajuste)
                 VALUES (?,?,?,?,?,?,?,?,?)',
                [$pid, $tipo, trim($descricao) !== '' ? mb_substr(trim($descricao), 0, 160) : 'Reajuste*', abs($dif), $data, 1, $conta_id,
                    categoria_sistema_id('Reajuste', $tipo), 'saldo']
            );
        }
        if ($iniciou) {
            $pdo->commit();
        }
        return ['diferenca' => $dif, 'modo' => $modo, 'anterior' => $atual];
    } catch (Throwable $t) {
        if ($iniciou && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $t;
    }
}

/**
 * Ajusta a fatura $ym do cartao para $valor_final criando/atualizando UM item "Reajuste de fatura" (RN-11).
 * Pode ficar negativo quando o valor e menor que a soma dos demais itens (RN-12: permitido, com aviso).
 * @return array{ajuste: float, outros: float, negativo: bool}
 */
function ajustar_fatura(int $cartao_id, string $ym, $valor_final): array
{
    $pid = perfil_id();
    $cartao = q_one('SELECT * FROM cartoes WHERE id = ? AND perfil_id = ?', [$cartao_id, $pid]);
    if (!$cartao || mes_valido($ym, '') === '') {
        throw new InvalidArgumentException('Cartão ou fatura inválidos.');
    }
    $final = ajuste_validar_valor($valor_final);
    if ($final < 0) {
        throw new InvalidArgumentException('O valor da fatura não pode ser negativo.');
    }
    $pdo = db();
    $iniciou = !$pdo->inTransaction();
    if ($iniciou) {
        $pdo->beginTransaction();
    }
    try {
        if (fatura_esta_paga($cartao_id, $ym)) {
            throw new InvalidArgumentException('Esta fatura já está paga. Reabra-a para ajustar.');
        }
        $outros = round((float) q_val(
            "SELECT COALESCE(SUM(valor),0) FROM lancamentos WHERE perfil_id = ? AND cartao_id = ? AND fatura_mes = ? AND tipo = 'despesa'
             AND (ajuste IS NULL OR ajuste <> 'fatura')",
            [$pid, $cartao_id, $ym]
        ), 2);
        $ajuste = round($final - $outros, 2);
        $existentes = array_map('intval', array_column(
            q_all("SELECT id FROM lancamentos WHERE perfil_id = ? AND cartao_id = ? AND fatura_mes = ? AND ajuste = 'fatura' ORDER BY id", [$pid, $cartao_id, $ym]),
            'id'
        ));
        $existente = $existentes ? $existentes[0] : null;
        $excedentes = count($existentes) > 1 ? array_slice($existentes, 1) : [];

        if (abs($ajuste) < 0.005) {
            if ($existentes) {
                $m = implode(',', array_fill(0, count($existentes), '?'));
                q("DELETE FROM lancamentos WHERE perfil_id = ? AND id IN ($m)", array_merge([$pid], $existentes));
            }
            if ($iniciou) {
                $pdo->commit();
            }
            return ['ajuste' => 0.0, 'outros' => $outros, 'negativo' => false];
        }
        if ($excedentes) {
            $m = implode(',', array_fill(0, count($excedentes), '?'));
            q("DELETE FROM lancamentos WHERE perfil_id = ? AND id IN ($m)", array_merge([$pid], $excedentes));
        }
        if ($existente) {
            q('UPDATE lancamentos SET valor = ? WHERE id = ? AND perfil_id = ?', [$ajuste, $existente, $pid]);
        } else {
            q_insert(
                'INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, cartao_id, fatura_mes, categoria_id, ajuste)
                 VALUES (?,?,?,?,?,?,?,?,?,?)',
                [$pid, 'despesa', 'Reajuste de fatura', $ajuste, fatura_vencimento($cartao, $ym), 0, $cartao_id, $ym,
                    categoria_sistema_id('Reajuste de fatura', 'despesa'), 'fatura']
            );
        }
        if ($iniciou) {
            $pdo->commit();
        }
        return ['ajuste' => $ajuste, 'outros' => $outros, 'negativo' => $ajuste < 0];
    } catch (Throwable $t) {
        if ($iniciou && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $t;
    }
}

/**
 * Remove o "Reajuste de fatura" manual das faturas nao pagas que vencem depois de $ym. Quando chega a fatura real do banco, o
 * reajuste que fazia a projecao dos meses seguintes perde o sentido: o que vale e o que o banco informa (RN-39).
 * @return array{qtd: int, total: float}
 */
function remover_reajustes_futuros_fatura(int $cartao_id, string $ym): array
{
    if (mes_valido($ym, '') === '') {
        throw new InvalidArgumentException('Competência de fatura inválida.');
    }
    $pid = perfil_id();
    $pdo = db();
    $iniciou = !$pdo->inTransaction();
    if ($iniciou) {
        $pdo->beginTransaction();
    }
    try {
        $pagas = array_column(q_all('SELECT f.mes FROM faturas f JOIN cartoes c ON c.id = f.cartao_id WHERE f.cartao_id = ? AND c.perfil_id = ?', [$cartao_id, $pid]), 'mes');
        $ids = [];
        $total = 0.0;
        foreach (q_all("SELECT id, valor, fatura_mes FROM lancamentos WHERE perfil_id = ? AND cartao_id = ? AND ajuste = 'fatura' AND fatura_mes > ?", [$pid, $cartao_id, $ym]) as $r) {
            if (!in_array($r['fatura_mes'], $pagas, true)) {
                $ids[] = (int) $r['id'];
                $total += (float) $r['valor'];
            }
        }
        foreach (array_chunk($ids, 400) as $lote) {
            q('DELETE FROM lancamentos WHERE perfil_id = ? AND id IN (' . implode(',', array_fill(0, count($lote), '?')) . ')', array_merge([$pid], $lote));
        }
        if ($iniciou) {
            $pdo->commit();
        }
        return ['qtd' => count($ids), 'total' => round($total, 2)];
    } catch (Throwable $t) {
        if ($iniciou && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $t;
    }
}
