<?php
declare(strict_types=1);

/**
 * Testes do motor de investimentos: dias uteis, CDI do Banco Central (com mock), lotes, IR regressivo, IOF, PEPS,
 * reajuste, aplicacao/resgate ligados a transferencias entre contas e investimentos, e projecao.
 * Uso: php tools/ci/testes_investimentos.php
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
function lanca(callable $f, string $msg): void
{
    try {
        $f();
        ok(false, $msg);
    } catch (InvalidArgumentException $e) {
        ok(true, $msg);
    }
}

// CDI de mentira: 0,05% ao dia util (~13,4% a.a.), CDI anualizado 13,65 e Selic 13,75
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
$fator = function (int $du, float $pct, float $tdi = 0.05): float {
    return pow(1 + $tdi / 100 * $pct / 100, $du);
};

echo "== calendario de dias uteis\n";
ok(pascoa(2026) === '2026-04-05', 'Páscoa de 2026');
ok(!eh_dia_util('2026-02-16') && !eh_dia_util('2026-02-17'), 'carnaval 2026 não é dia útil');
ok(!eh_dia_util('2026-04-03') && !eh_dia_util('2026-06-04'), 'sexta-feira santa e Corpus Christi');
ok(!eh_dia_util('2026-11-20') && !eh_dia_util('2026-10-12') && !eh_dia_util('2026-12-25'), 'feriados fixos (inclui Consciência Negra desde 2024)');
ok(eh_dia_util('2023-11-20'), '20/11 de 2023 ainda era dia útil');
igual(dias_uteis('2026-12-24', '2026-12-29'), 2, 'dias úteis entre 24 e 29/12/2026 (24 e 28)', 0);
igual(dias_uteis('2026-01-05', '2026-01-12'), 5, 'semana cheia: 5 dias úteis', 0);
ok(ultimo_dia_util_ate('2026-10-25') === '2026-10-23', 'último dia útil até domingo 25/10 é sexta 23/10');

echo "== taxas de IR e IOF\n";
igual(rf_aliquota_ir(180), 22.5, 'IR até 180 dias');
igual(rf_aliquota_ir(181), 20, 'IR de 181 a 360');
igual(rf_aliquota_ir(361), 17.5, 'IR de 361 a 720');
igual(rf_aliquota_ir(721), 15, 'IR acima de 720');
igual(rf_iof_pct(1), 96, 'IOF no 1º dia');
igual(rf_iof_pct(10), 66, 'IOF no 10º dia');
igual(rf_iof_pct(29), 3, 'IOF no 29º dia');
igual(rf_iof_pct(30), 0, 'IOF zera no 30º dia');

$uid = q_insert('INSERT INTO usuarios (nome, email, senha_hash) VALUES (?,?,?)', ['T', 't@t', 'x']);
$_SESSION['usuario_id'] = $uid;
garantir_perfil();
$conta = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [perfil_id(), 'BV', 'corrente', 50000]);
$conta2 = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [perfil_id(), 'Itaú', 'corrente', 0]);

echo "== indices do Banco Central (mock)\n";
$cdb110 = investimento_salvar(['nome' => 'CDB BV 110%', 'produto' => 'cdb', 'instituicao' => 'BV', 'percentual_cdi' => '110']);
q_insert("INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)", [$cdb110, '2026-01-05', 'aporte', 10000]);
$r = indices_atualizar(true);
ok($r['atualizado'] && abs($r['cdi_anual'] - 13.65) < 0.001, 'índices gravados; CDI anual atual 13,65');
igual(selic_atual(), 13.75, 'Selic meta gravada');
$n1 = (int) q_val('SELECT COUNT(*) FROM indices');
indices_atualizar(true);
igual((int) q_val('SELECT COUNT(*) FROM indices'), $n1, 'atualizar de novo não duplica linhas', 0);
$cdiDia = cdi_diario_tabela('2026-01-05', '2026-01-09');
igual(count($cdiDia), 5, 'CDI diário só nos dias úteis', 0);
$GLOBALS['FIN_BCB_MOCK'] = function () { throw new RuntimeException('sem internet'); };
$r2 = indices_atualizar(true);
ok(!$r2['atualizado'] && strpos($r2['mensagem'], 'sem internet') !== false, 'falha de rede não derruba o sistema e é informada');
unset($GLOBALS['FIN_BCB_MOCK']);
$GLOBALS['FIN_BCB_MOCK'] = function (string $serie, string $ini, string $fim): array {
    $out = [];
    for ($t = strtotime($ini); $t <= strtotime($fim); $t += 86400) {
        $d = date('Y-m-d', $t);
        if (($serie === IDX_CDI_DIA || $serie === IDX_CDI_ANUAL) && eh_dia_util($d)) {
            $out[] = [$d, $serie === IDX_CDI_DIA ? 0.05 : 13.65];
        } elseif ($serie === IDX_SELIC) {
            $out[] = [$d, 13.75];
        }
    }
    return $out;
};

echo "== rendimento: % do CDI nos dias uteis\n";
$inv = q_one('SELECT * FROM investimentos WHERE id = ?', [$cdb110]);
$movs = rf_movs($cdb110);
$s = rf_simular($inv, $movs, '2026-02-05');
$du = dias_uteis('2026-01-05', '2026-02-05');
igual($s['saldo_bruto'], 10000 * $fator($du, 110), 'saldo bruto após 1 mês = 10.000 x (1 + 0,05% x 110%)^dias úteis');
$s100 = rf_simular(array_merge($inv, ['percentual_cdi' => 100]), $movs, '2026-02-05');
ok($s['saldo_bruto'] > $s100['saldo_bruto'], '110% do CDI rende mais que 100%');
$s130 = rf_simular(array_merge($inv, ['percentual_cdi' => 130]), $movs, '2026-02-05');
ok($s130['saldo_bruto'] > $s['saldo_bruto'], '130% do CDI rende mais que 110%');
igual(rf_simular($inv, $movs, '2026-01-05')['saldo_bruto'], 10000, 'no dia da aplicação o saldo ainda é o valor aplicado');

echo "== imposto no resgate (IR regressivo + IOF)\n";
$bruto100 = rf_simular($inv, $movs, '2026-04-15'); // 100 dias corridos
$ganho = $bruto100['saldo_bruto'] - 10000;
igual($bruto100['liquidacao']['ir'], $ganho * 0.225, 'IR de 22,5% até 180 dias sobre o ganho');
igual($bruto100['liquidacao']['iof'], 0, 'sem IOF depois de 30 dias');
igual($bruto100['liquidacao']['liquido'], $bruto100['saldo_bruto'] - $ganho * 0.225, 'líquido = bruto - IR');
$b10 = rf_simular($inv, $movs, '2026-01-15'); // 10 dias
$g10 = $b10['saldo_bruto'] - 10000;
igual($b10['liquidacao']['iof'], $g10 * 0.66, 'IOF de 66% do ganho no 10º dia');
igual($b10['liquidacao']['ir'], ($g10 - $g10 * 0.66) * 0.225, 'IR incide sobre o ganho depois do IOF');
$b200 = rf_simular($inv, $movs, '2026-07-24');
igual($b200['liquidacao']['ir'], ($b200['saldo_bruto'] - 10000) * 0.20, 'IR de 20% de 181 a 360 dias');
$b800 = rf_simular($inv, $movs, '2028-03-15');
igual($b800['liquidacao']['ir'], ($b800['saldo_bruto'] - 10000) * 0.15, 'IR de 15% acima de 720 dias');

echo "== LCI isenta\n";
$lci = investimento_salvar(['nome' => 'LCI', 'produto' => 'lci', 'percentual_cdi' => '95']);
q_insert("INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)", [$lci, '2026-01-05', 'aporte', 5000]);
$sl = rf_simular(q_one('SELECT * FROM investimentos WHERE id = ?', [$lci]), rf_movs($lci), '2026-04-15');
igual($sl['liquidacao']['ir'] + $sl['liquidacao']['iof'], 0, 'LCI: sem IR nem IOF');
igual($sl['liquidacao']['liquido'], $sl['saldo_bruto'], 'LCI: líquido = bruto');

echo "== lotes e PEPS\n";
$cdb2 = investimento_salvar(['nome' => 'CDB 2 lotes', 'produto' => 'cdb', 'percentual_cdi' => '100']);
q_insert("INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)", [$cdb2, '2026-01-05', 'aporte', 1000]);
q_insert("INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)", [$cdb2, '2026-06-15', 'aporte', 1000]);
$i2 = q_one('SELECT * FROM investimentos WHERE id = ?', [$cdb2]);
$e = rf_simular($i2, rf_movs($cdb2), '2026-10-20');
igual(count($e['lotes']), 2, 'dois lotes, cada um com a sua data');
$v1 = 1000 * $fator(dias_uteis('2026-01-05', '2026-10-20'), 100);
$v2 = 1000 * $fator(dias_uteis('2026-06-15', '2026-10-20'), 100);
igual($e['saldo_bruto'], $v1 + $v2, 'saldo = soma dos lotes');
$liq1 = ($v1 - 1000) * (1 - rf_aliquota_ir(rf_dias_corridos('2026-01-05', '2026-10-20')) / 100);
$liq2 = ($v2 - 1000) * (1 - rf_aliquota_ir(rf_dias_corridos('2026-06-15', '2026-10-20')) / 100);
igual($e['liquidacao']['liquido'], $v1 + $v2 - ($v1 - 1000) * rf_aliquota_ir(rf_dias_corridos('2026-01-05', '2026-10-20')) / 100 - ($v2 - 1000) * rf_aliquota_ir(rf_dias_corridos('2026-06-15', '2026-10-20')) / 100, 'cada lote paga o IR da sua faixa (lote antigo 20%, novo 22,5%)');
// resgate parcial consome o lote mais antigo primeiro
q_insert("INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)", [$cdb2, '2026-10-20', 'resgate', $v1 + 100]);
$ap = rf_simular($i2, rf_movs($cdb2), '2026-10-20');
igual($ap['saldo_bruto'], $v2 - 100, 'depois do resgate sobra só o lote novo (menos 100)');
igual($ap['lotes'][0]['principal'], 1000 * (1 - 100 / $v2), 'principal do lote novo reduzido proporcionalmente');
igual($ap['ir_resgatado'], ($v1 - 1000) * rf_aliquota_ir(rf_dias_corridos('2026-01-05', '2026-10-20')) / 100 + (100 - 1000 * 100 / $v2) * 0.225, 'IR do resgate: lote antigo inteiro + parte do novo');

echo "== reajuste do saldo do investimento\n";
$cdb3 = investimento_salvar(['nome' => 'CDB reajuste', 'produto' => 'cdb', 'percentual_cdi' => '120']);
q_insert("INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)", [$cdb3, '2026-01-05', 'aporte', 2000]);
$calc = rf_simular(q_one('SELECT * FROM investimentos WHERE id = ?', [$cdb3]), rf_movs($cdb3), '2026-03-02')['saldo_bruto'];
$rj = rf_reajustar($cdb3, number_format($calc + 3.50, 2, ',', ''), '2026-03-02');
igual($rj['diferenca'], 3.50, 'diferença entre o saldo real e o calculado');
igual(rf_simular(q_one('SELECT * FROM investimentos WHERE id = ?', [$cdb3]), rf_movs($cdb3), '2026-03-02')['saldo_bruto'], round($calc, 2) + 3.50, 'saldo passa a ser o informado', 0.011);
$depois = rf_simular(q_one('SELECT * FROM investimentos WHERE id = ?', [$cdb3]), rf_movs($cdb3), '2026-04-01')['saldo_bruto'];
$esperado = (round($calc, 2) + 3.50) * $fator(dias_uteis('2026-03-02', '2026-04-01'), 120);
igual($depois, $esperado, 'depois do reajuste o saldo ajustado continua rendendo', 0.02);
lanca(function () use ($cdb3, $calc) { rf_reajustar($cdb3, number_format($calc + 3.50, 2, ',', ''), '2026-03-02'); }, 'reajustar para o mesmo saldo é recusado');

echo "== reajuste informando o saldo LIQUIDO\n";
$cdb4 = investimento_salvar(['nome' => 'CDB líquido', 'produto' => 'cdb', 'percentual_cdi' => '110']);
q_insert("INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)", [$cdb4, '2026-01-05', 'aporte', 10000]);
$i4 = q_one('SELECT * FROM investimentos WHERE id = ?', [$cdb4]);
$s4 = rf_simular($i4, rf_movs($cdb4), '2026-03-02');
$liqAlvo = round($s4['liquidacao']['liquido'] + 100, 2);
$rj4 = rf_reajustar($cdb4, number_format($liqAlvo, 2, ',', ''), '2026-03-02', '', 'liquido');
$s4b = rf_simular($i4, rf_movs($cdb4), '2026-03-02');
igual($s4b['liquidacao']['liquido'], $liqAlvo, 'depois do reajuste o líquido (após IR/IOF) é o informado', 0.02);
ok($rj4['diferenca'] > 100, 'o ajuste no bruto é maior que o do líquido, porque parte do ganho vai para o imposto (' . $rj4['diferenca'] . ')');
igual($s4b['saldo_bruto'], $s4['saldo_bruto'] + $rj4['diferenca'], 'o ajuste fica registrado sobre o saldo bruto', 0.011);
lanca(function () use ($cdb4) { rf_reajustar($cdb4, '100', '2026-03-02', '', 'xyz'); }, 'base inválida é recusada');
$contaInv = q_insert('INSERT INTO contas (perfil_id, nome, tipo) VALUES (?,?,?)', [perfil_id(), 'Conta tipo investimento', 'investimento']);
lanca(function () use ($contaInv, $cdb4) { rf_aplicar($contaInv, $cdb4, 100, '2026-03-02'); }, 'aplicação não aceita conta do tipo investimento');
lanca(function () use ($contaInv, $cdb4) { rf_resgatar($cdb4, $contaInv, 100, '2026-03-02'); }, 'resgate não credita conta do tipo investimento');

echo "== pré-fixado, poupança e manual\n";
$pre = investimento_salvar(['nome' => 'Pré 12%', 'produto' => 'tesouro', 'indexador' => 'pre', 'taxa_anual' => '12']);
q_insert("INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)", [$pre, '2026-01-05', 'aporte', 1000]);
$ip = q_one('SELECT * FROM investimentos WHERE id = ?', [$pre]);
$duAno = dias_uteis('2026-01-05', '2027-01-05');
igual(rf_simular($ip, rf_movs($pre), '2027-01-05')['saldo_bruto'], 1000 * pow(1.12, $duAno / 252), 'pré-fixado: (1 + taxa)^(dias úteis / 252)');
$pou = investimento_salvar(['nome' => 'Poupança', 'produto' => 'poupanca']);
q_insert("INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)", [$pou, '2026-01-05', 'aporte', 1000]);
igual(rf_simular(q_one('SELECT * FROM investimentos WHERE id = ?', [$pou]), rf_movs($pou), '2026-02-04')['saldo_bruto'], 1005, 'poupança com Selic > 8,5%: 0,5% ao mês', 0.01);
$man = investimento_salvar(['nome' => 'Ações', 'produto' => 'acoes']);
q_insert("INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)", [$man, '2026-01-05', 'aporte', 1000]);
q_insert("INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)", [$man, '2026-02-05', 'rendimento', 80]);
igual(rf_simular(q_one('SELECT * FROM investimentos WHERE id = ?', [$man]), rf_movs($man), '2026-03-01')['saldo_bruto'], 1080, 'manual: aporte + rendimento informado');

echo "== aplicacao e resgate ligados as contas\n";
$antes = saldos_por_conta()[$conta];
$lid = rf_aplicar($conta, $cdb110, '5.000,00', '2026-02-02');
igual(saldos_por_conta()[$conta], $antes - 5000, 'aplicação debita a conta de origem');
$l = q_one('SELECT * FROM lancamentos WHERE id = ?', [$lid]);
ok($l['tipo'] === 'transferencia' && (int) $l['investimento_id'] === $cdb110 && $l['sentido_invest'] === 'aplicacao', 'aplicação é uma transferência ligada ao investimento');
igual(q_val("SELECT COUNT(*) FROM investimento_movs WHERE lancamento_id = ? AND tipo = 'aporte'", [$lid]), 1, 'cria o aporte (lote) no investimento', 0);
$totalAntes = total_investido();
$p = rf_previa_resgate($cdb110, '2.000,00', '2026-04-15');
igual($p['bruto'], 2000, 'prévia: valor bruto do resgate');
ok($p['ir'] > 0 && $p['liquido'] < $p['bruto'] && abs($p['bruto'] - $p['ir'] - $p['iof'] - $p['liquido']) < 0.011, 'prévia: líquido = bruto - IR - IOF');
$saldoConta = saldos_por_conta()[$conta2];
$res = rf_resgatar($cdb110, $conta2, '2.000,00', '2026-04-15');
igual(saldos_por_conta()[$conta2], $saldoConta + $res['liquido'], 'resgate credita o valor líquido na conta de destino');
$mv = q_one("SELECT * FROM investimento_movs WHERE tipo = 'resgate' AND lancamento_id = ?", [$res['lancamento_id']]);
igual($mv['valor'], 2000, 'movimento guarda o bruto');
igual($mv['ir'], $res['ir'], 'movimento guarda o IR retido');
lanca(function () use ($cdb110, $conta2) { rf_resgatar($cdb110, $conta2, '999999', '2026-04-15'); }, 'resgate maior que o saldo é recusado');
$total = rf_previa_resgate($cdb110, null, '2026-05-04');
ok($total['total'] && abs($total['bruto'] - $total['saldo_bruto']) < 0.011, 'resgate total usa todo o saldo bruto');
lanca(function () use ($conta2) { rf_aplicar($conta2, 99999, '10', '2026-02-02'); }, 'investimento de outro perfil é recusado');
// previsto da conta enxerga aplicacao/resgate pendentes
$lidFut = rf_aplicar($conta, $cdb110, '1000', '2026-10-31', false);
$prev = saldos_previstos_por_conta('2026-12-31');
$atual = saldos_por_conta();
igual($prev[$conta], $atual[$conta] - 1000, 'aplicação pendente reduz o saldo previsto da conta');
// excluir a transferencia remove o aporte
excluir_lancamento($lidFut);
igual(q_val('SELECT COUNT(*) FROM investimento_movs WHERE lancamento_id = ?', [$lidFut]), 0, 'excluir a transferência remove o aporte ligado', 0);
lanca(function () use ($lid) { atualizar_lancamento($lid, ['tipo' => 'despesa', 'descricao' => 'x', 'valor' => 1, 'data' => '2026-02-02', 'conta_id' => 1]); }, 'aplicação não pode ser editada como lançamento comum');

echo "== transferencia entre contas bancarias\n";
$a0 = saldos_por_conta();
criar_lancamento(['tipo' => 'transferencia', 'descricao' => 'BV -> Itaú', 'valor' => '1500', 'data' => '2026-03-03', 'efetivado' => 1, 'conta_id' => $conta, 'conta_destino_id' => $conta2]);
$a1 = saldos_por_conta();
igual($a1[$conta], $a0[$conta] - 1500, 'origem debitada');
igual($a1[$conta2], $a0[$conta2] + 1500, 'destino creditado');

echo "== projecao\n";
$proj = projetar(6, false, 0.0);
ok(isset($proj['investimentos']) && count($proj['investimentos']) >= 3, 'projeção traz cada investimento');
$ult = end($proj['serie']);
ok($ult['investido_liquido'] < $ult['investido'], 'líquido de impostos menor que o bruto');
ok($proj['serie'][5]['investido'] > $proj['serie'][0]['investido'], 'investimentos crescem com o CDI');
$c14 = projetar(6, false, 0.0, 14.0);
$c10 = projetar(6, false, 0.0, 10.0);
ok(end($c14['serie'])['investido'] > end($c10['serie'])['investido'], 'cenário de CDI maior rende mais');
igual($c14['cdi_anual'], 14, 'cenário informado aparece na resposta', 0.001);

echo "== resgate pelo valor LIQUIDO na conta (imposto sai do proprio investimento)\n";
$cl = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [perfil_id(), 'Conta liquido', 'corrente', 0]);
$cdb5 = investimento_salvar(['nome' => 'CDB resgate liquido', 'produto' => 'cdb', 'percentual_cdi' => '120']);
q_insert("INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)", [$cdb5, '2026-04-01', 'aporte', 10000]);
$dR = date('Y-m-d');
$pv = rf_previa_resgate_liquido($cdb5, 30, $dR);
igual($pv['liquido'], 30, 'prévia: líquido = o pedido');
igual($pv['bruto'] - $pv['ir'] - $pv['iof'], 30, 'bruto − IR − IOF = líquido', 0.011);
ok($pv['bruto'] > 30 && $pv['ir'] > 0 && !$pv['editado'], 'o imposto sai do investimento (bruto maior que 30)');
$r1 = rf_resgatar_liquido($cdb5, $cl, 30, $dR);
igual(saldos_por_conta()[$cl], 30, 'a conta recebe exatamente R$ 30,00');
$m5 = q_one("SELECT * FROM investimento_movs WHERE investimento_id = ? AND tipo = 'resgate' ORDER BY id DESC LIMIT 1", [$cdb5]);
igual($m5['valor'], $r1['bruto'], 'o investimento é debitado do bruto calculado');
igual((float) $m5['ir'] + (float) $m5['iof'] + 30, (float) $m5['valor'], 'bruto = 30 + IR + IOF', 0.011);
$r2 = rf_resgatar_liquido($cdb5, $cl, 30, $dR, true, '', '5,00', '1,00');
igual($r2['bruto'], 36, 'IR/IOF informados à mão: bruto = 30 + 5 + 1');
ok($r2['editado'] && abs($r2['ir'] - 5) < 0.001 && abs($r2['iof'] - 1) < 0.001, 'impostos informados são os gravados');
igual(saldos_por_conta()[$cl], 60, 'a conta continua recebendo 30 exatos');
$mm = q_one("SELECT * FROM investimento_movs WHERE investimento_id = ? AND tipo = 'resgate' ORDER BY id DESC LIMIT 1", [$cdb5]);
igual($mm['valor'], 36, 'movimento do investimento com o bruto maior');
$rt = rf_previa_resgate_liquido($cdb5, null, $dR, '50,00', null);
igual($rt['bruto'] - $rt['ir'] - $rt['iof'], $rt['liquido'], 'resgate total com IR editado: líquido = bruto − impostos', 0.011);
igual($rt['ir'], 50, 'IR editado no resgate total');
lanca(function () use ($cdb5, $dR) { rf_previa_resgate_liquido($cdb5, 30, $dR, '999999', '0'); }, 'impostos que estouram o saldo são recusados');
lanca(function () use ($cdb5, $dR) { rf_previa_resgate_liquido($cdb5, 0, $dR); }, 'valor zero é recusado');

echo "== saldo dos investimentos por dia (saldo previsto do dia)\n";
$hojeD = date('Y-m-d');
$futuro = date('Y-m-d', strtotime('+60 day'));
$sd = saldo_investimentos_por_dia([$hojeD, $futuro, $hojeD]);
ok(count($sd) === 2, 'uma entrada por data, sem repetir');
igual($sd[$hojeD]['bruto'], total_investido(), 'hoje: bruto = total investido do sistema', 0.05);
igual($sd[$hojeD]['liquido'], total_investido(true), 'hoje: líquido = total líquido do sistema', 0.05);
ok($sd[$futuro]['bruto'] > $sd[$hojeD]['bruto'], 'saldo futuro maior (CDI)');
ok($sd[$futuro]['liquido'] <= $sd[$futuro]['bruto'], 'líquido nunca maior que o bruto');
ok(saldo_investimentos_por_dia([]) === [], 'sem datas, sem resultado');

echo "== rendimento do periodo (mes/ano): bruto e liquido, sem projecao\n";
$G = function (string $a, string $b): float { return pow(1.12, dias_uteis($a, $b) / 252); }; // pre-fixado 12% a.a.
$movInv = function (int $id, string $d, string $t, float $v): void {
    q_insert('INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)', [$id, $d, $t, $v]);
};
$de = '2026-03-01';
$ate = '2026-03-31';
$p1 = investimento_salvar(['nome' => 'Per Pré 12', 'produto' => 'tesouro', 'indexador' => 'pre', 'taxa_anual' => '12']);
$movInv($p1, '2026-01-05', 'aporte', 1000);
$inv1 = q_one('SELECT * FROM investimentos WHERE id = ?', [$p1]);
$r = rf_rendimento_periodo($inv1, rf_movs($p1), $de, $ate);
$esperado = 1000 * ($G('2026-01-05', $ate) - $G('2026-01-05', '2026-02-28'));
igual($r['bruto'], $esperado, 'bruto do mês = saldo final - saldo da véspera (sem aportes nem resgates)');
igual($r['liquido'], $esperado * 0.775, 'líquido = bruto menos 22,5% de IR (lote de 54 a 85 dias, sem IOF)');
ok($r['liquido'] < $r['bruto'], 'líquido menor que o bruto com IR');

// aporte e resgate no meio do periodo nao sao rendimento
$p2 = investimento_salvar(['nome' => 'Per Pré fluxo', 'produto' => 'tesouro', 'indexador' => 'pre', 'taxa_anual' => '12']);
$movInv($p2, '2026-01-05', 'aporte', 1000);
$movInv($p2, '2026-03-10', 'aporte', 500);
$inv2 = q_one('SELECT * FROM investimentos WHERE id = ?', [$p2]);
rf_resgatar($p2, 0, 200, '2026-03-20');
$r2 = rf_rendimento_periodo($inv2, rf_movs($p2), $de, $ate);
$saldoFim = (1000 * $G('2026-01-05', '2026-03-20') - 200) * $G('2026-03-20', $ate) + 500 * $G('2026-03-10', $ate);
$esperado2 = $saldoFim - 1000 * $G('2026-01-05', '2026-02-28') - 500 + 200;
igual($r2['bruto'], $esperado2, 'aporte de 500 e resgate de 200 no mês não entram no rendimento bruto');
$g2 = 500 * ($G('2026-03-10', $ate) - 1); // ganho do lote novo (21 dias): IOF de 30% e depois IR de 22,5%
igual($r2['liquido'], ($r2['bruto'] - $g2) * 0.775 + $g2 * 0.70 * 0.775, 'líquido com resgate: 77,5% do ganho do lote antigo (IR pago no resgate e estimado) + lote de 21 dias com IOF de 30% e IR');
igual($r2['aportes'], 500, 'aportes do período informados');
igual($r2['resgates'], 200, 'resgates brutos do período informados');
// o IR/IOF gravado no resgate (corrigido pelo usuario) e o que vale como imposto pago
q('UPDATE investimento_movs SET ir = ir + 1 WHERE investimento_id = ? AND tipo = ?', [$p2, 'resgate']);
$r2b = rf_rendimento_periodo($inv2, rf_movs($p2), $de, $ate);
igual($r2b['liquido'], $r2['liquido'] - 1, 'IR a mais cobrado pelo banco no resgate reduz o líquido exatamente em R$ 1,00');
igual($r2b['bruto'], $r2['bruto'], 'e não muda o bruto');

// movimentos futuros (agendados) nao entram: nada e projetado
$antesFut = rf_rendimento_periodo($inv2, rf_movs($p2), $de, $ate);
$movInv($p2, date('Y-m-d', strtotime('+20 day')), 'aporte', 700);
$movInv($p2, date('Y-m-d', strtotime('+10 day')), 'rendimento', 999);
$movInv($p2, '2026-04-15', 'aporte', 300);
$depFut = rf_rendimento_periodo($inv2, rf_movs($p2), $de, $ate);
igual($depFut['bruto'], $antesFut['bruto'], 'movimentos depois do fim do período não mudam o bruto');
igual($depFut['liquido'], $antesFut['liquido'], 'nem o líquido');

// periodo comeca antes do primeiro aporte
$p3 = investimento_salvar(['nome' => 'Per Pré tardio', 'produto' => 'tesouro', 'indexador' => 'pre', 'taxa_anual' => '12']);
$movInv($p3, '2026-03-10', 'aporte', 1000);
$r3 = rf_rendimento_periodo(q_one('SELECT * FROM investimentos WHERE id = ?', [$p3]), rf_movs($p3), $de, $ate);
igual($r3['bruto'], 1000 * ($G('2026-03-10', $ate) - 1), 'investimento que começou no mês: rendimento = saldo final - aplicado');

// isento: liquido = bruto; manual: reajuste negativo e rendimento informado entram
$p4 = investimento_salvar(['nome' => 'Per LCI pré', 'produto' => 'lci', 'indexador' => 'pre', 'taxa_anual' => '12']);
$movInv($p4, '2026-01-05', 'aporte', 1000);
$r4 = rf_rendimento_periodo(q_one('SELECT * FROM investimentos WHERE id = ?', [$p4]), rf_movs($p4), $de, $ate);
igual($r4['liquido'], $r4['bruto'], 'LCI isenta: líquido = bruto');
ok($r4['bruto'] > 0, 'LCI rendeu no mês');
$p5 = investimento_salvar(['nome' => 'Per Manual', 'produto' => 'acoes']);
$movInv($p5, '2026-01-05', 'aporte', 1000);
$movInv($p5, '2026-03-10', 'reajuste', -50);
$movInv($p5, '2026-03-12', 'rendimento', 20);
$r5 = rf_rendimento_periodo(q_one('SELECT * FROM investimentos WHERE id = ?', [$p5]), rf_movs($p5), $de, $ate);
igual($r5['bruto'], -30, 'manual: reajuste de -50 e rendimento de +20 dão -30 (pode ser negativo)');
igual($r5['liquido'], -30, 'manual sem imposto: líquido = bruto');
$r5ano = rf_rendimento_periodo(q_one('SELECT * FROM investimentos WHERE id = ?', [$p5]), rf_movs($p5), '2026-01-01', $ate);
igual($r5ano['bruto'], -30, 'ano: o aporte de janeiro não conta como rendimento');
$r6 = rf_rendimento_periodo($inv1, [], $de, $ate);
ok($r6['bruto'] == 0.0 && $r6['liquido'] == 0.0, 'sem movimentos, rendimento zero');

// total da carteira (inclui inativos) = soma dos investimentos
q('UPDATE investimentos SET ativo = 0 WHERE id = ?', [$p3]);
$tot = investimentos_rendimento_periodos($ate);
ok($tot['mes']['de'] === '2026-03-01' && $tot['ano']['de'] === '2026-01-01' && $tot['mes']['ate'] === $ate, 'mês e ano começam no dia 1 e vão até a data de hoje');
$somaMes = $somaAnoL = 0.0;
foreach (q_all('SELECT * FROM investimentos WHERE perfil_id = ?', [perfil_id()]) as $iv) {
    $somaMes += rf_rendimento_periodo($iv, rf_movs((int) $iv['id']), '2026-03-01', $ate)['bruto'];
    $somaAnoL += rf_rendimento_periodo($iv, rf_movs((int) $iv['id']), '2026-01-01', $ate)['liquido'];
}
igual($tot['mes']['bruto'], $somaMes, 'KPI do mês = soma dos investimentos (inclusive o inativo)');
igual($tot['ano']['liquido'], $somaAnoL, 'KPI líquido do ano = soma dos investimentos');

echo "== painel de um investimento (modal)\n";
$pn = investimento_painel($p2);
$hojePn = date('Y-m-d');
$acumPn = rf_rendimento_periodo($inv2, array_values(array_filter(rf_movs($p2), function ($m) use ($hojePn) { return $m['data'] <= $hojePn; })), '2026-01-05', $hojePn);
ok(!$pn['vazio'] && $pn['primeira_data'] === '2026-01-05', 'painel traz a primeira movimentação');
igual($pn['kpis']['acum_bruto'], $acumPn['bruto'], 'rendimento bruto acumulado do painel = motor');
igual($pn['kpis']['acum_liquido'], $acumPn['liquido'], 'rendimento líquido acumulado do painel = motor');
igual(array_sum($pn['serie']['rend_bruto']), $pn['kpis']['acum_bruto'], 'a soma dos rendimentos mensais fecha com o acumulado (bruto)', 0.05);
igual(array_sum($pn['serie']['rend_liquido']), $pn['kpis']['acum_liquido'], 'a soma dos rendimentos mensais fecha com o acumulado (líquido)', 0.05);
ok(count($pn['serie']['labels']) === count($pn['serie']['bruto']) && count($pn['serie']['labels']) === count($pn['serie']['rend_liquido']), 'séries com o mesmo tamanho');
igual(end($pn['serie']['bruto']), $pn['kpis']['saldo_bruto'], 'último ponto da série = saldo bruto de hoje');
igual(end($pn['serie']['liquido']), $pn['kpis']['saldo_liquido'], 'último ponto do líquido = saldo líquido de hoje');
igual($pn['composicao']['principal'] + $pn['composicao']['rendimento_liquido'] + $pn['composicao']['impostos'], $pn['kpis']['saldo_bruto'], 'composição (aplicado + rendimento + imposto) fecha com o saldo bruto', 0.02);
igual(end($pn['serie']['aplicado']), 1000 + 500 + 300 - 200, 'aplicado = aplicações − resgates até hoje (o aporte de 700 agendado para depois não entra)');
igual($pn['kpis']['aportes'], 1000 + 500 + 300, 'aportes do painel não incluem os futuros');
$pnVazio = investimento_painel(investimento_salvar(['nome' => 'Sem movimentos', 'produto' => 'cdb']));
ok($pnVazio['vazio'] === true && !isset($pnVazio['serie']), 'investimento sem movimentos devolve painel vazio');
lanca(function () { investimento_painel(999999); }, 'investimento de outro perfil ou inexistente é recusado');

echo "== painel: lotes, projeção e movimentações (modal)\n";
$totalMovs = (int) q_val('SELECT COUNT(*) FROM investimento_movs WHERE investimento_id = ?', [$p2]);
ok(count($pn['movs']) === $totalMovs, 'a lista traz todas as movimentações, inclusive as agendadas para depois');
ok($pn['movs'][0]['data'] >= end($pn['movs'])['data'], 'movimentações da mais nova para a mais antiga');
$futuros = array_filter($pn['movs'], function ($m) { return $m['futuro']; });
ok(count($futuros) === 2, 'as duas movimentações futuras vêm marcadas como agendadas');
$resg = array_values(array_filter($pn['movs'], function ($m) { return $m['tipo'] === 'resgate'; }));
ok(count($resg) === 1 && abs($resg[0]['valor'] - 200) < 0.005 && $resg[0]['ir'] > 0, 'resgate traz valor bruto, IR e IOF gravados');
igual(array_sum(array_column($pn['lotes'], 'valor')), $pn['kpis']['saldo_bruto'], 'soma dos lotes = saldo bruto', 0.02);
igual(array_sum(array_column($pn['lotes'], 'liquido')), $pn['kpis']['saldo_liquido'], 'soma do líquido dos lotes = saldo líquido', 0.02);
ok(count($pn['projecao']) === 12 && $pn['projecao'][11]['bruto'] > $pn['projecao'][0]['bruto'] * 0.99, 'projeção de 12 meses para investimento ativo');
ok($pn['cdi_anual'] !== null && $pn['regras'] !== '' && $pn['manual'] === false, 'CDI, regras de imposto e indicador de manual');
ok(investimento_painel($p5)['manual'] === true, 'investimento manual permite registrar rendimento');
q('UPDATE investimentos SET ativo = 0 WHERE id = ?', [$p5]);
$pnIna = investimento_painel($p5);
ok($pnIna['projecao'] === [] && $pnIna['cdi_anual'] === null && count($pnIna['movs']) === 3, 'inativo: sem projeção, mas com as movimentações');
ok($pnVazio['movs'] === [] && $pnVazio['lotes'] === [], 'investimento vazio: listas vazias');

echo "== Story 2.1: resgate liquido tolerancia, efetivado=0, lote negativo e IR 15%\n";
// 1) Resgate liquido dentro da tolerancia de 2% nao pode creditar valor maior que o bruto nem quebrar bruto = liq + IR + IOF
$cdbTol = investimento_salvar(['nome' => 'CDB Tol S21', 'produto' => 'cdb', 'percentual_cdi' => '100']);
q_insert("INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)", [$cdbTol, '2026-04-01', 'aporte', 10000]);
$totTol = rf_previa_resgate($cdbTol, null, date('Y-m-d'));
$pedidoAcima = round($totTol['liquido'] + min(50.0, $totTol['liquido'] * 0.01), 2);
$pvTol = rf_previa_resgate_liquido($cdbTol, $pedidoAcima, date('Y-m-d'));
ok($pvTol['liquido'] <= $pvTol['bruto'] + 0.001, 'resgate liquido dentro da tolerancia nunca credita acima do saldo bruto (liq=' . $pvTol['liquido'] . ', bruto=' . $pvTol['bruto'] . ')');
igual($pvTol['bruto'] - $pvTol['ir'] - $pvTol['iof'], $pvTol['liquido'], 'identidade bruto - IR - IOF = liquido preservada na tolerancia', 0.005);

// 2) Aplicacao pendente (efetivado=0) com data <= hoje nao duplica patrimonio (nao entra no saldo investido enquanto ainda esta na conta)
$contaPend = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [perfil_id(), 'Conta Pend S21', 'corrente', 5000]);
$cdbPend = investimento_salvar(['nome' => 'CDB Pend S21', 'produto' => 'cdb', 'percentual_cdi' => '100']);
rf_aplicar($contaPend, $cdbPend, 5000, date('Y-m-d'), false, 'Aplicacao pendente S21');
$saldoContaPend = saldos_por_conta()[$contaPend];
$invPendSaldo = rf_simular(q_one('SELECT * FROM investimentos WHERE id = ?', [$cdbPend]), rf_movs($cdbPend), date('Y-m-d'))['saldo_bruto'];
igual($saldoContaPend, 5000.0, 'aplicacao pendente mantem 5000 na conta');
igual($invPendSaldo, 0.0, 'aplicacao pendente (efetivado=0) nao entra no saldo do investimento (evita dupla contagem)', 0.005);

// 3) Rendimento/reajuste negativo maior que o saldo nao cria lote com saldo bruto negativo
$invNeg = investimento_salvar(['nome' => 'Manual Neg S21', 'produto' => 'outros', 'indexador' => 'manual', 'tributacao' => 'isento']);
q_insert("INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)", [$invNeg, '2026-01-10', 'aporte', 1000]);
q_insert("INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)", [$invNeg, '2026-02-10', 'rendimento', -1200]);
$simNeg = rf_simular(q_one('SELECT * FROM investimentos WHERE id = ?', [$invNeg]), rf_movs($invNeg), '2026-03-01');
ok($simNeg['saldo_bruto'] >= 0.0, 'rendimento negativo maior que o saldo nao gera saldo_bruto negativo (obtido ' . $simNeg['saldo_bruto'] . ')');

// 4) rf_posicao_inicial consegue atingir faixa de IR de 15% (> 720 dias)
$cdbAntigo = investimento_salvar(['nome' => 'CDB 2 anos S21', 'produto' => 'cdb', 'indexador' => 'pre', 'taxa_anual' => '12']);
// 740 dias corridos com 12% a.a. pre-fixado => faixa 15% de IR
$hoje21 = date('Y-m-d');
$d740 = date('Y-m-d', strtotime($hoje21 . ' -740 day'));
$f740 = pow(1.12, dias_uteis($d740, $hoje21) / 252);
$bruto740 = 10000.0;
$irAlvo15 = round(($bruto740 - $bruto740 / $f740) * 0.15, 2);
$pos21 = rf_posicao_inicial($cdbAntigo, $bruto740, $irAlvo15, $hoje21);
$diasPos21 = (int) round((strtotime($hoje21) - strtotime($pos21['data'])) / 86400);
ok($diasPos21 > 720, 'rf_posicao_inicial alcanca prazo > 720 dias para faixa de IR 15% (obtido ' . $diasPos21 . ' dias)');

echo "== Story 7.2: identidade bruto=liq+ir+iof em rf_previa_resgate, impostos gravados em rf_simular, reajuste zero e retroativo\n";
$inv72 = investimento_salvar(['nome' => 'CDB 72', 'produto' => 'cdb', 'taxa_anual' => '12', 'indexador' => 'pre', 'tributacao' => 'ir_regressivo']);
$ct72 = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [perfil_id(), 'Conta 72', 'corrente', 50000]);
$d72a = date('Y-m-d', strtotime('-10 day'));
rf_aplicar($ct72, $inv72, 1000.00, $d72a, true);
$prev72 = rf_previa_resgate($inv72, 333.33, date('Y-m-d'));
ok(abs($prev72['bruto'] - ($prev72['liquido'] + $prev72['ir'] + $prev72['iof'])) < 0.001, 'rf_previa_resgate mantem identidade exata bruto = liquido + ir + iof');

// Impostos gravados em movimento de resgate sao respeitados em rf_simular
$resgLiq72 = rf_previa_resgate_liquido($inv72, 200.00, date('Y-m-d'), '9.50', '1.25');
rf_resgatar_liquido($inv72, $ct72, 200.00, date('Y-m-d'), true, '', '9.50', '1.25');
$sim72 = rf_simular(rf_investimento($inv72), rf_movs($inv72), date('Y-m-d'));
ok(abs($sim72['ir_resgatado'] - 9.50) < 0.001 && abs($sim72['iof_resgatado'] - 1.25) < 0.001, 'rf_simular soma ir e iof efetivamente gravados no movimento de resgate');

// Reajuste negativo que zera o lote zera tambem o principal orfao
$invZera72 = investimento_salvar(['nome' => 'Manual Zera 72', 'produto' => 'manual']);
rf_aplicar($ct72, $invZera72, 500.00, date('Y-m-d', strtotime('-5 day')), true);
rf_reajustar($invZera72, 0.00, date('Y-m-d'));
$simZera72 = rf_simular(rf_investimento($invZera72), rf_movs($invZera72), date('Y-m-d'));
ok(abs($simZera72['principal']) < 0.001, 'reajuste negativo que zera o saldo nao deixa principal orfao (obtido ' . $simZera72['principal'] . ')');

// Resgate retroativo que tornaria saldo futuro insuficiente e bloqueado
$invRet72 = investimento_salvar(['nome' => 'Manual Ret 72', 'produto' => 'manual']);
rf_aplicar($ct72, $invRet72, 1000.00, date('Y-m-d', strtotime('-20 day')), true);
rf_resgatar($invRet72, $ct72, 800.00, date('Y-m-d', strtotime('-5 day')), true);
$bloqRet72 = false;
try {
    rf_previa_resgate($invRet72, 500.00, date('Y-m-d', strtotime('-10 day')));
} catch (InvalidArgumentException $e) {
    $bloqRet72 = true;
}
ok($bloqRet72, 'rf_previa_resgate bloqueia resgate retroativo que inviabilizaria resgate posterior ja gravado');

// Resgate na data de hoje tambem e bloqueado se inviabilizar resgate futuro ja agendado
$invFut72 = investimento_salvar(['nome' => 'Manual Fut 72', 'produto' => 'manual']);
rf_aplicar($ct72, $invFut72, 1000.00, date('Y-m-d', strtotime('-5 day')), true);
rf_resgatar($invFut72, $ct72, 800.00, date('Y-m-d', strtotime('+5 day')), false);
$bloqFut72 = false;
try {
    rf_previa_resgate($invFut72, 500.00, date('Y-m-d'));
} catch (InvalidArgumentException $e) {
    $bloqFut72 = true;
}
ok($bloqFut72, 'rf_previa_resgate hoje bloqueia resgate que inviabilizaria resgate futuro agendado');

echo "== Story 5.2 (E05-REQ-05): revalidacao de resgate liquido editado, mesma data e IR proporcional\n";
$invLiq52 = investimento_salvar(['nome' => 'Manual Liq 52', 'produto' => 'manual']);
rf_aplicar($ct72, $invLiq52, 1000.00, date('Y-m-d', strtotime('-20 day')), true);
rf_resgatar($invLiq52, $ct72, 700.00, date('Y-m-d', strtotime('-5 day')), true);
$bloqLiqEdit52 = false;
try {
    rf_previa_resgate_liquido($invLiq52, 250.00, date('Y-m-d', strtotime('-10 day')), '100.00', '0');
} catch (InvalidArgumentException $e) {
    $bloqLiqEdit52 = true;
}
ok($bloqLiqEdit52, 'rf_previa_resgate_liquido bloqueia quando IR/IOF manual eleva bruto e descobre resgate posterior');

// Mesmo dia: segundo resgate na mesma data que outro ja registrado
$invMesmoDia52 = investimento_salvar(['nome' => 'Manual Mesmo Dia 52', 'produto' => 'manual']);
$dtMd52 = date('Y-m-d', strtotime('-3 day'));
rf_aplicar($ct72, $invMesmoDia52, 1000.00, date('Y-m-d', strtotime('-10 day')), true);
rf_resgatar($invMesmoDia52, $ct72, 600.00, $dtMd52, true);
$prevMdOk = rf_previa_resgate($invMesmoDia52, 300.00, $dtMd52);
igual($prevMdOk['bruto'], 300.0, 'rf_previa_resgate permite segundo resgate na mesma data dentro do saldo');
$bloqMd52 = false;
try {
    rf_previa_resgate($invMesmoDia52, 500.00, $dtMd52);
} catch (InvalidArgumentException $e) {
    $bloqMd52 = true;
}
ok($bloqMd52, 'rf_previa_resgate bloqueia segundo resgate na mesma data quando estoura saldo');

// rf_simular escala/zera IR e IOF gravados quando saldo e menor que valor do resgate
$invSim52 = ['id' => 9999, 'produto' => 'manual', 'tributacao' => 'ir_regressivo', 'indexador' => 'manual', 'taxa_anual' => 0, 'percentual_cdi' => 0];
$simParc52 = rf_simular($invSim52, [
    ['data' => '2026-01-01', 'tipo' => 'aporte', 'valor' => 1000.0],
    ['data' => '2026-01-10', 'tipo' => 'resgate', 'valor' => 2000.0, 'ir' => 100.0, 'iof' => 20.0, 'lancamento_id' => 1],
], '2026-01-10');
ok(abs($simParc52['ir_resgatado'] - 50.0) < 0.001 && abs($simParc52['iof_resgatado'] - 10.0) < 0.001, 'rf_simular escala IR e IOF proporcionalmente quando saldo < valor do resgate');
$simZero52 = rf_simular($invSim52, [
    ['data' => '2026-01-10', 'tipo' => 'resgate', 'valor' => 500.0, 'ir' => 50.0, 'iof' => 10.0, 'lancamento_id' => 1],
], '2026-01-10');
ok(abs($simZero52['ir_resgatado']) < 0.001 && abs($simZero52['iof_resgatado']) < 0.001, 'rf_simular zera IR e IOF quando saldo e zero no momento do resgate');

echo "== Story 3.2: InvestimentoService bordas, rotulos, USD e isolamento perfil_id\n";
// inv_tipo_legado e inv_rotulo_indexador
ok(inv_tipo_legado('cdb') === 'renda_fixa' && inv_tipo_legado('tesouro') === 'renda_fixa', 'inv_tipo_legado mapeia renda fixa');
ok(inv_tipo_legado('acoes') === 'acoes' && inv_tipo_legado('fii') === 'fii' && inv_tipo_legado('desconhecido') === 'outro', 'inv_tipo_legado mapeia variavel e fallback outro');
ok(inv_rotulo_indexador(['indexador' => 'cdi', 'percentual_cdi' => 110]) === '110% do CDI', 'inv_rotulo_indexador CDI inteiro');
ok(inv_rotulo_indexador(['indexador' => 'cdi', 'percentual_cdi' => 102.5]) === '102,5% do CDI', 'inv_rotulo_indexador CDI decimal');
ok(inv_rotulo_indexador(['indexador' => 'pre', 'taxa_anual' => 13.5]) === '13,50% a.a. (pré-fixado)', 'inv_rotulo_indexador pre');
ok(inv_rotulo_indexador(['indexador' => 'poupanca']) === 'Poupança', 'inv_rotulo_indexador poupanca');
ok(inv_rotulo_indexador(['indexador' => 'manual', 'taxa_anual' => 0]) === 'Manual', 'inv_rotulo_indexador manual sem taxa');
ok(inv_rotulo_indexador(['indexador' => 'manual', 'taxa_anual' => 8.5]) === 'Manual (8,50% a.a. estimado)', 'inv_rotulo_indexador manual com taxa');

// investimento_salvar: validacoes e bordas
lanca(function () { investimento_salvar(['nome' => '   ', 'produto' => 'cdb']); }, 'investimento_salvar recusa nome vazio');
lanca(function () { investimento_salvar(['nome' => 'CDB Zero', 'produto' => 'cdb', 'percentual_cdi' => 0]); }, 'investimento_salvar recusa CDI <= 0');
lanca(function () { investimento_salvar(['nome' => 'Inexistente', 'produto' => 'cdb'], 999999); }, 'investimento_salvar recusa edicao de id inexistente');

$invUsd32 = investimento_salvar([
    'nome' => 'ETF US 32',
    'produto' => 'invalido',
    'percentual_cdi' => 1500,
    'taxa_anual' => 1200,
    'liquidez' => 'vencimento',
    'moeda' => 'USD',
    'instituicao' => 'Avenue',
]);
$rowUsd32 = q_one('SELECT * FROM investimentos WHERE id = ?', [$invUsd32]);
ok($rowUsd32['tipo'] === 'outro' && $rowUsd32['indexador'] === 'manual' && $rowUsd32['moeda'] === 'USD' && $rowUsd32['liquidez'] === 'vencimento', 'investimento_salvar aplica fallback de produto e grava moeda USD');
ok((float) $rowUsd32['taxa_anual'] === 999.0 && (float) $rowUsd32['percentual_cdi'] === 1000.0, 'investimento_salvar aplica clamp em taxa_anual e percentual_cdi');
investimento_salvar(['nome' => 'ETF US 32 Editado', 'produto' => 'acoes', 'moeda' => 'USD'], $invUsd32);
ok(q_val('SELECT nome FROM investimentos WHERE id = ?', [$invUsd32]) === 'ETF US 32 Editado', 'investimento_salvar edita registro existente do mesmo perfil');

// investimentos_com_saldo($ate) com data especifica e moeda USD
q_insert("INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)", [$invUsd32, '2026-01-10', 'aporte', 1000]);
q_insert("INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)", [$invUsd32, '2026-02-10', 'aporte', 500]);
$listaJan32 = investimentos_com_saldo('2026-01-31');
$itemJan32 = null;
foreach ($listaJan32 as $it) {
    if ((int) $it['id'] === $invUsd32) {
        $itemJan32 = $it;
        break;
    }
}
ok($itemJan32 !== null && $itemJan32['moeda'] === 'USD' && abs($itemJan32['saldo'] - 1000.0) < 0.01, 'investimentos_com_saldo($ate) filtra movimentos posteriores e preserva moeda USD');

// Isolamento entre perfis (perfil_id())
$perfilOrigInv = perfil_id();
$uidOutroInv = q_insert("INSERT INTO usuarios (nome, email, senha_hash, papel, ativo) VALUES ('Outro Inv', 'outro_inv32@teste.local', 'x', 'usuario', 1)");
$perfilOutroInv = criar_perfil($uidOutroInv, 'Outro Inv', 'PF', null);
$_SESSION['perfil_id'] = $perfilOutroInv;
ok(investimentos_com_saldo('2026-03-31') === [], 'investimentos_com_saldo isolado por perfil_id (perfil B nao ve perfil A)');
$rendOutroInv = investimentos_rendimento_periodos('2026-03-31');
ok($rendOutroInv['mes']['bruto'] == 0.0 && $rendOutroInv['ano']['bruto'] == 0.0, 'investimentos_rendimento_periodos isolado por perfil_id');
lanca(function () use ($invUsd32) { investimento_painel($invUsd32); }, 'investimento_painel recusa acesso a investimento de outro perfil');
lanca(function () use ($invUsd32) { investimento_salvar(['nome' => 'Sequestro', 'produto' => 'acoes'], $invUsd32); }, 'investimento_salvar recusa edicao de investimento de outro perfil');
$_SESSION['perfil_id'] = $perfilOrigInv;

echo "\n" . ($falhas ? "$falhas FALHA(S)\n" : "TODOS OS TESTES PASSARAM\n");
exit($falhas ? 1 : 0);
