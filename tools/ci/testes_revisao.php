<?php
declare(strict_types=1);

/**
 * Testes da revisao geral de 27/10/2026: leitura de valores (parse_valor), mes valido, "Saldo restante" fora dos totais,
 * totais da lista de lancamentos, projecao sem dupla contagem, resgate pelo liquido, series fixas, categoria por tipo,
 * administradores por espaco, bloqueio de tentativas de login, pareamento de extratos e limites do leitor de planilhas.
 * Uso: php tools/ci/testes_revisao.php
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
function lanca(callable $f, string $msg, string $trecho = ''): void
{
    try {
        $f();
        ok(false, $msg);
    } catch (InvalidArgumentException $e) {
        ok($trecho === '' || mb_stripos($e->getMessage(), $trecho) !== false, $msg . ' [' . $e->getMessage() . ']');
    }
}

$GLOBALS['FIN_BCB_MOCK'] = function (string $serie, string $ini, string $fim): array {
    $out = [];
    for ($d = $ini; $d <= $fim; $d = add_dias($d, 1)) {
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

/** Novo usuario com perfil proprio (os testes nao compartilham dados). */
function novo_usuario(string $email, string $papel = 'admin', ?int $dono = null): int
{
    $uid = q_insert('INSERT INTO usuarios (nome, email, senha_hash, papel, dono_id) VALUES (?,?,?,?,?)', ['T', $email, 'x', $papel, $dono]);
    $_SESSION['usuario_id'] = $uid;
    unset($_SESSION['perfil_id']);
    garantir_perfil();
    return $uid;
}

$hoje = date('Y-m-d');
$mesIni = date('Y-m-01');

echo "== parse_valor: milhar brasileiro sem virgula e taxas\n";
igual(parse_valor('1.500'), 1500, '"1.500" é mil e quinhentos, não 1,5', 0);
igual(parse_valor('1.234.567'), 1234567, 'vários milhares', 0);
igual(parse_valor('R$ 2.000'), 2000, 'com R$', 0);
igual(parse_valor('-1.500'), -1500, 'negativo', 0);
igual(parse_valor('1.234,56'), 1234.56, 'formato brasileiro completo', 0.001);
igual(parse_valor('1,5'), 1.5, 'vírgula decimal', 0.001);
igual(parse_valor('12.5'), 12.5, 'um decimal com ponto segue decimal', 0.001);
igual(parse_valor('0.500'), 0.5, 'zero à esquerda segue decimal', 0.001);
igual(parse_valor('1234.567'), 1234.567, 'mais de 3 dígitos antes do ponto segue decimal', 0.0001);
igual(parse_valor('1234.56'), 1234.56, 'decimal com ponto', 0.001);
igual(parse_valor(13.875), 13.875, 'número já é número', 0.0001);
igual(parse_valor('13.875', false), 13.875, 'taxa: o ponto é sempre decimal', 0.0001);
igual(parse_valor('110.500', false), 110.5, 'percentual com 3 casas', 0.0001);

echo "== mes_valido\n";
ok(mes_valido('2026-12', '2000-01') === '2026-12', 'mês válido');
ok(mes_valido('2026-13', '2000-01') === '2000-01', 'mês 13 cai no padrão');
ok(mes_valido('2026-00', '2000-01') === '2000-01', 'mês 00 cai no padrão');
ok(mes_valido(null, 'x') === 'x' && mes_valido(['a'], 'x') === 'x', 'não texto cai no padrão');
ok(mes_valido('todos', '2000-01', ['todos']) === 'todos', 'valor extra permitido');

echo "== 'Saldo restante' do pagamento parcial nao e despesa nova; pagamento de fatura nao conta duas vezes\n";
novo_usuario('a@t');
ok(receitas_despesas_meses(0, 0, '2026-13') !== [], 'base inválida não quebra o gráfico');
$itau = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [perfil_id(), 'Itaú', 'corrente', 5000]);
$cartao = q_insert('INSERT INTO cartoes (perfil_id, nome, conta_pagamento_id, limite, dia_fechamento, dia_vencimento) VALUES (?,?,?,?,?,?)', [perfil_id(), 'Visa', $itau, 9000, 25, 5]);
$cat = categorias_do_perfil('despesa')[0];
criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'Compra grande', 'valor' => 1000, 'data' => $hoje, 'cartao_id' => $cartao, 'categoria_id' => $cat['id']]);
$ym = fatura_mes_da_compra(q_one('SELECT * FROM cartoes WHERE id = ?', [$cartao]), $hoje);
pagar_fatura($cartao, $ym, $itau, $hoje, '300');
$prox = substr(add_meses($ym . '-01', 1), 0, 7);
igual(fatura_total($cartao, $prox), 700, 'a fatura seguinte recebeu os 700 restantes (cobrança real do cartão)');
ok(faturas_do_cartao(q_one('SELECT * FROM cartoes WHERE id = ?', [$cartao]))[0]['parcial'] === true, 'a fatura paga é marcada como parcial');
$meses = [];
for ($k = 0; $k <= 3; $k++) {
    $meses[] = substr(add_meses($mesIni, $k), 0, 7);
}
$somaResumo = 0.0;
$somaCat = 0.0;
foreach ($meses as $m) {
    $somaResumo += resumo_mes($m)['desp'];
    foreach (despesas_por_categoria($m) as $c) {
        $somaCat += (float) $c['total'];
    }
}
igual($somaResumo, 1000, 'resumo do mês: despesas somam só os 1.000 da compra (sem os 700 de novo nem o pagamento)');
igual($somaCat, 1000, 'despesas por categoria: idem');
$serie = receitas_despesas_meses(0, 3);
igual(array_sum(array_column($serie, 'desp')), 1000, 'gráfico receitas × despesas: idem');
$todos = 'l.perfil_id = ?';
$t = lancamentos_totais($todos, [perfil_id()], 0);
igual($t['desp'], 1000, 'lista de lançamentos sem filtro de conta: 1.000 (compra), sem o pagamento da fatura e sem o restante');
$tc = lancamentos_totais($todos . ' AND (l.conta_id = ? OR l.conta_destino_id = ?)', [perfil_id(), $itau, $itau], $itau);
igual($tc['desp'], 300, 'filtrando pela conta: sai da conta o pagamento de 300');
igual(saldos_por_conta()[$itau], 5000 - 300, 'o saldo da conta continua descontando o que foi pago');
reabrir_fatura($cartao, $ym);
igual(fatura_total($cartao, $prox), 0, 'reabrir remove o saldo restante');

