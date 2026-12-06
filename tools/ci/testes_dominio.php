<?php
declare(strict_types=1);

/**
 * Testes de regra de negocio contra SQLite em memoria (sem MySQL).
 * Uso: php tools/ci/testes_dominio.php [caminho-da-planilha.xlsx]
 */

putenv('DB_DRIVER=sqlite');
putenv('DB_SQLITE=:memory:');

require __DIR__ . '/../../sistema/bootstrap.php';

require __DIR__ . '/sqlite_schema.php';
$sql = schema_sqlite();
db()->exec($sql);

$falhas = 0;
function ok(bool $cond, string $msg): void
{
    global $falhas;
    echo ($cond ? '  [ok] ' : '  [FALHA] ') . $msg . "\n";
    if (!$cond) {
        $falhas++;
    }
}
function igual($a, $b, string $msg): void
{
    ok(abs((float) $a - (float) $b) < 0.005, $msg . " (esperado $b, obtido $a)");
}

$uid = q_insert('INSERT INTO usuarios (nome, email, senha_hash) VALUES (?,?,?)', ['T', 't@t', 'x']);
$_SESSION['usuario_id'] = $uid;
garantir_perfil();
echo "== cadastros\n";
ok(count(categorias_do_perfil('despesa')) >= 5, 'categorias padrão criadas');

$itau = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [perfil_id(), 'Itaú', 'corrente', 1000]);
$nu = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [perfil_id(), 'Nubank', 'corrente', 0]);
$cartao = q_insert('INSERT INTO cartoes (perfil_id, nome, conta_pagamento_id, limite, dia_fechamento, dia_vencimento) VALUES (?,?,?,?,?,?)', [perfil_id(), 'Visa', $itau, 5000, 25, 5]);
$cartaoRow = q_one('SELECT * FROM cartoes WHERE id = ?', [$cartao]);

echo "== fatura do cartao (fecha 25, vence 5)\n";
ok(fatura_mes_da_compra($cartaoRow, '2026-03-10') === '2026-04', 'compra antes do fechamento vence no mês seguinte');
ok(fatura_mes_da_compra($cartaoRow, '2026-03-26') === '2026-05', 'compra após fechamento vai para a fatura seguinte');
$c2 = ['dia_fechamento' => 5, 'dia_vencimento' => 15];
ok(fatura_mes_da_compra($c2, '2026-03-04') === '2026-03', 'vencimento depois do fechamento fica no mesmo mês');

echo "== lancamentos\n";
igual(criar_lancamento(['tipo' => 'receita', 'descricao' => 'Salário', 'valor' => '5.000,00', 'data' => '05/11/2026', 'efetivado' => 1, 'conta_id' => $itau]), 1, 'receita criada');
igual(saldo_total_contas(), 6000, 'saldo = inicial + receita efetivada');
criar_lancamento(['tipo' => 'despesa', 'descricao' => 'Notebook', 'valor' => '1000', 'data' => '2026-11-01', 'conta_id' => $itau, 'repeticao' => 'parcelado', 'qtd' => 3]);
igual(q_val("SELECT COUNT(*) FROM lancamentos WHERE descricao LIKE 'Notebook (%/3)'"), 3, '3 parcelas geradas');
igual(q_val("SELECT SUM(valor) FROM lancamentos WHERE descricao LIKE 'Notebook%'"), 1000, 'parcelas somam o total');
igual(q_val("SELECT valor FROM lancamentos WHERE descricao = 'Notebook (1/3)'"), 333.34, 'resto de centavos vai na 1ª parcela');
criar_lancamento(['tipo' => 'transferencia', 'descricao' => 'Reserva', 'valor' => '200', 'data' => '2026-11-02', 'efetivado' => 1, 'conta_id' => $itau, 'conta_destino_id' => $nu]);
igual(saldo_total_contas(), 6000, 'transferência não altera saldo total');
igual(saldos_por_conta()[$nu], 200, 'transferência credita conta destino');
try {
    criar_lancamento(['tipo' => 'despesa', 'descricao' => 'x', 'valor' => 10, 'data' => '2026-11-01', 'conta_id' => 99999]);
    ok(false, 'conta de outro perfil deve ser rejeitada');
} catch (InvalidArgumentException $e) {
    ok(true, 'conta inexistente/de outro perfil rejeitada');
}

