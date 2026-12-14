/* Cores por tema (graficos Chart.js e cores de categoria). Contrato: DESIGN.md#cores-de-categoria-definidas-pelo-usuario.
 * Regra unica de ajuste: no tema escuro, a cor de categoria cuja razao de contraste com o fundo (token --surface) e menor
 * que 3:1 tem a luminosidade HSL elevada em passos, mantendo matiz e saturacao. O valor guardado em categorias.cor nunca muda.
 * tema.js dispara o evento "fin:tema-alterado" no document quando o tema efetivo muda (clique ou mudanca do sistema). */
(function (raizGlobal) {
  'use strict';
  var CONTRASTE_MIN = 3;
  var PASSO_L = 0.01;
  var FALLBACK_FUNDO = '#111a2c'; // so se o token --surface nao puder ser lido (DESIGN.md: surface-dark)

  function hexParaRgb(hex) {
    var m = /^#?([0-9a-f]{6})$/i.exec(String(hex || '').trim());
    if (!m) { return null; }
    var n = parseInt(m[1], 16);
    return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
  }
  function rgbParaHex(rgb) {
    return '#' + rgb.map(function (v) { var h = Math.max(0, Math.min(255, Math.round(v))).toString(16); return h.length < 2 ? '0' + h : h; }).join('');
  }
  function luminancia(rgb) {
    var c = rgb.map(function (v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); });
    return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
  }
  function contraste(hexA, hexB) {
    var a = hexParaRgb(hexA), b = hexParaRgb(hexB);
    if (!a || !b) { return 0; }
    var la = luminancia(a), lb = luminancia(b);
    return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
  }
  function rgbParaHsl(rgb) {
    var r = rgb[0] / 255, g = rgb[1] / 255, b = rgb[2] / 255;
    var max = Math.max(r, g, b), min = Math.min(r, g, b), l = (max + min) / 2, h = 0, s = 0, d = max - min;
    if (d !== 0) {
      s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
      if (max === r) { h = (g - b) / d + (g < b ? 6 : 0); } else if (max === g) { h = (b - r) / d + 2; } else { h = (r - g) / d + 4; }
      h /= 6;
    }
    return [h, s, l];
  }
  function hslParaRgb(hsl) {
    var h = hsl[0], s = hsl[1], l = hsl[2];
    if (s === 0) { return [l * 255, l * 255, l * 255]; }
    var q = l < 0.5 ? l * (1 + s) : l + s - l * s, p = 2 * l - q;
    function f(t) {
      if (t < 0) { t += 1; } if (t > 1) { t -= 1; }
      if (t < 1 / 6) { return p + (q - p) * 6 * t; }
      if (t < 1 / 2) { return q; }
      if (t < 2 / 3) { return p + (q - p) * (2 / 3 - t) * 6; }
      return p;
    }
    return [f(h + 1 / 3) * 255, f(h) * 255, f(h - 1 / 3) * 255];
  }

  /* Cor exibida no tema escuro: igual a de entrada se ja tem >= 3:1 sobre o fundo; senao sobe a luminosidade HSL em passos de 1%. */
  function ajustarCategoria(hex, fundo) {
    var rgb = hexParaRgb(hex);
    if (!rgb) { return hex; }
    fundo = fundo || FALLBACK_FUNDO;
    if (contraste(hex, fundo) >= CONTRASTE_MIN) { return hex; }
    var hsl = rgbParaHsl(rgb), l = hsl[2], atual = hex;
    while (l < 1) {
      l = Math.min(1, l + PASSO_L);
      atual = rgbParaHex(hslParaRgb([hsl[0], hsl[1], l]));
      if (contraste(atual, fundo) >= CONTRASTE_MIN) { return atual; }
    }
    return atual;
  }

  var FinTema = { contraste: contraste, ajustarCategoria: ajustarCategoria, hexParaRgb: hexParaRgb };

  if (typeof module !== 'undefined' && module.exports) { module.exports = FinTema; }
  if (!raizGlobal.document) { return; }

  var doc = raizGlobal.document, raiz = doc.documentElement;
  var mq = raizGlobal.matchMedia ? raizGlobal.matchMedia('(prefers-color-scheme: dark)') : null;

  FinTema.escuro = function () {
    var t = raiz.getAttribute('data-tema');
    if (t === 'escuro') { return true; }
    if (t === 'claro') { return false; }
    return !!(mq && mq.matches);
  };
  FinTema.token = function (nome) {
    return String(raizGlobal.getComputedStyle(raiz).getPropertyValue('--' + nome) || '').trim();
  };
  FinTema.alfa = function (hex, a) {
    var rgb = hexParaRgb(hex);
    return rgb ? 'rgba(' + rgb.join(',') + ',' + a + ')' : hex;
  };
  /* Cor de categoria para exibir agora: valor guardado no claro; ajustado no escuro. */
  FinTema.corCategoria = function (hex) {
    if (!FinTema.escuro()) { return hex; }
    return ajustarCategoria(hex, FinTema.token('surface') || FALLBACK_FUNDO);
  };
  /* Marcadores de categoria renderizados no servidor: <span class="cor-bolinha" data-cor="#rrggbb" style="background:#rrggbb">. */
  FinTema.aplicarMarcadores = function (escopo) {
    var itens = (escopo || doc).querySelectorAll('[data-cor]');
    for (var i = 0; i < itens.length; i++) { itens[i].style.background = FinTema.corCategoria(itens[i].getAttribute('data-cor')); }
  };
  /* Cor de conta (escolhida pelo usuario) em texto/icone e bordas: mesmo ajuste de luminosidade das categorias. */
  FinTema.aplicarCoresDeConta = function (escopo) {
    var alvos = { 'data-cor-texto': 'color', 'data-cor-borda-esq': 'borderLeftColor', 'data-cor-borda-topo': 'borderTopColor' };
    Object.keys(alvos).forEach(function (attr) {
      var itens = (escopo || doc).querySelectorAll('[' + attr + ']');
      for (var i = 0; i < itens.length; i++) { itens[i].style[alvos[attr]] = FinTema.corCategoria(itens[i].getAttribute(attr)); }
    });
  };
  /* Paleta dos graficos lida dos tokens do tema ativo. */
  FinTema.paleta = function () {
    var t = FinTema.token;
    return {
      receita: t('grafico-receita'), despesa: t('grafico-despesa'), patrimonio: t('grafico-patrimonio'), saldo: t('grafico-saldo'),
      cartao: t('grafico-cartao'), neutro: t('grafico-neutro'), grade: t('grafico-grade'), eixoLinha: t('grafico-eixo-linha'),
      texto: t('text-secondary'), superficie: t('surface')
    };
  };
  /* Ajusta os padroes do Chart.js para o tema ativo (chamar antes de criar cada grafico). */
  FinTema.aplicarPadroesChart = function () {
    if (!raizGlobal.Chart) { return; }
    var p = FinTema.paleta(), t = FinTema.token, d = Chart.defaults;
    d.font.family = '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif';
    d.color = p.texto;
    d.borderColor = p.eixoLinha;
    d.plugins.tooltip.backgroundColor = t('grafico-tooltip-bg');
    d.plugins.tooltip.titleColor = t('grafico-tooltip-texto');
    d.plugins.tooltip.bodyColor = t('grafico-tooltip-texto');
    d.plugins.tooltip.footerColor = t('grafico-tooltip-texto');
    d.plugins.tooltip.borderColor = t('grafico-tooltip-borda');
    d.plugins.tooltip.borderWidth = 1;
  };
  /* Registra o desenho dos graficos: roda `desenhar` ja (com os padroes do tema ativo) e de novo a cada troca de tema.
   * `desenhar` deve destruir as instancias anteriores antes de recriar. */
  FinTema.aoDesenhar = function (desenhar) {
    function rodar() { FinTema.aplicarPadroesChart(); desenhar(); }
    doc.addEventListener('fin:tema-alterado', rodar);
    rodar();
    return rodar;
  };
  doc.addEventListener('fin:tema-alterado', function () { FinTema.aplicarMarcadores(); FinTema.aplicarCoresDeConta(); });
  FinTema.aplicarMarcadores();
  FinTema.aplicarCoresDeConta();

  raizGlobal.FinTema = FinTema;
})(typeof window !== 'undefined' ? window : (typeof globalThis !== 'undefined' ? globalThis : this));