echo "== categoria precisa ser do tipo do lancamento\n";
$catRec = categorias_do_perfil('receita')[0];
lanca(function () use ($itau, $catRec) {
    criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'X', 'valor' => 10, 'data' => date('Y-m-d'), 'conta_id' => $itau, 'categoria_id' => $catRec['id']]);
}, 'despesa com categoria de receita é recusada', 'categoria');
$idRec = criar_lancamento_ids(['tipo' => 'receita', 'descricao' => 'R', 'valor' => 10, 'data' => $hoje, 'conta_id' => $itau])[0];
$idDesp = criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'D', 'valor' => 10, 'data' => $hoje, 'conta_id' => $itau])[0];
igual(lote_aplicar([$idRec, $idDesp], 'categoria', (string) $cat['id']), 1, 'em lote, categoria de despesa só vai para a despesa', 0);
igual(lote_aplicar([$idRec, $idDesp], 'categoria', (string) $catRec['id']), 1, 'e a de receita só para a receita', 0);

echo "== excluir em lote o fim de uma serie fixa encerra a serie (nao volta sozinha)\n";
$ids = criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'Assinatura A', 'valor' => 50, 'data' => $hoje, 'conta_id' => $itau, 'repeticao' => 'fixa', 'periodo' => 'mes']);
ok(count($ids) >= 20, 'a série fixa foi gerada até o horizonte (' . count($ids) . ' ocorrências)');
$grupoA = q_val('SELECT grupo_id FROM lancamentos WHERE id = ?', [$ids[0]]);
$fimAntes = q_val('SELECT MAX(data) FROM lancamentos WHERE grupo_id = ?', [$grupoA]);
lote_aplicar(array_slice($ids, -3), 'excluir');
igual((int) q_val("SELECT COUNT(*) FROM lancamentos WHERE grupo_id = ? AND recorrencia = 'fixa'", [$grupoA]), 0, 'a série deixou de ser "fixa" (acabou ali)', 0);
recorrencias_estender();
ok(q_val('SELECT MAX(data) FROM lancamentos WHERE grupo_id = ?', [$grupoA]) < $fimAntes, 'as ocorrências excluídas não foram recriadas');
$ids2 = criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'Assinatura B', 'valor' => 50, 'data' => $hoje, 'conta_id' => $itau, 'repeticao' => 'fixa', 'periodo' => 'mes']);
$grupoB = q_val('SELECT grupo_id FROM lancamentos WHERE id = ?', [$ids2[0]]);
$totalB = (int) q_val('SELECT COUNT(*) FROM lancamentos WHERE grupo_id = ?', [$grupoB]);
lote_aplicar([$ids2[5]], 'excluir');
recorrencias_estender();
igual((int) q_val('SELECT COUNT(*) FROM lancamentos WHERE grupo_id = ?', [$grupoB]), $totalB - 1, 'excluir uma do meio não encerra a série nem recria a ocorrência', 0);
ok((int) q_val("SELECT COUNT(*) FROM lancamentos WHERE grupo_id = ? AND recorrencia = 'fixa'", [$grupoB]) === $totalB - 1, 'e a série continua fixa');

echo "== projecao: o que ja aconteceu neste mes nao entra de novo na media\n";
novo_usuario('p@t');
$cp = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [perfil_id(), 'Conta', 'corrente', 0]);
$cartaoP = q_insert('INSERT INTO cartoes (perfil_id, nome, conta_pagamento_id, limite, dia_fechamento, dia_vencimento) VALUES (?,?,?,?,?,?)', [perfil_id(), 'Cartao', $cp, 9000, 25, 5]);
for ($k = 1; $k <= 3; $k++) {
    criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'Gasto mês -' . $k, 'valor' => 3000, 'data' => add_meses($mesIni, -$k), 'conta_id' => $cp, 'efetivado' => 1]);
}
$p0 = projetar(3, true);
igual($p0['media_despesas'], 3000, 'média de despesas avulsas dos 3 meses anteriores');
igual($p0['serie'][0]['despesas'], 3000, 'sem nada neste mês, o mês atual projeta a média inteira');
criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'Já pago neste mês', 'valor' => 1000, 'data' => $mesIni, 'conta_id' => $cp, 'efetivado' => 1]);
$p1 = projetar(3, true);
igual($p1['serie'][0]['despesas'], 2000, 'o que já foi pago neste mês (1.000) sai da média do mês: restam 2.000');
igual($p1['serie'][1]['despesas'], 3000, 'o mês seguinte segue com a média inteira');
criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'Compra no cartão hoje', 'valor' => 500, 'data' => $hoje, 'cartao_id' => $cartaoP]);
$p2 = projetar(3, true);
igual($p2['serie'][0]['despesas'], 1500, 'a compra de cartão feita antes de hoje também sai da média (já está na fatura)');

