<?php
declare(strict_types=1);

/**
 * Testes da projecao: a sobra do mes e investida (e rende), mes de deficit sai da conta, e o alerta de conta negativa
 * aponta o DIA exato (nunca o mes inteiro). Nao usa internet. Uso: php tools/ci/testes_projecao.php
 */

putenv('DB_DRIVER=sqlite');
putenv('DB_SQLITE=:memory:');

require __DIR__ . '/../../sistema/bootstrap.php';
require __DIR__ . '/sqlite_schema.php';
db()->exec(schema_sqlite());

$falhas = 0;
function ok(bool $cond, string $msg): void
{
    global $falhas;
    echo ($cond ? '  [ok] ' : '  [FALHA] ') . $msg . "\n";
    if (!$cond) {
        $falhas++;
    }
}
function igual($a, $b, string $msg, float $tol = 0.01): void
{
    ok(abs((float) $a - (float) $b) <= $tol, $msg . " (esperado $b, obtido $a)");
}

$GLOBALS['FIN_BCB_MOCK'] = function (string $serie, string $ini, string $fim): array {
    $out = [];
    for ($t = strtotime($ini); $t <= strtotime($fim); $t += 86400) {
        $d = date('Y-m-d', $t);
        if ($serie === IDX_CDI_DIA && eh_dia_util($d)) {
            $out[] = [$d, 0.05];
        } elseif ($serie === IDX_CDI_ANUAL && eh_dia_util($d)) {
            $out[] = [$d, 13.65];
        } elseif ($serie === IDX_SELIC) {
            $out[] = [$d, 13.75];
        }
    }
    return $out;
};

$uid = q_insert('INSERT INTO usuarios (nome, email, senha_hash) VALUES (?,?,?)', ['T', 't@t', 'x']);
$_SESSION['usuario_id'] = $uid;
garantir_perfil();
$conta = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [perfil_id(), 'Itaú', 'corrente', 100]);
$dia = function (int $mes, int $d): string { // mes 1 = proximo mes
    return date('Y-m', strtotime('first day of +' . $mes . ' month')) . sprintf('-%02d', $d);
};
$lanca = function (string $tipo, string $desc, float $v, string $data) use ($conta): int {
    return criar_lancamento_ids(['tipo' => $tipo, 'descricao' => $desc, 'valor' => $v, 'data' => $data, 'efetivado' => 0, 'conta_id' => $conta])[0];
};

echo "== a sobra do mes e investida e rende; a conta nao acumula\n";
$lanca('receita', 'Salário', 5000, $dia(1, 10));
$idDesp = $lanca('despesa', 'Aluguel', 2000, $dia(1, 3));
$p = projetar(4, false, 0.0);
$m1 = $p['serie'][1];
igual($m1['resultado'], 3000, 'resultado do mês: 5.000 − 2.000');
igual($m1['aporte_sobra'], 3000, 'a sobra do mês é investida');
igual($m1['saldo'], 100, 'o saldo da conta continua o mesmo (a sobra foi investida)');
igual($m1['investido'], 3000, 'investido = sobra, no fim do mês do aporte');
$fatorMes = pow(1 + $p['taxa_aporte'] / 100, 1 / 12);
igual($p['serie'][2]['investido'], 3000 * $fatorMes, 'um mês depois o aporte rendeu a 100% do CDI', 0.02);
igual($p['serie'][3]['investido'], 3000 * $fatorMes * $fatorMes, 'e continua rendendo no mês seguinte', 0.05);
ok($p['serie'][3]['investido_liquido'] < $p['serie'][3]['investido'], 'líquido de IR/IOF menor que o bruto');
igual($p['taxa_aporte'], rf_taxa_anual_efetiva(['indexador' => 'cdi', 'percentual_cdi' => 100], 13.65), 'taxa do aporte = 100% do CDI de hoje', 0.001);
$p110 = projetar(4, false, 0.0, null, 110.0);
ok($p110['serie'][3]['investido'] > $p['serie'][3]['investido'], 'aportes a 110% do CDI rendem mais que a 100%');