echo "== cartao e pagamento de fatura\n";
criar_lancamento(['tipo' => 'despesa', 'descricao' => 'Mercado', 'valor' => '300', 'data' => '2026-11-10', 'cartao_id' => $cartao]);
criar_lancamento(['tipo' => 'despesa', 'descricao' => 'Farmácia', 'valor' => '100', 'data' => '2026-11-12', 'cartao_id' => $cartao]);
igual(fatura_total($cartao, '2026-12'), 400, 'fatura de dez soma compras de nov');
igual(saldo_total_contas(), 6000, 'compra no cartão não mexe no saldo');
igual(limite_utilizado($cartaoRow), 400, 'limite utilizado');
pagar_fatura($cartao, '2026-12', $itau, '2026-12-05');
igual(saldos_por_conta()[$itau], 6000 - 200 - 400, 'pagamento debita a conta');
igual(limite_utilizado($cartaoRow), 0, 'limite liberado após pagar');
reabrir_fatura($cartao, '2026-12');
igual(saldos_por_conta()[$itau], 6000 - 200, 'reabrir fatura devolve o saldo');

echo "== importacao da planilha modelo\n";
$arq = $argv[1] ?? __DIR__ . '/../../RELATORIO_TRANSACOES_47bb7992-f61e-478b-8a22-db3050e67e53.xlsx';
if (is_file($arq)) {
    $r = importar_ler_arquivo($arq, basename($arq));
    ok(count($r['linhas']) > 50, 'linhas lidas: ' . count($r['linhas']));
    $tipos = array_count_values(array_column($r['linhas'], 'tipo'));
    echo '  tipos: ' . json_encode($tipos) . "\n";
    ok(isset($tipos['transferencia']), 'aba de transferências lida');
    $an = importar_analisar($r['linhas']);
    echo '  contas no arquivo: ' . implode(', ', array_map(fn($c) => $c['nome'] . ($c['sugestao'] ? '✓' : '?'), $an['contas'])) . "\n";
    $mapC = [];
    foreach ($an['contas'] as $k => $c) {
        $mapC[$k] = $c['sugestao'] ?: 'novo';
    }
    $mapK = [];
    foreach ($an['categorias'] as $tipo => $lista) {
        foreach ($lista as $k => $c) {
            $mapK["$tipo|$k"] = $c['sugestao'] ?: 'novo';
        }
    }
    $antes = (int) q_val('SELECT COUNT(*) FROM lancamentos');
    $st = importar_aplicar($r['linhas'], $mapC, $mapK, basename($arq));
    echo '  resultado: ' . json_encode($st) . "\n";
    ok($st['importados'] > 50, 'lançamentos importados');
    igual((int) q_val('SELECT COUNT(*) FROM lancamentos') - $antes, $st['importados'], 'contagem no banco confere');
    $st2 = importar_aplicar($r['linhas'], $mapC, $mapK, basename($arq));
    igual($st2['importados'], 0, 'reimportar não duplica');
    ok($st2['duplicados'] === $st['importados'], 'reimportação detecta duplicados');
    ok((int) q_val('SELECT COUNT(*) FROM lancamentos WHERE parcela_total IS NOT NULL AND importacao_id IS NOT NULL') > 5, 'parcelas "(n/m)" reconhecidas');
}

echo "== projecao\n";
$p = projetar(12, true);
ok(count($p['serie']) === 12, '12 meses projetados');
ok($p['serie'][0]['mes'] === date('Y-m'), 'começa no mês atual');
echo '  saldo atual ' . $p['saldo_atual'] . ' | final ' . end($p['serie'])['saldo'] . ' | média desp ' . $p['media_despesas'] . "\n";
$p2 = projetar(6, false, 500);
ok($p2['serie'][5]['investido'] > 0, 'aporte mensal acumula no patrimônio investido');

echo "== dashboard\n";
$rm = resumo_mes('2026-11');
ok($rm['rec'] > 0, 'resumo do mês com receitas');
ok(count(despesas_por_categoria('2026-11')) > 0, 'despesas por categoria');