echo "== resgate pelo liquido: o bruto calculado devolve exatamente o liquido pedido\n";
novo_usuario('i@t');
$inv = investimento_salvar(['nome' => 'CDB teste', 'produto' => 'cdb', 'percentual_cdi' => '110']);
rf_aplicar(0, $inv, 5000, add_dias($hoje, -100));
rf_aplicar(0, $inv, 2000, add_dias($hoje, -12));
$total = rf_previa_resgate($inv, null, $hoje);
foreach ([0.2, 0.5, 0.9] as $f) {
    $alvo = round($total['liquido'] * $f, 2);
    $b = rf_bruto_do_liquido($inv, $alvo, $hoje);
    igual(rf_previa_resgate($inv, $b, $hoje)['liquido'], $alvo, 'líquido pedido ' . brl($alvo) . ' → bruto ' . brl((float) $b) . ' devolve o mesmo líquido', 0.02);
}
$inv2 = investimento_salvar(['nome' => 'CDB só ganho', 'produto' => 'cdb', 'percentual_cdi' => '100']);
rf_aplicar(0, $inv2, 100, add_dias($hoje, -5));
rf_reajustar($inv2, '2000', $hoje);
$tot2 = rf_previa_resgate($inv2, null, $hoje);
$alvo2 = round($tot2['liquido'] * 0.5, 2);
$b2 = rf_bruto_do_liquido($inv2, $alvo2, $hoje);
igual(rf_previa_resgate($inv2, $b2, $hoje)['liquido'], $alvo2, 'lote de poucos dias, quase todo ganho (IOF alto): o bruto também fecha com o líquido', 0.02);
ok($b2 > $alvo2 * 1.5 + 1, 'e passa do antigo teto de 1,5× o líquido (o cálculo antigo errava aqui)');
try {
    $rj = rf_reajustar($inv, (string) round($total['liquido'], 2), $hoje, '', 'liquido');
    ok(abs($rj['diferenca']) < 0.05, 'reajuste pelo líquido igual ao calculado quase não mexe no saldo (dif. ' . $rj['diferenca'] . ')');
} catch (InvalidArgumentException $e) {
    ok(strpos($e->getMessage(), 'já é o saldo') !== false, 'reajuste pelo líquido igual ao calculado: ' . $e->getMessage());
}
igual(dias_uteis('2018-02-14', '2018-02-21'), 5, 'dias úteis num período que atravessa o fim do horário de verão (fev/2018)', 0);

echo "== administradores por espaco de dados\n";
$a = novo_usuario('adm-a@t');
$b = q_insert('INSERT INTO usuarios (nome, email, senha_hash, papel, dono_id) VALUES (?,?,?,?,?)', ['B', 'adm-b@t', 'x', 'admin', $a]);
$c = novo_usuario('adm-c@t');
igual(admins_ativos(null, $a), 2, 'o espaço A tem 2 administradores', 0);
igual(admins_ativos(null, $c), 1, 'o espaço C tem 1', 0);
igual(admins_ativos($a, $a), 1, 'sem contar o próprio A', 0);
lanca(function () use ($c) { usuario_salvar(['nome' => 'C', 'email' => 'adm-c@t.com', 'papel' => 'leitor', 'ativo' => 1], $c, $c); },
    'não rebaixa o único administrador do próprio espaço, mesmo havendo administradores em outros espaços', 'administrador');

echo "== bloqueio de tentativas de login\n";
$_SERVER['REMOTE_ADDR'] = '10.0.0.9';
$t0 = 1000000;
for ($i = 0; $i < 4; $i++) {
    login_registrar_falha('Alvo@T.com', $t0 + $i);
}
igual(login_bloqueado_por('alvo@t.com', $t0 + 5), 0, '4 falhas ainda não bloqueiam', 0);
login_registrar_falha('alvo@t.com', $t0 + 5);
ok(login_bloqueado_por('alvo@t.com', $t0 + 6) > 0, 'a 5ª falha bloqueia (e-mail sem diferenciar maiúsculas)');
igual(login_bloqueado_por('outro@t.com', $t0 + 6), 0, 'outro e-mail não é afetado', 0);
igual(login_bloqueado_por('alvo@t.com', $t0 + LOGIN_JANELA_S + 1), 0, 'passada a janela, libera', 0);
login_limpar_falhas('alvo@t.com');
igual(login_bloqueado_por('alvo@t.com', $t0 + 6), 0, 'login correto zera as falhas', 0);
login_registrar_falha('velho@t.com', $t0);
login_registrar_falha('novo@t.com', $t0 + LOGIN_JANELA_S + 10);
igual((int) q_val("SELECT COUNT(*) FROM parametros WHERE chave = ?", [login_chave('velho@t.com')]), 0, 'registros fora da janela são apagados', 0);

echo "== pareamento de extratos (indexado por data, resultado previsivel)\n";
$it = [
    ['loc' => 'c:1', 'sentido' => 'out', 'valor' => 100.0, 'data' => '2026-03-10', 'natureza' => 'transferencia'],
    ['loc' => 'c:2', 'sentido' => 'in', 'valor' => 100.0, 'data' => '2026-03-12', 'natureza' => 'transferencia'],
    ['loc' => 'c:2', 'sentido' => 'in', 'valor' => 100.0, 'data' => '2026-03-15', 'natureza' => 'transferencia'],
    ['loc' => 'c:1', 'sentido' => 'out', 'valor' => 100.0, 'data' => '2026-03-11', 'natureza' => 'transferencia'],
];
$pares = extrato_parear($it);
ok($pares === [3 => 1], 'a saída mais próxima da entrada leva o par; a de 5 dias não pareia (' . json_encode($pares) . ')');
$it2 = [
    ['loc' => 'c:1', 'sentido' => 'out', 'valor' => 100.0, 'data' => '2026-03-10', 'natureza' => 'transferencia'],
    ['loc' => 'c:2', 'sentido' => 'in', 'valor' => 100.0, 'data' => '2026-03-13', 'natureza' => 'transferencia'],
    ['loc' => 'c:2', 'sentido' => 'in', 'valor' => 100.0, 'data' => '2026-03-14', 'natureza' => 'transferencia'],
];
ok(extrato_parear($it2) === [0 => 1], 'até 3 dias pareia; 4 dias não');
ok(extrato_parear([]) === [], 'lista vazia');