echo "== alerta de conta negativa: so no dia exato\n";
ok($p['alerta_negativo'] !== null && $p['alerta_negativo']['data'] === $dia(1, 3), 'aluguel no dia 3, salário só no dia 10: a conta fica negativa EXATAMENTE no dia 3');
igual($p['alerta_negativo']['saldo'], 100 - 2000, 'saldo previsto no dia');
ok(abs($p['serie'][1]['saldo'] - 100) < 0.01 && $p['serie'][1]['resultado'] > 0, 'mesmo com o mês fechando positivo (o total do mês não mostra o problema)');
q('UPDATE lancamentos SET data = ? WHERE id = ?', [$dia(1, 12), $idDesp]);
$p2 = projetar(4, false, 0.0);
ok($p2['alerta_negativo'] === null, 'com o salário (dia 10) antes do aluguel (dia 12) não há alerta');
igual($p2['serie'][1]['saldo'], 100, 'e o saldo da conta segue igual');

echo "== mes de deficit sai da conta; a sobra so e investida depois de a conta voltar a ficar positiva\n";
$lanca('despesa', 'Viagem', 4000, $dia(2, 20));
$p3 = projetar(5, false, 0.0);
igual($p3['serie'][2]['resultado'], -4000, 'mês de deficit');
igual($p3['serie'][2]['aporte_sobra'], 0, 'não investe em mês de deficit');
igual($p3['serie'][2]['saldo'], 100 - 4000, 'a conta absorve o deficit (fica negativa)');
ok($p3['alerta_negativo'] !== null && $p3['alerta_negativo']['data'] === $dia(2, 20), 'alerta no dia 20 do mês seguinte');
ok($p3['alerta_negativo']['investido_liquido'] >= 0, 'o alerta informa quanto há em investimentos (líquido)');
igual($p3['serie'][3]['saldo'], -3900, 'sem entradas, o saldo negativo segue');
$lanca('receita', 'Bônus', 6000, $dia(3, 5));
$p4 = projetar(5, false, 0.0);
igual($p4['serie'][3]['aporte_sobra'], 2100, 'o bônus primeiro cobre o negativo (−3.900) e só o que sobra (2.100) é investido');
igual($p4['serie'][3]['saldo'], 0, 'conta volta a zero');

echo "== aporte extra fixo (opcional)\n";
$p5 = projetar(3, false, 500.0);
igual($p5['serie'][1]['aporte'], 3000 + 500, 'aporte total = sobra + extra');
igual($p5['serie'][1]['saldo'], 100 - 500, 'o extra sai da conta');
ok($p5['serie'][0]['aporte'] >= 0, 'mês atual sem extra');

echo "== RN-32: importacao marcada como historico fica fora da media; as demais continuam entrando\n";
$mesPassado = date('Y-m-01', strtotime('first day of -1 month'));
$impNormal = q_insert('INSERT INTO importacoes (perfil_id, arquivo, tipo) VALUES (?,?,?)', [perfil_id(), 'planilha.xlsx', 'planilha']);
$impHist = q_insert('INSERT INTO importacoes (perfil_id, arquivo, tipo) VALUES (?,?,?)', [perfil_id(), 'historico.xlsx', 'historico']);
$avulso = function (string $tipo, float $v, ?int $imp) use ($conta, $mesPassado): void {
    q('INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, conta_id, importacao_id) VALUES (?,?,?,?,?,?,?,?)',
        [perfil_id(), $tipo, 'Avulso', $v, $mesPassado, 1, $conta, $imp]);
};
$avulso('despesa', 3000, null);
$avulso('despesa', 6000, $impHist);
$avulso('receita', 9000, $impHist);
$avulso('receita', 1500, $impNormal);
$pm = projetar(3, true);
igual($pm['media_despesas'], 3000 / 3, 'média de despesas: só os 3.000 avulsos (os 6.000 do histórico ficam de fora) ÷ 3 meses');
igual($pm['media_receitas'], 1500 / 3, 'média de receitas: a importação comum entra, os 9.000 do histórico não');
ok(count($pm['media_meses']) === 3 && $pm['media_meses'][2] === mes_label(date('Y-m', strtotime('first day of -1 month'))), 'a média informa os 3 meses completos considerados (o último é o mês passado)');

echo "== RN-41: reajuste de saldo de conta fica fora da media de avulsos\n";
q('INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, conta_id, ajuste) VALUES (?,?,?,?,?,?,?,?)',
    [perfil_id(), 'despesa', 'Reajuste*', 6000, $mesPassado, 1, $conta, 'saldo']);
