<?php
require_once __DIR__ . '/auth_check.php';

$PAGINA = ['Projeção', 'fa-line-chart', 'projecao.php', 'Saldo futuro a partir de lançamentos agendados, parcelas, faturas e média de gastos', 'success'];
require __DIR__ . '/header.php';
?>
<form class="filtros" id="form-proj" onsubmit="return false">
  <div class="campo"><label>Horizonte</label>
    <select class="form-control" id="p-meses"><option value="6">6 meses</option><option value="12" selected>12 meses</option><option value="24">24 meses</option><option value="36">36 meses</option><option value="60">60 meses</option></select></div>
  <div class="campo"><label title="Tudo que sobra no mês (receitas − despesas − faturas) é investido no fim do mês e rende a este % do CDI. 100% é o cenário conservador.">Sobra do mês rende</label><div class="fin-field-suffix fin-field-suffix-lg"><input class="form-control" id="p-pct" inputmode="decimal" value="100"><span class="fin-suffix">% do CDI</span></div></div>
  <div class="campo"><label title="Aporte fixo além da sobra do mês (opcional)">Aporte extra mensal</label><div class="fin-field-prefix"><span class="fin-prefix">R$</span><input class="form-control" id="p-aporte" inputmode="decimal" value="0"></div></div>
  <div class="campo"><label for="p-media" title="Soma a média dos últimos 3 meses de receitas e despesas avulsas (sem parcela/recorrência) ao que ainda não está agendado">Média de gastos avulsos</label>
    <label class="erp-checkbox" for="p-media"><input type="checkbox" id="p-media" checked><span class="erp-checkbox-box"></span><span>Incluir média histórica</span></label></div>
  <div class="campo campo-cdi"><label title="Deixe em branco para usar o CDI de hoje (Banco Central)">CDI do cenário</label><div class="fin-field-suffix fin-field-suffix-md"><input class="form-control" id="p-cdi" inputmode="decimal" placeholder="CDI de hoje"><span class="fin-suffix">% a.a.</span></div></div>
  <div class="campo"><label>&nbsp;</label><button class="btn btn-primary btn-sm" id="p-ok"><i class="fa fa-refresh"></i> Recalcular</button></div>
</form>

<details class="info-media" id="p-media-info">
  <summary><i class="fa fa-info-circle"></i> <strong>Média de gastos avulsos:</strong> <span id="p-media-valores">calculando…</span> <span class="info-media-link">Como é calculada</span></summary>
  <div class="info-media-corpo">
    <p>A projeção enxerga o que está agendado (parcelas, recorrências e faturas). Os gastos e ganhos do dia a dia que ninguém agendou, como mercado, lanche ou um Pix recebido, ficariam de fora e o saldo futuro pareceria melhor do que será. A média cobre essa parte.</p>
    <ol>
      <li><strong>O que entra:</strong> as receitas e despesas avulsas dos <strong>3 últimos meses completos</strong> (<span id="p-media-meses">—</span>; o mês atual não entra). Avulso é o lançamento sem parcela e sem recorrência, já pago ou recebido, mais as compras avulsas no cartão. A soma dos 3 meses é dividida por 3.</li>
      <li><strong>O que fica de fora:</strong> parcelas e recorrências (já estão agendadas), pagamentos de fatura (a fatura entra no vencimento), transferências entre contas e aplicações em investimentos, o "saldo restante" de pagamento parcial de fatura, reajustes de saldo de conta e importações marcadas como histórico.</li>
      <li><strong>Como entra em cada mês:</strong> soma-se só o que falta para chegar à média, ou seja, a média menos os avulsos que já estão lançados naquele mês (pendentes e compras no cartão). Se o mês já tem avulsos acima da média, nada é somado. No mês atual, o que já foi pago ou recebido também é descontado. O valor somado cai no fim do mês.</li>
    </ol>
    <p class="text-muted">Desmarque a opção para ver a projeção só com o que está agendado. O "Reajuste de fatura" lançado nos cartões continua entrando na média.</p>
  </div>
</details>