echo "== Story 1.1: imutabilidade de fatura paga, credito negativo e reabertura atomica\n";
$contaS11 = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [perfil_id(), 'Conta S11', 'corrente', 5000]);
$cartaoS11 = q_insert('INSERT INTO cartoes (perfil_id, nome, conta_pagamento_id, limite, dia_fechamento, dia_vencimento) VALUES (?,?,?,?,?,?)', [perfil_id(), 'Cartao S11', $contaS11, 10000, 10, 20]);
$catDespS11 = q_insert('INSERT INTO categorias (perfil_id, tipo, nome, cor) VALUES (?,?,?,?)', [perfil_id(), 'despesa', 'Cat S11', '#cc0000']);

// Compra na fatura 2026-10 e pagamento integral
$idCompraS11 = criar_lancamento_ids([
    'tipo' => 'despesa', 'descricao' => 'Compra paga S11', 'valor' => '1000',
    'data' => '2026-10-05', 'cartao_id' => $cartaoS11, 'fatura_mes' => '2026-10',
])[0];
pagar_fatura($cartaoS11, '2026-10', $contaS11, '2026-10-20');

// 1) Nao permite criar novo lancamento em fatura ja paga
$falhouCriarPaga = false;
try {
    criar_lancamento_ids([
        'tipo' => 'despesa', 'descricao' => 'Intrusa S11', 'valor' => '300',
        'data' => '2026-10-06', 'cartao_id' => $cartaoS11, 'fatura_mes' => '2026-10',
    ]);
} catch (InvalidArgumentException $e) {
    $falhouCriarPaga = true;
}
ok($falhouCriarPaga, 'criar lancamento em fatura ja paga e bloqueado');

// 2) Nao permite editar lancamento de fatura ja paga
$falhouEditarPaga = false;
try {
    atualizar_lancamento($idCompraS11, [
        'tipo' => 'despesa', 'descricao' => 'Alterada S11', 'valor' => '1200',
        'data' => '2026-10-05', 'cartao_id' => $cartaoS11, 'fatura_mes' => '2026-10',
    ]);
} catch (InvalidArgumentException $e) {
    $falhouEditarPaga = true;
}
ok($falhouEditarPaga, 'editar lancamento em fatura ja paga e bloqueado');

// 3) Nao permite mover lancamento de fatura aberta para fatura ja paga
$idAbertaS11 = criar_lancamento_ids([
    'tipo' => 'despesa', 'descricao' => 'Aberta S11', 'valor' => '250',
    'data' => '2026-11-05', 'cartao_id' => $cartaoS11, 'fatura_mes' => '2026-11',
])[0];
$falhouMoverPaga = false;
try {
    atualizar_lancamento($idAbertaS11, [
        'tipo' => 'despesa', 'descricao' => 'Aberta S11', 'valor' => '250',
        'data' => '2026-10-05', 'cartao_id' => $cartaoS11, 'fatura_mes' => '2026-10',
    ]);
} catch (InvalidArgumentException $e) {
    $falhouMoverPaga = true;
}
ok($falhouMoverPaga, 'mover lancamento para fatura ja paga e bloqueado');

// 4) Nao permite excluir lancamento de fatura paga (individual nem em lote)
$falhouExcluirPaga = false;
try {
    excluir_lancamento($idCompraS11, 'um');
} catch (InvalidArgumentException $e) {
    $falhouExcluirPaga = true;
}
ok($falhouExcluirPaga, 'excluir lancamento em fatura ja paga e bloqueado');
$nLoteExcl = lote_aplicar([$idCompraS11], 'excluir');
ok($nLoteExcl === 0 && (int) q_val('SELECT COUNT(*) FROM lancamentos WHERE id = ?', [$idCompraS11]) === 1, 'exclusao em lote nao apaga item de fatura ja paga');
$nLoteCat = lote_aplicar([$idCompraS11], 'categoria', $catDespS11);
ok($nLoteCat === 0, 'alteracao de categoria em lote nao altera item de fatura ja paga');
ok(abs(fatura_total($cartaoS11, '2026-10') - 1000.0) < 0.01, 'total da fatura paga permanece exatamente 1000.00 apos tentativas bloqueadas');

// 4b) Parcelamento onde parcela subsequente cai em fatura ja paga faz rollback completo
$falhouParcPaga = false;
try {
    criar_lancamento_ids([
        'tipo' => 'despesa', 'descricao' => 'Rollback S11', 'valor' => '900',
        'data' => '2026-09-05', 'cartao_id' => $cartaoS11, 'fatura_mes' => '2026-09',
        'repeticao' => 'parcelado', 'qtd' => 3, // 2a parcela cai em 2026-10 (ja paga)
    ]);
} catch (InvalidArgumentException $e) {
    $falhouParcPaga = true;
}
ok($falhouParcPaga && (int) q_val("SELECT COUNT(*) FROM lancamentos WHERE descricao LIKE 'Rollback S11%'") === 0, 'parcelamento que atinge fatura paga e recusado com rollback completo');