q('INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, conta_id, ajuste) VALUES (?,?,?,?,?,?,?,?)',
    [perfil_id(), 'receita', 'Reajuste*', 900, $mesPassado, 1, $conta, 'saldo']);
$pr2 = projetar(3, true);
igual($pr2['media_despesas'], 3000 / 3, 'média de despesas não muda com o reajuste de saldo de 6.000');
igual($pr2['media_receitas'], 1500 / 3, 'média de receitas não muda com o reajuste de saldo de 900');

echo "== mes atual: os totais do mes somam o ja realizado (que esta no saldo) e o que falta\n";
q('DELETE FROM lancamentos');
$cartaoR = q_insert('INSERT INTO cartoes (perfil_id, nome, conta_pagamento_id, limite, dia_fechamento, dia_vencimento) VALUES (?,?,?,?,?,?)', [perfil_id(), 'Cartão R', $conta, 5000, 1, 28]);
$iniMes = date('Y-m-01');
$fimMes = date('Y-m-t');
criar_lancamento_ids(['tipo' => 'receita', 'descricao' => 'Salário recebido', 'valor' => 5000, 'data' => $iniMes, 'efetivado' => 1, 'conta_id' => $conta]);
criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'Mercado pago', 'valor' => 300, 'data' => $iniMes, 'efetivado' => 1, 'conta_id' => $conta]);
$fatPaga = q_insert('INSERT INTO faturas (cartao_id, mes, valor_pago, data_pagamento, conta_id) VALUES (?,?,?,?,?)', [$cartaoR, date('Y-m'), 700, $iniMes, $conta]);
q_insert('INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, conta_id, fatura_id) VALUES (?,?,?,?,?,?,?,?)', [perfil_id(), 'despesa', 'Fatura paga', 700, $iniMes, 1, $conta, $fatPaga]);
criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'Luz a pagar', 'valor' => 200, 'data' => $fimMes, 'efetivado' => 0, 'conta_id' => $conta]);
criar_lancamento_ids(['tipo' => 'receita', 'descricao' => 'Extra a receber', 'valor' => 50, 'data' => $fimMes, 'efetivado' => 0, 'conta_id' => $conta]);
$pr = projetar(3, false, 0.0);
$m0 = $pr['serie'][0];
igual($m0['receitas'], 50, 'fluxo do mês atual: só o que falta receber');
igual($m0['receitas_mes'], 5050, 'receitas do mês = 5.000 já recebidos + 50 a receber');
igual($m0['despesas_mes'], 300 + 200, 'despesas do mês = 300 pagos + 200 a pagar');
igual($m0['faturas_mes'], 700, 'faturas do mês incluem a fatura já paga');
igual($m0['realizado']['receitas'], 5000, 'realizado: receitas');
igual($m0['resultado_mes'], 5050 - 500 - 700, 'resultado do mês = totais do mês');
igual($m0['resultado'], 50 - 200, 'resultado do fluxo (a realizar) não muda');
igual($pr['serie'][1]['receitas_mes'], $pr['serie'][1]['receitas'], 'meses seguintes: totais do mês = fluxo');
igual($pr['serie'][1]['realizado']['receitas'], 0, 'meses seguintes não têm realizado');
igual($m0['saldo'], saldo_total_contas() + 50 - 200 - ($m0['aporte']), 'saldo continua partindo do saldo de hoje, sem contar o realizado de novo');

echo "== RN-42: aplicar e resgatar nao entram no resultado do mes (so trocam dinheiro de lugar)\n";
$invT = q_insert('INSERT INTO investimentos (perfil_id, nome, tipo, instituicao, indexador, percentual_cdi, tributacao) VALUES (?,?,?,?,?,?,?)', [perfil_id(), 'CDB teste', 'renda_fixa', 'Banco', 'manual', 100, 'nenhuma']);
rf_aplicar($conta, $invT, 20000, $iniMes, true);
rf_aplicar($conta, $invT, 300, $fimMes, false);
$pi = projetar(3, false, 0.0);
$mi = $pi['serie'][0];
igual($mi['realizado']['aplicacoes'], 20000, 'aplicacao ja feita aparece no realizado');
igual($mi['invest_mes'], -20300, 'aplicacoes do mes = 20.000 feitas + 300 agendadas (saem da conta)');
igual($mi['resultado_mes'], 5050 - 500 - 700, 'resultado do mes = receitas - despesas - faturas, sem as aplicacoes (20.300) que saem da conta');
igual($mi['resultado_mes'], $mi['receitas_mes'] - $mi['despesas_mes'] - $mi['faturas_mes'], 'a linha fecha com as colunas mostradas');
igual($mi['resultado'], 50 - 200 - 300, 'o fluxo que mexe no saldo da conta continua descontando a aplicacao agendada');
igual($pi['serie'][1]['invest_mes'], 0, 'mes sem movimento de investimento: coluna zerada');

