<?php
require_once __DIR__ . '/auth_check.php';

$mesHoje = date('Y-m');
$mes = (isset($_GET['mes']) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $_GET['mes'])) ? (string) $_GET['mes'] : $mesHoje;
$mesAnt = substr(add_meses($mes . '-01', -1), 0, 7);
$mesProx = substr(add_meses($mes . '-01', 1), 0, 7);
$r = resumo_mes($mes);
$saldo = saldo_total_contas();
$saldoPrevisto = saldo_total_previsto();
$cartaoMes = total_faturas_do_mes($mes);
$totInv = totais_investidos();
$investido = $totInv['bruto'];
$investidoLiq = $totInv['liquido'];
$porCat = despesas_por_categoria($mes);
$porCatRec = receitas_por_categoria($mes);
$desempenho = meu_desempenho($mes);
$serie = receitas_despesas_meses(5, 3, $mes);
$mesesAte = ((int) substr($mes, 0, 4) - (int) substr($mesHoje, 0, 4)) * 12 + ((int) substr($mes, 5, 2) - (int) substr($mesHoje, 5, 2));
$proj = projetar(min(60, max(6, $mesesAte + 1)), true);
$alemHorizonte = $mes > $mesHoje && $mesesAte > 59;
$pm = null; // mes futuro escolhido: saldos projetados no fim dele
if ($mes > $mesHoje && !$alemHorizonte) {
    foreach ($proj['serie'] as $x) {
        if ($x['mes'] === $mes) {
            $pm = $x;
        }
    }
}

$faturasAbertas = 0.0;
$proximos = [];
foreach (cartoes_do_perfil() as $c) {
    foreach (faturas_do_cartao($c) as $f) {
        if (!$f['paga'] && $f['total'] > 0.004) {
            $faturasAbertas += $f['total'];
            $proximos[] = ['data' => $f['vencimento'], 'descricao' => 'Fatura ' . $c['nome'] . ' ' . mes_label($f['mes']), 'valor' => $f['total'], 'tipo' => 'despesa', 'fatura' => true];
        }
    }
}
foreach (q_all(
    "SELECT l.data, l.descricao, l.valor, l.tipo FROM lancamentos l
      JOIN contas c ON c.id = l.conta_id AND c.ativa = 1
     WHERE l.perfil_id = ? AND l.efetivado = 0 AND l.cartao_id IS NULL AND l.tipo IN ('receita','despesa')
     ORDER BY l.data LIMIT 40",
    [perfil_id()]
) as $l) {
    $proximos[] = $l + ['fatura' => false];
}
usort($proximos, fn($a, $b) => strcmp($a['data'], $b['data']));
$hoje = date('Y-m-d');
// atrasados primeiro (ate 5), depois os proximos
$atrasados = array_slice(array_values(array_filter($proximos, fn($p) => $p['data'] < $hoje)), 0, 5);
$futuros = array_values(array_filter($proximos, fn($p) => $p['data'] >= $hoje));
$proximos = array_slice(array_merge($atrasados, $futuros), 0, 8);

$contas = contas_do_perfil(true);
$saldos = saldos_por_conta();

$PAGINA = ['Dashboard', 'fa-dashboard', 'index.php', 'Visão do mês de ' . mes_label($mes) . ($mes === $mesHoje ? '' : ' (saldos e vencimentos são de hoje)'), 'success'];
require __DIR__ . '/header.php';
?>
<div class="filtros" style="align-items:center;margin-bottom:12px">
  <a class="btn btn-outline-secondary btn-sm" href="index.php?mes=<?= e($mesAnt) ?>" title="Mês anterior" aria-label="Mês anterior"><i class="fa fa-chevron-left"></i></a>
  <form method="get" style="display:inline-flex;gap:6px;align-items:center"><input class="form-control" type="month" name="mes" value="<?= e($mes) ?>" onchange="this.form.submit()" style="height:38px;padding:6px 10px;width:auto"></form>
  <a class="btn btn-outline-secondary btn-sm" href="index.php?mes=<?= e($mesProx) ?>" title="Próximo mês" aria-label="Próximo mês"><i class="fa fa-chevron-right"></i></a>
  <?php if ($mes !== $mesHoje): ?><a class="btn btn-outline-primary btn-sm" href="index.php">Mês atual</a><?php endif; ?>
  <strong style="margin-left:8px;font-size:15px"><?= e(mes_label($mes)) ?></strong>