// 5) Excluir serie com escopo futuras/todas nao apaga parcelas de faturas ja pagas
$parcS11 = criar_lancamento_ids([
    'tipo' => 'despesa', 'descricao' => 'Notebook S11', 'valor' => '600',
    'data' => '2026-11-05', 'cartao_id' => $cartaoS11, 'fatura_mes' => '2026-11',
    'repeticao' => 'parcelado', 'qtd' => 3,
]);
// Paga 2026-11 (250 + 200 = 450), mas 2026-12 e 2027-01 seguem abertas
pagar_fatura($cartaoS11, '2026-11', $contaS11, '2026-11-20');
// Excluir a 2a parcela com escopo 'todas' nao pode apagar a 1a parcela (que esta em 2026-11 paga)
excluir_lancamento($parcS11[1], 'todas');
ok((int) q_val('SELECT COUNT(*) FROM lancamentos WHERE id = ?', [$parcS11[0]]) === 1, 'excluir serie (todas) preserva parcela em fatura ja paga');
ok((int) q_val('SELECT COUNT(*) FROM lancamentos WHERE id IN (?,?)', [$parcS11[1], $parcS11[2]]) === 0, 'excluir serie (todas) remove parcelas em faturas abertas');

// 5b) Excluir serie com escopo 'futuras' a partir de parcela anterior a fatura paga preserva a fatura paga
$parcFut = criar_lancamento_ids([
    'tipo' => 'despesa', 'descricao' => 'Futuras S11', 'valor' => '300',
    'data' => '2026-09-05', 'cartao_id' => $cartaoS11, 'fatura_mes' => '2026-09',
    'repeticao' => 'parcelado', 'qtd' => 1,
]);
// Cria serie manualmente atravessando 2026-09 (aberta) e 2026-10 (paga) via grupo_id para validar 'futuras'
$grpFut = 'grpfuts11test001';
q('UPDATE lancamentos SET grupo_id = ? WHERE id = ?', [$grpFut, $parcFut[0]]);
$idNaPaga = q_insert(
    'INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, cartao_id, fatura_mes, grupo_id) VALUES (?,?,?,?,?,?,?,?,?)',
    [perfil_id(), 'despesa', 'Futuras S11 (2/2)', 150, '2026-10-05', 0, $cartaoS11, '2026-10', $grpFut]
);
excluir_lancamento($parcFut[0], 'futuras');
ok((int) q_val('SELECT COUNT(*) FROM lancamentos WHERE id = ?', [$parcFut[0]]) === 0, 'excluir serie (futuras) remove parcela em fatura aberta');
ok((int) q_val('SELECT COUNT(*) FROM lancamentos WHERE id = ?', [$idNaPaga]) === 1, 'excluir serie (futuras) preserva parcela em fatura ja paga');
// Limpa o item sintetico inserido direto no banco para manter 2026-10 limpa
q('DELETE FROM lancamentos WHERE id = ?', [$idNaPaga]);

// 6) Edicao de credito/estorno negativo em fatura aberta preserva sinal negativo (DEC-002)
$idCredS11 = q_insert(
    'INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, cartao_id, fatura_mes) VALUES (?,?,?,?,?,?,?,?)',
    [perfil_id(), 'despesa', 'Estorno loja S11', -120.50, '2026-12-03', 0, $cartaoS11, '2026-12']
);
atualizar_lancamento($idCredS11, [
    'tipo' => 'despesa', 'descricao' => 'Estorno loja S11 editado', 'valor' => '120,50',
    'data' => '2026-12-03', 'cartao_id' => $cartaoS11, 'fatura_mes' => '2026-12', 'categoria_id' => $catDespS11,
]);
$valCredApos = (float) q_val('SELECT valor FROM lancamentos WHERE id = ?', [$idCredS11]);
ok(abs($valCredApos - (-120.50)) < 0.001, 'editar credito/estorno negativo de cartao preserva sinal negativo (obtido ' . $valCredApos . ')');

// 7) reabrir_fatura bloqueia se a fatura seguinte que recebeu o saldo restante ja estiver paga
$cartaoParc = q_insert('INSERT INTO cartoes (perfil_id, nome, conta_pagamento_id, limite, dia_fechamento, dia_vencimento) VALUES (?,?,?,?,?,?)', [perfil_id(), 'Cartao Parc S11', $contaS11, 10000, 10, 20]);
criar_lancamento_ids([
    'tipo' => 'despesa', 'descricao' => 'Compra A S11', 'valor' => '1000',
    'data' => '2026-08-05', 'cartao_id' => $cartaoParc, 'fatura_mes' => '2026-08',
]);
pagar_fatura($cartaoParc, '2026-08', $contaS11, '2026-08-20', '400'); // 600 vao como restante para 2026-09
criar_lancamento_ids([
    'tipo' => 'despesa', 'descricao' => 'Compra B S11', 'valor' => '500',
    'data' => '2026-09-05', 'cartao_id' => $cartaoParc, 'fatura_mes' => '2026-09',
]);
pagar_fatura($cartaoParc, '2026-09', $contaS11, '2026-09-20'); // paga 1100 (600 restante + 500 compra B)
$falhouReabrir = false;
try {
    reabrir_fatura($cartaoParc, '2026-08');
} catch (InvalidArgumentException $e) {
    $falhouReabrir = true;
}
ok($falhouReabrir, 'reabrir_fatura bloqueia quando fatura seguinte com saldo restante ja esta paga');
ok(abs(fatura_total($cartaoParc, '2026-09') - 1100.0) < 0.01, 'saldo restante na fatura seguinte paga permanece intacto');
// Reabrindo 2026-09 primeiro, 2026-08 pode ser reaberta normalmente
reabrir_fatura($cartaoParc, '2026-09');
reabrir_fatura($cartaoParc, '2026-08');
ok(abs(fatura_total($cartaoParc, '2026-09') - 500.0) < 0.01, 'apos reabrir fatura seguinte, reabrir a anterior remove o saldo restante corretamente');