echo "== Story 7.1: pagamento parcial bloqueado se prox fatura paga, protecao de ajuste=restante/saldo e espacamento dia 31\n";
$ct71 = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [perfil_id(), 'Conta 71', 'corrente', 5000]);
$cc71 = q_insert('INSERT INTO cartoes (perfil_id, nome, limite, dia_fechamento, dia_vencimento) VALUES (?,?,?,?,?)', [perfil_id(), 'Card 71', 5000, 10, 20]);
// Compra na fatura 2026-08 e compra na fatura 2026-09, pagando 2026-09 antecipadamente
criar_lancamento(['tipo' => 'despesa', 'descricao' => 'Compra Ago 71', 'valor' => '200', 'data' => '2026-08-05', 'cartao_id' => $cc71, 'fatura_mes' => '2026-08']);
criar_lancamento(['tipo' => 'despesa', 'descricao' => 'Compra Set 71', 'valor' => '100', 'data' => '2026-09-05', 'cartao_id' => $cc71, 'fatura_mes' => '2026-09']);
pagar_fatura($cc71, '2026-09', $ct71, '2026-09-20', 100);
$bloqParcial71 = false;
try {
    pagar_fatura($cc71, '2026-08', $ct71, '2026-08-20', 120);
} catch (InvalidArgumentException $e) {
    $bloqParcial71 = true;
}
ok($bloqParcial71, 'pagar_fatura parcial bloqueia quando fatura seguinte ja esta paga');
// Agora pagar 2026-08 parcial numa fatura 2026-10 -> 2026-11 aberta e testar protecao de ajuste=restante
criar_lancamento(['tipo' => 'despesa', 'descricao' => 'Compra Out 71', 'valor' => '300', 'data' => '2026-10-05', 'cartao_id' => $cc71, 'fatura_mes' => '2026-10']);
pagar_fatura($cc71, '2026-10', $ct71, '2026-10-20', 100);
$idRest71 = (int) q_val("SELECT id FROM lancamentos WHERE perfil_id = ? AND cartao_id = ? AND ajuste = 'restante' LIMIT 1", [perfil_id(), $cc71]);
ok($idRest71 > 0, 'saldo restante criado em 2026-11');
$bloqEditRest = false;
try {
    atualizar_lancamento($idRest71, ['tipo' => 'despesa', 'descricao' => 'Hack', 'valor' => '1', 'data' => '2026-10-20', 'cartao_id' => $cc71, 'fatura_mes' => '2026-11']);
} catch (InvalidArgumentException $e) {
    $bloqEditRest = true;
}
ok($bloqEditRest, 'atualizar_lancamento bloqueia edicao de ajuste=restante');
$bloqExclRest = false;
try {
    excluir_lancamento($idRest71);
} catch (InvalidArgumentException $e) {
    $bloqExclRest = true;
}
ok($bloqExclRest, 'excluir_lancamento bloqueia exclusao de ajuste=restante');
ok(lote_aplicar([$idRest71], 'excluir') === 0, 'lote excluir nao remove ajuste=restante');
reajustar_saldo($ct71, 4000, 'transacao', 'Aj Saldo 71');
$idAjSaldo71 = (int) q_val("SELECT id FROM lancamentos WHERE perfil_id = ? AND conta_id = ? AND ajuste = 'saldo' ORDER BY id DESC LIMIT 1", [perfil_id(), $ct71]);
$ct71b = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [perfil_id(), 'Conta 71B', 'corrente', 0]);
alternar_efetivado($idAjSaldo71);
ok((int) q_val('SELECT efetivado FROM lancamentos WHERE id = ?', [$idAjSaldo71]) === 1, 'alternar_efetivado nao desefetiva ajuste=saldo');
ok(lote_aplicar([$idAjSaldo71], 'pendente') === 0, 'lote pendente nao altera ajuste=saldo');
ok(lote_aplicar([$idAjSaldo71], 'conta', $ct71b) === 0, 'lote conta nao move ajuste=saldo para outra conta');

// Reclassificacao ao mudar ciclo do cartao preserva meses consecutivos de parcelas ancoradas no dia 31
$ccParc71 = q_insert('INSERT INTO cartoes (perfil_id, nome, limite, dia_fechamento, dia_vencimento) VALUES (?,?,?,?,?)', [perfil_id(), 'Card Parc 71', 5000, 28, 5]);
criar_lancamento(['tipo' => 'despesa', 'descricao' => 'Parc 31', 'valor' => '300', 'data' => '2027-01-31', 'cartao_id' => $ccParc71, 'repeticao' => 'parcelado', 'qtd' => 3]);
cartao_atualizar($ccParc71, 'Card Parc 71', 5000, 29, 5, null);
$mesesParc71 = array_column(q_all("SELECT fatura_mes FROM lancamentos WHERE perfil_id = ? AND cartao_id = ? ORDER BY parcela_num", [perfil_id(), $ccParc71]), 'fatura_mes');
ok(count(array_unique($mesesParc71)) === 3, 'cartao_atualizar preserva 3 faturas distintas ao mudar fechamento de 28 para 29 em parcelas dia 31');