echo "== RN-43: rendimento esperado por mes (aplicar e resgatar nao e rendimento)\n";
$invR = q_insert('INSERT INTO investimentos (perfil_id, nome, tipo, instituicao, indexador, percentual_cdi, tributacao) VALUES (?,?,?,?,?,?,?)', [perfil_id(), 'CDB CDI', 'renda_fixa', 'Banco', 'cdi', 100, 'nenhuma']);
$d1 = $dia(1, 1);
rf_aplicar($conta, $invR, 10000, $d1, false);
$ult = date('Y-m-t', strtotime($d1));
$ult2 = date('Y-m-t', strtotime($d1 . ' +1 month'));
$tdi = cdi_dia_de_anual(cdi_anual_atual()) / 100; // meses futuros: sem CDI publicado, usa o CDI anual de hoje em taxa diaria
$duEntre = function (string $a, string $b): int { // dias uteis em [a, b): o rendimento de um dia entra no saldo do dia seguinte
    $n = 0;
    for ($d = $a; $d < $b; $d = add_dias($d, 1)) {
        if (eh_dia_util($d)) {
            $n++;
        }
    }
    return $n;
};
$pr1 = projetar(4, false, 0.0, null, 0.0); // 0% do CDI nos aportes da sobra: so o investimento acima rende
igual($pr1['serie'][0]['rendimento_mes'], 0, 'mes anterior a aplicacao: sem rendimento (o saldo parado de investimento manual nao rende)');
igual($pr1['serie'][1]['rendimento_mes'], 10000 * (pow(1 + $tdi, $duEntre($d1, $ult)) - 1), 'mes da aplicacao: rende so os dias uteis aplicados, e a aplicacao em si nao entra', 0.02);
$fimM1 = 10000 * pow(1 + $tdi, $duEntre($d1, $ult));
igual($pr1['serie'][2]['rendimento_mes'], $fimM1 * (pow(1 + $tdi, $duEntre($ult, $ult2)) - 1), 'mes seguinte: rende sobre o saldo do mes anterior', 0.02);
rf_resgatar($invR, $conta, 3000, add_dias($ult, 10), false);
$pr2 = projetar(4, false, 0.0, null, 0.0);
ok($pr2['serie'][2]['rendimento_mes'] > 0 && $pr2['serie'][2]['rendimento_mes'] < $pr1['serie'][2]['rendimento_mes'], 'resgate agendado reduz o saldo que rende, mas o resgate em si nao vira rendimento negativo');
ok(isset($pr1['serie'][1]['rendimento_aportes']), 'a serie informa a parte do rendimento vinda dos aportes da sobra');

echo "== Story 7.1: projecao ignora conta inativa, fatura negativa e investimento pendente atrasado\n";
$ctInat71 = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial, ativa) VALUES (?,?,?,?,0)', [perfil_id(), 'Inativa 71', 'corrente', 1000]);
criar_lancamento(['tipo' => 'receita', 'descricao' => 'Rec Inativa 71', 'valor' => '9999', 'data' => date('Y-m-d', strtotime('+5 day')), 'conta_id' => $ctInat71, 'efetivado' => 0]);
$ccNeg71 = q_insert('INSERT INTO cartoes (perfil_id, nome, limite, dia_fechamento, dia_vencimento) VALUES (?,?,?,?,?)', [perfil_id(), 'Card Neg 71', 1000, 10, 20]);
$ymNeg71 = date('Y-m');
q_insert('INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, cartao_id, fatura_mes) VALUES (?,?,?,?,?,?,?,?)', [perfil_id(), 'despesa', 'Credito 71', -500, date('Y-m-d'), 0, $ccNeg71, $ymNeg71]);
$prAntes71 = projetar(2, false, 0.0, null, 0.0);
ok($prAntes71['serie'][0]['receitas'] < 5000, 'projecao ignora receita pendente em conta inativa');
ok($prAntes71['serie'][0]['faturas'] >= 0, 'projecao nao soma fatura negativa como entrada de caixa');
// Aplicacao pendente atrasada (efetivado = 0, data <= hoje) nao entra em saldo_investimentos_por_dia(hoje)
$invPend71 = investimento_salvar(['nome' => 'CDB Pend 71', 'produto' => 'cdb']);
rf_aplicar($conta, $invPend71, 2500, date('Y-m-d', strtotime('-2 day')), false);
$sInvHoje71 = saldo_investimentos_por_dia([date('Y-m-d')])[date('Y-m-d')]['bruto'];
$totInv71 = totais_investidos()['bruto'];
ok(abs($sInvHoje71 - $totInv71) < 0.02, 'saldo_investimentos_por_dia(hoje) bate com totais_investidos() excluindo pendente atrasado');