echo "== Story 1.2: parcelamento/recorrencia virada de mes, cartao inativo e edicao segura de cartao\n";
$contaS12 = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [perfil_id(), 'Conta S12', 'corrente', 5000]);
$cartaoS12 = q_insert('INSERT INTO cartoes (perfil_id, nome, conta_pagamento_id, limite, dia_fechamento, dia_vencimento) VALUES (?,?,?,?,?,?)', [perfil_id(), 'Cartao S12', $contaS12, 10000, 30, 10]);

// 1) Compra parcelada 3x em 31/01/2026 (fechamento 30, vencimento 10): faturas devem ser 2026-03, 2026-04, 2026-05 (nunca duplicar 2026-03 nem pular 2026-04)
$idsVirada = criar_lancamento_ids([
    'tipo' => 'despesa', 'descricao' => 'Virada S12', 'valor' => '300',
    'data' => '2026-01-31', 'cartao_id' => $cartaoS12, 'repeticao' => 'parcelado', 'qtd' => 3,
]);
$fatsVirada = array_column(q_all('SELECT fatura_mes FROM lancamentos WHERE id IN (?,?,?) ORDER BY parcela_num', $idsVirada), 'fatura_mes');
ok($fatsVirada === ['2026-03', '2026-04', '2026-05'], 'parcelamento em 31/01 gera 3 faturas consecutivas (obtido ' . json_encode($fatsVirada) . ')');

// 2) Anuidade com fatura manual avanca 12 meses por ocorrencia
$idsAnual = criar_lancamento_ids([
    'tipo' => 'despesa', 'descricao' => 'Anuidade S12', 'valor' => '120',
    'data' => '2026-11-05', 'cartao_id' => $cartaoS12, 'fatura_mes' => '2026-11',
    'repeticao' => 'fixa', 'qtd' => 3, 'periodo' => 'ano',
]);
$fatsAnual = array_column(q_all('SELECT fatura_mes FROM lancamentos WHERE id IN (?,?,?) ORDER BY data', $idsAnual), 'fatura_mes');
ok($fatsAnual === ['2026-11', '2027-11', '2028-11'], 'repeticao anual com fatura manual avanca 12 meses (obtido ' . json_encode($fatsAnual) . ')');

// 3) Parcelar R$ 0,02 em 3x e recusado (sem gerar parcela de R$ 0,00)
$falhouZero = false;
try {
    criar_lancamento_ids([
        'tipo' => 'despesa', 'descricao' => 'Centavos S12', 'valor' => '0,02',
        'data' => '2026-05-05', 'conta_id' => $contaS12, 'repeticao' => 'parcelado', 'qtd' => 3,
    ]);
} catch (InvalidArgumentException $e) {
    $falhouZero = true;
}
ok($falhouZero, 'parcelar R$ 0,02 em 3x e recusado (sem parcela zerada)');

// 4) Inativar cartao bloqueia com fatura aberta ou restante pendente; quando quitado, encerra series fixas e recorrencias_estender() nao recria
$cartaoInat = q_insert('INSERT INTO cartoes (perfil_id, nome, conta_pagamento_id, limite, dia_fechamento, dia_vencimento) VALUES (?,?,?,?,?,?)', [perfil_id(), 'Cartao Inat S12', $contaS12, 5000, 10, 20]);
criar_lancamento_ids([
    'tipo' => 'despesa', 'descricao' => 'Streaming S12', 'valor' => '50',
    'data' => date('Y-m-05'), 'cartao_id' => $cartaoInat, 'repeticao' => 'fixa',
]);
$bloqInatAberta = false;
try {
    cartao_inativar($cartaoInat);
} catch (InvalidArgumentException $e) {
    $bloqInatAberta = true;
}
ok($bloqInatAberta && (int) q_val('SELECT ativo FROM cartoes WHERE id = ?', [$cartaoInat]) === 1, 'cartao_inativar bloqueia enquanto houver fatura em aberto');

// Paga todas as faturas geradas do cartao para poder inativar
foreach (faturas_do_cartao(q_one('SELECT * FROM cartoes WHERE id = ?', [$cartaoInat])) as $fInat) {
    pagar_fatura($cartaoInat, $fInat['mes'], $contaS12, date('Y-m-d'));
}
cartao_inativar($cartaoInat);
ok((int) q_val('SELECT ativo FROM cartoes WHERE id = ?', [$cartaoInat]) === 0, 'cartao_inativar marca ativo = 0 quando todas as faturas estao pagas');
$antesEst = (int) q_val('SELECT COUNT(*) FROM lancamentos WHERE cartao_id = ?', [$cartaoInat]);
recorrencias_estender();
$depoisEst = (int) q_val('SELECT COUNT(*) FROM lancamentos WHERE cartao_id = ?', [$cartaoInat]);
ok($depoisEst === $antesEst, 'recorrencias_estender nao recria lancamentos em cartao inativado (' . $antesEst . ' -> ' . $depoisEst . ')');

// Teste dedicado: cartao_inativar bloqueia quando ha ajuste = 'restante' pendente
$cartaoRest52 = q_insert('INSERT INTO cartoes (perfil_id, nome, conta_pagamento_id, limite, dia_fechamento, dia_vencimento) VALUES (?,?,?,?,?,?)', [perfil_id(), 'Cartao Rest 52', $contaS12, 5000, 10, 20]);
criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'Compra Rest 52', 'valor' => '200', 'data' => '2026-08-05', 'cartao_id' => $cartaoRest52, 'fatura_mes' => '2026-08']);
pagar_fatura($cartaoRest52, '2026-08', $contaS12, '2026-08-20', '50');
$bloqInatRest52 = false;
try {
    cartao_inativar($cartaoRest52);
} catch (InvalidArgumentException $e) {
    $bloqInatRest52 = true;
}
ok($bloqInatRest52 && (int) q_val('SELECT ativo FROM cartoes WHERE id = ?', [$cartaoRest52]) === 1, 'cartao_inativar bloqueia quando ha saldo restante pendente');