</div>
<div class="kpi-grid">
  <?php if ($pm): ?>
  <div class="kpi azul"><i class="fa fa-university kpi-icone"></i><div class="kpi-label">Saldo em contas — fim de <?= e(mes_label($mes)) ?> (projetado)</div><div class="kpi-valor <?= $pm['saldo'] < 0 ? 'text-danger' : '' ?>"><?= brl($pm['saldo']) ?></div><div class="kpi-detalhe">Hoje: <strong><?= brl($saldo) ?></strong> · o que sobra em cada mês é investido</div></div>
  <div class="kpi laranja"><i class="fa fa-bar-chart kpi-icone"></i><div class="kpi-label">Investimentos — fim de <?= e(mes_label($mes)) ?> (projetado)</div><div class="kpi-valor"><?= brl($pm['investido']) ?></div><div class="kpi-detalhe">Líquido: <?= brl($pm['investido_liquido']) ?> · patrimônio <?= brl($pm['patrimonio']) ?> · <a href="projecao.php">Ver projeção</a></div></div>
  <?php else: ?>
  <div class="kpi azul"><i class="fa fa-university kpi-icone"></i><div class="kpi-label">Saldo em contas<?= $alemHorizonte ? ' (hoje)' : '' ?></div><div class="kpi-valor <?= $saldo < 0 ? 'text-danger' : '' ?>"><?= brl($saldo) ?></div><div class="kpi-detalhe"><?= $alemHorizonte ? 'Projeção limitada a 60 meses · ' : 'Previsto até o fim do mês: <strong>' . brl($saldoPrevisto) . '</strong> · ' ?><?= count($contas) ?> conta(s)</div></div>
  <div class="kpi laranja"><i class="fa fa-bar-chart kpi-icone"></i><div class="kpi-label">Investimentos<?= $alemHorizonte ? ' (hoje)' : '' ?></div><div class="kpi-valor"><?= brl($investido) ?></div><div class="kpi-detalhe">Líquido se resgatar hoje: <?= brl($investidoLiq) ?> · <a href="investimentos.php">Ver carteira</a></div></div>
  <?php endif; ?>
  <div class="kpi verde"><i class="fa fa-arrow-circle-up kpi-icone"></i><div class="kpi-label">Receitas do mês</div><div class="kpi-valor text-success"><?= brl($r['rec']) ?></div><div class="kpi-detalhe">Recebido: <?= brl($r['rec_ef']) ?></div></div>
  <div class="kpi vermelho"><i class="fa fa-arrow-circle-down kpi-icone"></i><div class="kpi-label" title="Pela data da compra ou do pagamento. O pagamento da fatura não entra: as compras do cartão já contam.">Despesas do mês</div><div class="kpi-valor text-danger"><?= brl($r['desp']) ?></div><div class="kpi-detalhe">Pago/no cartão: <?= brl($r['desp_ef']) ?></div></div>
  <div class="kpi <?= $r['rec'] - $r['desp'] < 0 ? 'vermelho' : 'verde' ?>"><i class="fa fa-balance-scale kpi-icone"></i><div class="kpi-label">Resultado previsto</div><div class="kpi-valor <?= $r['rec'] - $r['desp'] < 0 ? 'text-danger' : 'text-success' ?>"><?= brl($r['rec'] - $r['desp']) ?></div></div>
  <div class="kpi roxo"><i class="fa fa-credit-card kpi-icone"></i><div class="kpi-label" title="Soma das faturas que vencem neste mês (compras de meses anteriores incluídas).">Cartão de crédito</div><div class="kpi-valor"><?= brl($cartaoMes) ?></div><div class="kpi-detalhe">Faturas com vencimento no mês · em aberto no total: <?= brl($faturasAbertas) ?> · <a href="cartoes.php">Ver cartões</a></div></div>