echo "== Story 3.2: limites de projetar(), sentido_invest=resgate, perfil vazio e isolamento perfil_id\n";
// Limites (clamps) e cdi_proj explicito
$pMin = projetar(0, false, -500.0, 5.0, -20.0);
ok(count($pMin['serie']) === 1, 'projetar(0) aplica clamp minimo de 1 mes');
igual($pMin['cdi_anual'], 5.0, 'cdi_proj explicito sobrescreve CDI anual');
igual($pMin['pct_aporte'], 0.0, 'pct_aporte negativo sofre clamp para 0');
igual($pMin['taxa_aporte'], 0.0, 'taxa_aporte com pct_aporte 0 e zero');
ok($pMin['serie'][0]['aporte'] >= 0.0, 'aporte_mensal negativo sofre clamp para 0');

$pMax = projetar(120, false, 0.0, 10.0, 1500.0);
ok(count($pMax['serie']) === 60, 'projetar(120) aplica clamp maximo de 60 meses');
igual($pMax['pct_aporte'], 1000.0, 'pct_aporte > 1000 sofre clamp para 1000');

// Resgate futuro agendado (sentido_invest = 'resgate') entra em resgates e invest_mes, fora de resultado_mes
$resgAgData = $dia(1, 15);
q_insert(
    "INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, conta_id, investimento_id, sentido_invest) VALUES (?,?,?,?,?,?,?,?,?)",
    [perfil_id(), 'transferencia', 'Resgate agendado 32', 1200.0, $resgAgData, 0, $conta, $invR, 'resgate']
);
$pResg = projetar(3, false, 0.0, null, 0.0);
igual($pResg['serie'][1]['resgates'], 1200.0, 'resgate futuro agendado entra em resgates do mes');
igual($pResg['serie'][1]['invest_mes'], -8800.0, 'resgate futuro agendado soma positivo em invest_mes (-10000 aplicacao + 1200 resgate)');

// Perfil vazio + isolamento perfil_id()
$perfilOrigProj = perfil_id();
$uidVazioProj = q_insert("INSERT INTO usuarios (nome, email, senha_hash, papel, ativo) VALUES ('Proj Vazio', 'proj_vazio32@teste.local', 'x', 'usuario', 1)");
$perfilVazioProj = criar_perfil($uidVazioProj, 'Proj Vazio', 'PF', null);
$_SESSION['perfil_id'] = $perfilVazioProj;
$pVazio = projetar(3, true, 0.0);
igual($pVazio['saldo_atual'], 0.0, 'perfil vazio: saldo_atual zero (nao vaza perfil A)');
igual($pVazio['investido_atual'], 0.0, 'perfil vazio: investido_atual zero (nao vaza perfil A)');
igual($pVazio['media_despesas'], 0.0, 'perfil vazio: media_despesas zero');
igual($pVazio['media_receitas'], 0.0, 'perfil vazio: media_receitas zero');
ok($pVazio['investimentos'] === [] && $pVazio['alerta_negativo'] === null, 'perfil vazio: sem investimentos nem alerta negativo');
ok(count($pVazio['serie']) === 3 && $pVazio['serie'][2]['patrimonio'] == 0.0, 'perfil vazio: serie zerada e isolada');
$_SESSION['perfil_id'] = $perfilOrigProj;

echo "\n" . ($falhas ? "$falhas FALHA(S)\n" : "TODOS OS TESTES PASSARAM\n");
exit($falhas ? 1 : 0);