// 5) Excluir ultima ocorrencia de serie fixa com escopo 'um' encerra a serie
$idsFixaUm = criar_lancamento_ids([
    'tipo' => 'despesa', 'descricao' => 'Fixa Um S12', 'valor' => '80',
    'data' => date('Y-m-05'), 'conta_id' => $contaS12, 'repeticao' => 'fixa',
]);
$ultFixaId = end($idsFixaUm);
$qtdAntesUm = count($idsFixaUm);
excluir_lancamento($ultFixaId, 'um');
recorrencias_estender();
$qtdDepoisUm = (int) q_val("SELECT COUNT(*) FROM lancamentos WHERE descricao = 'Fixa Um S12' AND perfil_id = ?", [perfil_id()]);
ok($qtdDepoisUm === $qtdAntesUm - 1, 'excluir ultima ocorrencia de serie fixa (escopo um) encerra a serie (' . $qtdDepoisUm . ' vs ' . ($qtdAntesUm - 1) . ')');

// 5b) Excluir serie fixa de cartao com escopo 'todas' quando ha fatura paga encerra a serie (nao ressuscita)
$idsFixaCard = criar_lancamento_ids([
    'tipo' => 'despesa', 'descricao' => 'Fixa Card S12', 'valor' => '60',
    'data' => date('Y-m-05'), 'cartao_id' => $cartaoS12, 'repeticao' => 'fixa',
]);
$fat0Fixa = (string) q_val('SELECT fatura_mes FROM lancamentos WHERE id = ?', [$idsFixaCard[0]]);
pagar_fatura($cartaoS12, $fat0Fixa, $contaS12, date('Y-m-20'));
excluir_lancamento($idsFixaCard[1], 'todas');
recorrencias_estender();
$qtdFixaCard = (int) q_val("SELECT COUNT(*) FROM lancamentos WHERE descricao = 'Fixa Card S12' AND perfil_id = ?", [perfil_id()]);
ok($qtdFixaCard === 1, 'excluir serie fixa de cartao (todas) com fatura paga preserva a paga e encerra a serie (obtido ' . $qtdFixaCard . ')');

// 6) Edicao de cartao: mudar so nome/limite nao sobrescreve fatura manual; mudar fechamento nao move item para fatura paga
$cartaoEd = q_insert('INSERT INTO cartoes (perfil_id, nome, conta_pagamento_id, limite, dia_fechamento, dia_vencimento) VALUES (?,?,?,?,?,?)', [perfil_id(), 'Cartao Ed S12', $contaS12, 5000, 15, 25]);
$idPagaEd = criar_lancamento_ids([
    'tipo' => 'despesa', 'descricao' => 'Paga Ed S12', 'valor' => '200',
    'data' => '2026-10-10', 'cartao_id' => $cartaoEd, 'fatura_mes' => '2026-10',
])[0];
pagar_fatura($cartaoEd, '2026-10', $contaS12, '2026-10-25');
$idAbertaEd = criar_lancamento_ids([
    'tipo' => 'despesa', 'descricao' => 'Aberta Ed S12', 'valor' => '500',
    'data' => '2026-10-16', 'cartao_id' => $cartaoEd, 'fatura_mes' => '2026-12', // fatura manual 2026-12
])[0];
if (function_exists('cartao_atualizar')) {
    $reclass1 = cartao_atualizar($cartaoEd, 'Cartao Ed Renomeado', 8000.0, 15, 25, $contaS12);
    $mesAposNome = (string) q_val('SELECT fatura_mes FROM lancamentos WHERE id = ?', [$idAbertaEd]);
    ok(!$reclass1 && $mesAposNome === '2026-12', 'editar so nome/limite do cartao preserva fatura manual (obtido ' . $mesAposNome . ')');
    $reclass2 = cartao_atualizar($cartaoEd, 'Cartao Ed Renomeado', 8000.0, 20, 25, $contaS12);
    $mesAposFech = (string) q_val('SELECT fatura_mes FROM lancamentos WHERE id = ?', [$idAbertaEd]);
    ok($reclass2 && $mesAposFech !== '2026-10', 'alterar fechamento do cartao nunca move compra para fatura ja paga (obtido ' . $mesAposFech . ')');
} else {
    ok(false, 'funcao cartao_atualizar() deve existir em CartaoService.php');
}

echo "== Story 1.3: fatura negativa, consistencia saldo previsto, -0.00, AjusteService e pagar_fatura\n";
$contaS13 = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [perfil_id(), 'Conta S13', 'corrente', 1000]);
$contaInatS13 = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial, ativa) VALUES (?,?,?,?,?)', [perfil_id(), 'Conta Inat S13', 'corrente', 500, 0]);
$cartaoS13 = q_insert('INSERT INTO cartoes (perfil_id, nome, conta_pagamento_id, limite, dia_fechamento, dia_vencimento) VALUES (?,?,?,?,?,?)', [perfil_id(), 'Cartao S13', $contaS13, 5000, 10, 20]);

// 1) Fatura com total negativo (estorno > compras) nao soma dinheiro ficticio na conta corrente nem trava como fatura corrente
q_insert('INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, cartao_id, fatura_mes) VALUES (?,?,?,?,?,?,?,?)',
    [perfil_id(), 'despesa', 'Compra pequena S13', 50.00, '2026-06-05', 0, $cartaoS13, '2026-06']);
q_insert('INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, cartao_id, fatura_mes) VALUES (?,?,?,?,?,?,?,?)',
    [perfil_id(), 'despesa', 'Estorno grande S13', -200.00, '2026-06-06', 0, $cartaoS13, '2026-06']);