</div>

<div class="grid-2">
  <div class="painel"><h4><i class="fa fa-bar-chart text-primary"></i> Receitas × despesas</h4><div class="chart-box"><canvas id="ch-rd"></canvas></div></div>
  <div class="painel"><h4><i class="fa fa-pie-chart text-warning"></i> Despesas por categoria — <?= e(mes_label($mes)) ?></h4>
    <?php if ($porCat): ?><div class="chart-box"><canvas id="ch-cat"></canvas></div><?php else: ?><div class="erp-empty-state"><div class="erp-empty-state-icon"><i class="fa fa-pie-chart"></i></div><div class="erp-empty-state-title">Sem despesas neste mês</div><div class="erp-empty-state-desc">Nenhum gasto registrado para este período.</div></div><?php endif; ?></div>
</div>
<div class="grid-2">
  <div class="painel"><h4><i class="fa fa-line-chart text-success"></i> Patrimônio projetado — contas + investimentos <a href="projecao.php" style="margin-left:auto;font-weight:400;font-size:12px">detalhes ›</a></h4><div class="chart-box"><canvas id="ch-proj"></canvas></div></div>
  <div class="painel"><h4><i class="fa fa-calendar"></i> Próximos vencimentos</h4>
    <?php if (!$proximos): ?><div class="erp-empty-state"><div class="erp-empty-state-icon"><i class="fa fa-check-circle"></i></div><div class="erp-empty-state-title">Nada pendente</div><div class="erp-empty-state-desc">Sem faturas em aberto ou lançamentos pendentes no momento.</div></div><?php else: ?>
    <div class="table-responsive"><table class="table table-striped table-hover m-0"><tbody>
    <?php foreach ($proximos as $p): $atrasado = $p['data'] < $hoje; ?>
      <tr><td class="nowrap"><?= e(data_br($p['data'])) ?> <?= $atrasado ? '<span class="erp-badge erp-badge-danger">atrasado</span>' : '' ?></td>
        <td><?= $p['fatura'] ? '<i class="fa fa-credit-card text-info"></i> ' : '' ?><?= e($p['descricao']) ?></td>
        <td class="num <?= classe_valor($p['tipo']) ?>"><?= $p['tipo'] === 'receita' ? '+' : '−' ?> <?= brl($p['valor']) ?></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
  </div>
