// Graficos do dashboard (Chart.js). Dados vem de window.DASH, montado no servidor.
(function () {
  var D = window.DASH;
  if (!D || !window.Chart || !window.FinTema) { return; }
  var P = {}; // paleta do tema ativo (tokens), relida a cada desenho
  var moeda = function (ctx) { return ' ' + brl(ctx.parsed.y !== undefined ? ctx.parsed.y : ctx.parsed); };
  var eixoY = function () { return { ticks: { callback: function (v) { return brl(v).replace(',00', ''); } }, grid: { color: P.grade } }; };

  window._dashCharts = window._dashCharts || {};
  function temDadosSerie(labels, series) {
    if (!Array.isArray(labels) || !labels.length || !Array.isArray(series)) { return false; }
    return series.some(function (arr) {
      return Array.isArray(arr) && arr.some(function (v) { return Math.abs(Number(v) || 0) >= 0.005; });
    });
  }

  function mostrarVazioGrafico(id, icone, titulo, desc) {
    var el = document.getElementById(id);
    if (!el || !el.parentNode) { return; }
    var vazio = document.createElement('div');
    vazio.className = 'erp-empty-state';
    vazio.innerHTML = '<div class="erp-empty-state-icon"><i class="fa ' + icone + '"></i></div>' +
      '<div class="erp-empty-state-title">' + titulo + '</div>' +
      '<div class="erp-empty-state-desc">' + desc + '</div>';
    el.parentNode.replaceWith(vazio);
  }

  function criarGrafico(id, cfg) {
    var el = document.getElementById(id);
    if (!el) { return null; }
    if (window._dashCharts[id]) { window._dashCharts[id].destroy(); }
    window._dashCharts[id] = new Chart(el, cfg);
    return window._dashCharts[id];
  }

  function desenhar() {
  P = FinTema.paleta();
  if (D.rd && temDadosSerie(D.rd.labels, [D.rd.rec, D.rd.desp])) {
    criarGrafico('ch-rd', {
      type: 'bar',
      data: {
        labels: D.rd.labels,
        datasets: [
          { label: 'Receitas', data: D.rd.rec, backgroundColor: P.receita, borderRadius: 4 },
          { label: 'Despesas', data: D.rd.desp, backgroundColor: P.despesa, borderRadius: 4 }
        ]
      },
      options: { maintainAspectRatio: false, plugins: { tooltip: { callbacks: { label: function (c) { return ' ' + c.dataset.label + ': ' + brl(c.parsed.y); } } } }, scales: { y: eixoY(), x: { grid: { display: false } } } }
    });
  } else {
    mostrarVazioGrafico('ch-rd', 'fa-bar-chart', 'Sem movimentações no período', 'Lance receitas ou despesas para acompanhar a evolução mensal.');
  }

  if (D.cat) {
    criarGrafico('ch-cat', {
      type: 'doughnut',
      data: { labels: D.cat.labels, datasets: [{ data: D.cat.valores, backgroundColor: D.cat.cores.map(FinTema.corCategoria), borderColor: P.superficie, borderWidth: 2 }] },
      options: { maintainAspectRatio: false, cutout: '58%', plugins: { legend: { position: window.innerWidth < 640 ? 'bottom' : 'right' }, tooltip: { callbacks: { label: function (c) { return ' ' + c.label + ': ' + brl(c.parsed); } } } } }
    });
  }

  if (D.rec_cat) {
    criarGrafico('ch-rec-cat', {
      type: 'doughnut',
      data: { labels: D.rec_cat.labels, datasets: [{ data: D.rec_cat.valores, backgroundColor: D.rec_cat.cores.map(FinTema.corCategoria), borderColor: P.superficie, borderWidth: 2 }] },
      options: { maintainAspectRatio: false, cutout: '58%', plugins: { legend: { position: window.innerWidth < 640 ? 'bottom' : 'right' }, tooltip: { callbacks: { label: function (c) { return ' ' + c.label + ': ' + brl(c.parsed); } } } } }
    });
  }

  if (D.proj && temDadosSerie(D.proj.labels, [D.proj.pat, D.proj.patliq, D.proj.saldo])) {
    criarGrafico('ch-proj', {
      type: 'line',
      data: { labels: D.proj.labels, datasets: [
        { label: 'Patrimônio (contas + investimentos)', data: D.proj.pat, borderColor: P.patrimonio, backgroundColor: FinTema.alfa(P.patrimonio, 0.1), fill: true, tension: .25, pointRadius: 3 },
        { label: 'Patrimônio líquido de IR/IOF', data: D.proj.patliq, borderColor: P.receita, borderDash: [4, 3], fill: false, tension: .25, pointRadius: 2 },
        { label: 'Saldo em contas', data: D.proj.saldo, borderColor: P.saldo, fill: false, tension: .25, pointRadius: 2 }
      ] },
      options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': ' + moeda(c); } } } }, scales: { y: eixoY(), x: { grid: { display: false } } } }
    });
  } else {
    mostrarVazioGrafico('ch-proj', 'fa-line-chart', 'Sem dados para projeção', 'Cadastre contas, lançamentos ou investimentos para visualizar a curva.');
  }

  }
  FinTema.aoDesenhar(desenhar); // desenha agora e recria os graficos (destroy + new) ao trocar o tema

  var posLegendaAtual = window.innerWidth < 640 ? 'bottom' : 'right';
  var timerResize = null;
  window.addEventListener('resize', function () {
    clearTimeout(timerResize);
    timerResize = setTimeout(function () {
      var novaPos = window.innerWidth < 640 ? 'bottom' : 'right';
      if (novaPos === posLegendaAtual) { return; }
      posLegendaAtual = novaPos;
      ['ch-cat', 'ch-rec-cat'].forEach(function (id) {
        var chart = window._dashCharts && window._dashCharts[id];
        if (!chart || !chart.options || !chart.options.plugins || !chart.options.plugins.legend) { return; }
        chart.options.plugins.legend.position = novaPos;
        chart.update();
      });
    }, 150);
  });
})();