$prevNeg = saldos_previstos_por_conta('2026-06-30')[$contaS13];
ok(abs($prevNeg - 1000.0) < 0.01, 'fatura negativa (-150) nao credita saldo ficticio em saldos_previstos_por_conta (obtido ' . $prevNeg . ')');
$porDiaNeg = saldo_previsto_por_dia('2026-06-01', '2026-06-30', $contaS13);
ok(empty($porDiaNeg) || abs(end($porDiaNeg) - 1000.0) < 0.01, 'fatura negativa nao credita saldo ficticio em saldo_previsto_por_dia');
$cartaoS13Row = q_one('SELECT * FROM cartoes WHERE id = ?', [$cartaoS13]);
ok(fatura_corrente($cartaoS13Row) === null, 'fatura negativa nao fica presa como fatura_corrente vencida');

// 2) Efetivado futuro: saldos_previstos_por_conta('2026-12-31') e saldo_previsto_por_dia('2026-12-01','2026-12-31') devem bater
$contaEfFut = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [perfil_id(), 'Conta EfFut S13', 'corrente', 2000]);
criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'Despesa dez', 'valor' => '200', 'data' => '2026-12-15', 'efetivado' => 1, 'conta_id' => $contaEfFut]);
criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'Efetivado jan futuro', 'valor' => '1000', 'data' => '2027-01-05', 'efetivado' => 1, 'conta_id' => $contaEfFut]);
$prevDez = saldos_previstos_por_conta('2026-12-31')[$contaEfFut];
$diaDez = saldo_previsto_por_dia('2026-12-01', '2026-12-31', $contaEfFut);
$fimDez = end($diaDez);
ok(abs($prevDez - $fimDez) < 0.01 && abs($prevDez - 1800.0) < 0.01, 'saldos_previstos_por_conta e saldo_previsto_por_dia batem com efetivado futuro (prev=' . $prevDez . ', dia=' . $fimDez . ')');

// 3) Arredondamento float: 0.10 + 0.20 - 0.30 nao pode resultar em saldo negativo (-5.55e-17)
$contaFloat = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [perfil_id(), 'Conta Float S13', 'corrente', 0]);
criar_lancamento_ids(['tipo' => 'receita', 'descricao' => 'R1', 'valor' => '0,10', 'data' => '2026-05-01', 'efetivado' => 1, 'conta_id' => $contaFloat]);
criar_lancamento_ids(['tipo' => 'receita', 'descricao' => 'R2', 'valor' => '0,20', 'data' => '2026-05-02', 'efetivado' => 1, 'conta_id' => $contaFloat]);
criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'D1', 'valor' => '0,30', 'data' => '2026-05-03', 'efetivado' => 1, 'conta_id' => $contaFloat]);
$sFloat = saldos_por_conta()[$contaFloat];
ok($sFloat === 0.0 && !($sFloat < 0), 'saldos_por_conta arredonda centavos e nunca retorna -0.00 / negativo residual (obtido ' . var_export($sFloat, true) . ')');

// 4) ajustar_fatura fecha valor exato mesmo se houver 2 registros ajuste='fatura' preexistentes
q_insert("INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, cartao_id, fatura_mes, ajuste) VALUES (?,?,?,?,?,?,?,?,?)",
    [perfil_id(), 'despesa', 'Reajuste 1', 100.0, '2026-07-20', 0, $cartaoS13, '2026-07', 'fatura']);
q_insert("INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, cartao_id, fatura_mes, ajuste) VALUES (?,?,?,?,?,?,?,?,?)",
    [perfil_id(), 'despesa', 'Reajuste 2', 200.0, '2026-07-20', 0, $cartaoS13, '2026-07', 'fatura']);
ajustar_fatura($cartaoS13, '2026-07', '500');
ok(abs(fatura_total($cartaoS13, '2026-07') - 500.0) < 0.01, 'ajustar_fatura remove ajustes duplicados e fecha exatamente no valor informado (obtido ' . fatura_total($cartaoS13, '2026-07') . ')');

// 5) pagar_fatura recusa data invalida e conta inativa
$falhouDataPagar = false;
try { pagar_fatura($cartaoS13, '2026-07', $contaS13, 'data-invalida'); } catch (InvalidArgumentException $e) { $falhouDataPagar = true; }
ok($falhouDataPagar, 'pagar_fatura recusa data invalida');
$falhouInatPagar = false;
try { pagar_fatura($cartaoS13, '2026-07', $contaInatS13, '2026-07-20'); } catch (InvalidArgumentException $e) { $falhouInatPagar = true; }
ok($falhouInatPagar, 'pagar_fatura recusa conta inativa');

echo "== leitor de planilhas: coluna absurda\n";
if (!class_exists('ZipArchive')) {
    echo "  [pulado] extensao zip ausente neste PHP\n";
    echo "\n" . ($falhas ? "$falhas FALHA(S)\n" : "TODOS OS TESTES PASSARAM\n");
    exit($falhas ? 1 : 0);
}
$tmp = tempnam(sys_get_temp_dir(), 'xl');
$zip = new ZipArchive();
$zip->open($tmp, ZipArchive::OVERWRITE);
$zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="A" sheetId="1" r:id="rId1"/></sheets></workbook>');
$zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Target="worksheets/sheet1.xml"/></Relationships>');
$zip->addFromString('xl/worksheets/sheet1.xml', '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="inlineStr"><is><t>x</t></is></c><c r="XFD1"><v>9</v></c></row></sheetData></worksheet>');
$zip->close();
$lido = XlsxReader::ler($tmp);
ok(isset($lido['A'][0]) && count($lido['A'][0]) === 1 && $lido['A'][0][0] === 'x', 'a célula na coluna XFD é ignorada (a linha não vira 16.384 colunas)');
@unlink($tmp);

echo "\n" . ($falhas ? "$falhas FALHA(S)\n" : "TODOS OS TESTES PASSARAM\n");
exit($falhas ? 1 : 0);