</div>
<div class="grid-2">
  <div class="painel"><h4><i class="fa fa-pie-chart text-success"></i> Receitas por categoria — <?= e(mes_label($mes)) ?></h4>
    <?php if ($porCatRec): ?><div class="chart-box"><canvas id="ch-rec-cat"></canvas></div><?php else: ?><div class="erp-empty-state"><div class="erp-empty-state-icon"><i class="fa fa-pie-chart"></i></div><div class="erp-empty-state-title">Sem receitas neste mês</div><div class="erp-empty-state-desc">Nenhuma receita registrada para este período.</div></div><?php endif; ?></div>
  <div class="painel"><h4><i class="fa fa-tachometer text-primary"></i> Meu desempenho — <?= e(mes_label($mes)) ?></h4>
    <div class="table-responsive"><table class="table table-striped table-hover m-0">
      <tbody>
        <tr>
          <td>Taxa de poupança</td>
          <td class="num"><strong class="<?= $desempenho['taxa_poupanca'] < 0 ? 'text-danger' : 'text-success' ?>"><?= e(number_format($desempenho['taxa_poupanca'], 1, ',', '.')) ?>%</strong></td>
        </tr>
        <tr>
          <td>Resultado efetivado</td>
          <td class="num"><strong class="<?= $desempenho['resultado_ef'] < 0 ? 'text-danger' : 'text-success' ?>"><?= brl($desempenho['resultado_ef']) ?></strong></td>
        </tr>
        <tr>
          <td>Receitas vs <?= e(mes_label($mesAnt)) ?></td>
          <td class="num"><?php if ($desempenho['tem_base_rec']): ?><span class="erp-badge <?= $desempenho['var_rec_pct'] >= 0 ? 'erp-badge-success' : 'erp-badge-danger' ?>"><?= ($desempenho['var_rec_pct'] > 0 ? '+' : '') . e(number_format($desempenho['var_rec_pct'], 1, ',', '.')) ?>%</span><?php else: ?><span class="text-muted">Sem base no mês anterior</span><?php endif; ?></td>
        </tr>
        <tr>
          <td>Despesas vs <?= e(mes_label($mesAnt)) ?></td>
          <td class="num"><?php if ($desempenho['tem_base_desp']): ?><span class="erp-badge <?= $desempenho['var_desp_pct'] <= 0 ? 'erp-badge-success' : 'erp-badge-danger' ?>"><?= ($desempenho['var_desp_pct'] > 0 ? '+' : '') . e(number_format($desempenho['var_desp_pct'], 1, ',', '.')) ?>%</span><?php else: ?><span class="text-muted">Sem base no mês anterior</span><?php endif; ?></td>
        </tr>
      </tbody>
    </table></div>
  </div>
</div>
<?php if ($contas): ?>
<div class="painel"><h4><i class="fa fa-university"></i> Saldo por conta</h4>
  <div class="kpi-grid" style="margin:0">
  <?php foreach ($contas as $c): $s = $saldos[$c['id']] ?? 0; $est = conta_normalizar_estilo($c['cor'] ?? null, $c['icone'] ?? null); ?>
    <div class="kpi<?= $s < 0 ? ' kpi-negativo' : '' ?>"<?= $s < 0 ? '' : ' data-cor-borda-esq="' . e($est['cor']) . '" style="border-left-color:' . e($est['cor']) . '"' ?>><i class="fa <?= e($est['icone']) ?> kpi-icone" data-cor-texto="<?= e($est['cor']) ?>" style="color:<?= e($est['cor']) ?>"></i><div class="kpi-label"><?= e($c['nome']) ?></div><div class="kpi-valor <?= $s < 0 ? 'text-danger' : '' ?>"><?= brl($s) ?></div></div>
  <?php endforeach; ?></div></div>
<?php endif; ?>

<script>
window.DASH = <?= json_encode([
    'rd' => ['labels' => array_map('mes_label', array_keys($serie)), 'rec' => array_column($serie, 'rec'), 'desp' => array_column($serie, 'desp'), 'atual' => mes_label($mes)],
    'cat' => ['labels' => array_column($porCat, 'nome'), 'valores' => array_map('floatval', array_column($porCat, 'total')), 'cores' => array_column($porCat, 'cor')],
    'rec_cat' => ['labels' => array_column($porCatRec, 'nome'), 'valores' => array_map('floatval', array_column($porCatRec, 'total')), 'cores' => array_column($porCatRec, 'cor')],
    'proj' => ['labels' => array_slice(array_column($proj['serie'], 'label'), 0, 12), 'saldo' => array_slice(array_column($proj['serie'], 'saldo'), 0, 12), 'pat' => array_slice(array_column($proj['serie'], 'patrimonio'), 0, 12), 'patliq' => array_slice(array_column($proj['serie'], 'patrimonio_liquido'), 0, 12)],
], JSON_UNESCAPED_UNICODE) ?>;
</script>
<?php $PAGINA_SCRIPTS = ['assets/js/chart.umd.min.js', 'assets/js/dashboard.js'];
require __DIR__ . '/footer.php'; ?>