<div id="p-carregando"><div class="erp-empty-state"><div class="erp-empty-state-icon"><i class="fa fa-spinner fa-spin"></i></div><div class="erp-empty-state-title">Calculando projeção…</div><div class="erp-empty-state-desc">Aguarde enquanto simulamos os saldos futuros.</div></div></div>
<div id="p-conteudo" class="hidden">
  <div class="kpi-grid">
    <div class="kpi azul"><i class="fa fa-balance-scale kpi-icone"></i><div class="kpi-label">Patrimônio hoje (contas + investimentos)</div><div class="kpi-valor" id="k-pat-hoje"></div><div class="kpi-detalhe" id="k-pat-hoje-d"></div></div>
    <div class="kpi laranja" id="k-pat-fim-box"><i class="fa fa-line-chart kpi-icone"></i><div class="kpi-label">Patrimônio ao fim do horizonte</div><div class="kpi-valor" id="k-pat"></div><div class="kpi-detalhe" id="k-pat-d"></div></div>
    <div class="kpi verde"><i class="fa fa-bar-chart kpi-icone"></i><div class="kpi-label">Investimentos ao fim</div><div class="kpi-valor" id="k-inv-fim"></div><div class="kpi-detalhe" id="k-inv-fim-d"></div></div>
    <div class="kpi" id="k-min-box"><i class="fa fa-university kpi-icone"></i><div class="kpi-label">Saldo em conta corrente</div><div class="kpi-valor" id="k-final"></div><div class="kpi-detalhe" id="k-final-d"></div></div>
  </div>
  <div id="p-alerta"></div>
  <div class="grid-2">
    <div class="painel"><h4><i class="fa fa-line-chart text-success"></i> Patrimônio e saldo em contas projetados</h4><div class="chart-box"><canvas id="ch-saldo"></canvas></div><p class="text-muted" style="font-size:12px;margin:6px 0 0">O saldo em contas fica perto de zero porque tudo que sobra em cada mês é investido: o patrimônio é que cresce.</p></div>
    <div class="painel"><h4><i class="fa fa-bar-chart text-primary"></i> Entradas e saídas por mês</h4><div class="chart-box"><canvas id="ch-fluxo"></canvas></div></div>
  </div>
  <div class="grid-2">
    <div class="painel"><h4><i class="fa fa-bar-chart text-warning"></i> Investimentos: bruto × líquido de impostos <small class="text-muted" id="p-cdi-info" style="font-weight:400"></small></h4><div class="chart-box"><canvas id="ch-inv"></canvas></div></div>
    <div class="painel"><h4><i class="fa fa-list text-warning"></i> Investimentos ao fim do horizonte</h4>
      <div class="table-responsive"><table class="table table-striped table-hover m-0" id="t-inv"><thead><tr><th>Investimento</th><th class="num">Hoje (bruto)</th><th class="num">Fim (bruto)</th><th class="num">Fim (líquido)</th></tr></thead><tbody></tbody></table></div>
      <p class="text-muted" style="font-size:12px">Bruto = como aparece no app do banco. Líquido = depois do IR regressivo e do IOF, se resgatasse tudo no fim do período. Considera aplicações e resgates já agendados.</p></div>
  </div>
  <div class="painel"><h4><i class="fa fa-table"></i> Detalhe mês a mês</h4>
    <div class="table-responsive"><table class="table table-striped table-hover m-0" id="t-proj"><thead><tr><th>Mês</th><th class="num">Receitas</th><th class="num">Despesas</th><th class="num">Faturas</th><th class="num" title="Receitas − despesas − faturas. Aplicar ou resgatar investimento só muda o dinheiro de lugar e não entra aqui">Resultado</th><th class="num" title="Rendimento bruto esperado das aplicações no mês, em R$ (antes de IR e IOF, que só são cobrados no resgate): os investimentos de hoje pelo CDI e pelo % de cada um, e os aportes da sobra pelo % do CDI escolhido. Aplicar e resgatar não contam. No mês atual é o mês inteiro.">Rendimento</th><th class="num" title="Sobra do mês investida no fim do mês">Investido na sobra</th><th class="num">Saldo em contas</th><th class="num">Investido</th><th class="num">Patrimônio</th><th class="num" title="Contas + investimentos líquidos de IR e IOF">Patr. líquido</th></tr></thead><tbody></tbody></table></div>
    <details class="info-media" style="margin:12px 0 0">
      <summary><i class="fa fa-info-circle"></i> <strong>Como ler o detalhe mês a mês</strong> <span class="info-media-link">Ver regras do cálculo</span></summary>
      <div class="info-media-corpo">
        <ul>
          <li><strong>Saldo em contas vs. Patrimônio:</strong> <em>Saldo em contas</em> é só a conta corrente; <em>Patrimônio</em> soma contas e investimentos (bruto, e líquido de IR/IOF).</li>
          <li><strong>Mês atual:</strong> receitas, despesas e faturas somam o que já foi recebido/pago (passe o mouse sobre o valor) e o que ainda falta; o saldo parte do saldo de hoje e só considera o que falta. Lançamentos pendentes atrasados são considerados hoje e faturas em aberto entram no dia do vencimento.</li>
          <li><strong>Resultado = receitas − despesas − faturas:</strong> o que sobrou ou faltou no mês, somando conta e investimentos. Aplicar ou resgatar investimento só muda o dinheiro de lugar (aparece em <em>Saldo em contas</em> e <em>Investido</em>) e não conta como gasto.</li>
          <li><strong>Rendimento:</strong> ganho bruto esperado das aplicações no mês (saldo no fim do mês menos o saldo do mês anterior, descontadas as aplicações e somados os resgates do mês). O IR e o IOF só aparecem no resgate, por isso o <em>Patr. líquido</em> mostra o valor depois deles.</li>
          <li><strong>Reinvestimento da sobra:</strong> o que sobra em cada mês é investido no fim do mês ao % do CDI escolhido (100% é o cenário conservador) e os aportes também rendem nos meses seguintes. Mês de falta sai do saldo da conta, e a sobra só é investida depois de a conta voltar a ficar positiva. Os investimentos atuais rendem pelo CDI e pelo % de cada um.</li>
        </ul>
      </div>
    </details>
  </div>
  <div class="painel" id="p-risco"><h4><i class="fa fa-shield text-primary"></i> Risco do patrimônio: cenários de Selic <small class="text-muted" id="p-risco-info" style="font-weight:400"></small></h4>
    <div id="p-risco-carregando"><div class="erp-empty-state"><div class="erp-empty-state-icon"><i class="fa fa-spinner fa-spin"></i></div><div class="erp-empty-state-title">Calculando os cenários…</div><div class="erp-empty-state-desc">Simulando a sensibilidade do patrimônio frente à Selic.</div></div></div>
    <div id="p-risco-corpo" class="hidden">
      <p id="p-risco-resumo" style="font-size:13.5px;margin:0 0 12px"></p>
      <div class="table-responsive"><table class="table table-striped table-hover m-0" id="t-risco"><thead><tr><th>Cenário</th><th class="num" title="Selic meta estimada: CDI + 0,10 p.p.">Selic</th><th class="num">CDI</th><th class="num">Patrimônio ao fim</th><th class="num" title="Diferença para o cenário base, em R$">Diferença</th><th class="num">Diferença %</th><th class="num" title="Rendimento bruto das aplicações somado em todo o horizonte">Rendimento no período</th></tr></thead><tbody></tbody></table></div>
      <h5 style="font-size:13.5px;margin:18px 0 8px">Como o seu investimento reage à Selic</h5>
      <div class="table-responsive"><table class="table table-striped table-hover m-0" id="t-risco-idx"><thead><tr><th>Tipo de rendimento</th><th class="num">Valor</th><th class="num">% do investido</th><th>Efeito de mudança na Selic</th></tr></thead><tbody></tbody></table></div>
      <h5 style="font-size:13.5px;margin:18px 0 8px">Concentração por instituição</h5>
      <div class="table-responsive"><table class="table table-striped table-hover m-0" id="t-risco-inst"><thead><tr><th>Instituição</th><th class="num">Saldo</th><th class="num">% do investido</th><th class="num">Renda fixa</th><th class="num" title="Renda fixa na instituição dividida por R$ 250 mil (limite do FGC por CPF e por instituição)">Uso do limite do FGC</th></tr></thead><tbody></tbody></table></div>
      <details class="info-media" style="margin:12px 0 0">
        <summary><i class="fa fa-info-circle"></i> <strong>Como os cenários de Selic e o limite do FGC funcionam</strong> <span class="info-media-link">Ver detalhes</span></summary>
        <div class="info-media-corpo">
          <ul>
            <li><strong>Simulação por CDI:</strong> os cenários rodam a mesma projeção acima com o CDI deslocado em pontos percentuais (Selic e CDI andam juntos); meses já passados não mudam.</li>
            <li><strong>O que reage e o que não reage:</strong> só o que rende por CDI reage. <strong>Pré-fixados</strong> seguem a taxa contratada, a <strong>poupança</strong> segue a Selic de hoje e investimentos <strong>manuais</strong> (ações, FII, fundos, cripto) não têm risco de mercado medido aqui. A marcação a mercado de títulos pré-fixados também não é calculada.</li>
            <li><strong>Limite do FGC (R$ 250 mil por CPF e instituição):</strong> vale para CDB, RDB, LCI e LCA, e não para Tesouro Direto nem fundos; o sistema soma toda a renda fixa da instituição, então confira os produtos.</li>
            <li><strong>Aviso:</strong> é uma simulação para apoiar a decisão e não uma recomendação de investimento.</li>
          </ul>
        </div>
      </details>
    </div>
  </div>
</div>
<?php $PAGINA_SCRIPTS = ['assets/js/chart.umd.min.js', 'assets/js/projecao.js'];
require __DIR__ . '/footer.php'; ?>