echo "== Story 5.2 (E05-REQ-03/06): protecao de ajuste=saldo/fatura e filtros do DashboardService\n";
$bloqSaldoTipo = false;
try {
    atualizar_lancamento($idAjSaldo71, ['tipo' => 'transferencia', 'descricao' => 'Aj', 'valor' => '10', 'data' => date('Y-m-d'), 'efetivado' => 1, 'conta_id' => $ct71, 'conta_destino_id' => $ct71b]);
} catch (InvalidArgumentException $e) {
    $bloqSaldoTipo = true;
}
ok($bloqSaldoTipo, 'atualizar_lancamento bloqueia alteracao de tipo em ajuste=saldo');

ajustar_fatura($cc71, '2027-02', 50);
$idAjFat52 = (int) q_val("SELECT id FROM lancamentos WHERE perfil_id = ? AND cartao_id = ? AND ajuste = 'fatura' ORDER BY id DESC LIMIT 1", [perfil_id(), $cc71]);
$bloqEditFat = false;
try {
    atualizar_lancamento($idAjFat52, ['tipo' => 'despesa', 'descricao' => 'Aj Fat', 'valor' => '60', 'data' => '2027-02-01', 'cartao_id' => $cc71, 'fatura_mes' => '2027-02']);
} catch (InvalidArgumentException $e) {
    $bloqEditFat = true;
}
ok($bloqEditFat, 'atualizar_lancamento bloqueia edicao direta de ajuste=fatura');

// DashboardService exclui ajuste=saldo e importacoes tipo=historico, e trata $ym invalido
$ymDash52 = '2028-04';
$ctDash52 = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [perfil_id(), 'Conta Dash 52', 'corrente', 0]);
criar_lancamento(['tipo' => 'despesa', 'descricao' => 'Gasto Real 52', 'valor' => '120', 'data' => $ymDash52 . '-10', 'efetivado' => 1, 'conta_id' => $ctDash52]);
q_insert("INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, conta_id, ajuste) VALUES (?,?,?,?,?,?,?,?)", [perfil_id(), 'despesa', 'Reajuste 52', 500, $ymDash52 . '-11', 1, $ctDash52, 'saldo']);
$impHist52 = q_insert("INSERT INTO importacoes (perfil_id, arquivo, tipo, qtd_importados) VALUES (?,?,?,?)", [perfil_id(), 'hist.xlsx', 'historico', 1]);
q_insert("INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, conta_id, importacao_id) VALUES (?,?,?,?,?,?,?,?)", [perfil_id(), 'despesa', 'Historico 52', 800, $ymDash52 . '-12', 1, $ctDash52, $impHist52]);

$resDash52 = resumo_mes($ymDash52);
igual($resDash52['desp'], 120.0, 'resumo_mes exclui ajuste=saldo e importacao historico');
$catDash52 = despesas_por_categoria($ymDash52);
$totCat52 = array_sum(array_map('floatval', array_column($catDash52, 'total')));
igual($totCat52, 120.0, 'despesas_por_categoria exclui ajuste=saldo e importacao historico');
$rdMeses52 = receitas_despesas_meses(0, 0, $ymDash52);
igual($rdMeses52[$ymDash52]['desp'], 120.0, 'receitas_despesas_meses exclui ajuste=saldo e importacao historico');
$resInv52 = resumo_mes('2028-13');
ok($resInv52['rec'] === 0.0 && $resInv52['desp'] === 0.0, 'resumo_mes com $ym invalido retorna zeros sem warning');
ok(despesas_por_categoria('invalido') === [], 'despesas_por_categoria com $ym invalido retorna array vazio');

echo "\n" . ($falhas ? "$falhas FALHA(S)\n" : "TODOS OS TESTES PASSARAM\n");
exit($falhas ? 1 : 0);
